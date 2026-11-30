<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['stock_allocations', 'pro_pr_detail_items', 'pro_pr_detail', 'pro_pr'];

    public function up(): void
    {
        $this->assertTablesEmpty();
        $this->assertNoExternalForeignKeys();

        Schema::dropIfExists('stock_allocations');
        Schema::dropIfExists('pro_pr_detail_items');
        Schema::dropIfExists('pro_pr_detail');
        Schema::dropIfExists('pro_pr');
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Cannot restore legacy tables; {$table} already exists.");
            }
        }

        if (! Schema::hasTable('stocks')) {
            throw new RuntimeException('Cannot restore stock_allocations; table stocks does not exist.');
        }

            DB::statement("CREATE TABLE pro_pr (id_pr serial, id_wilayah integer, id_group integer, nomor_pr varchar(50), tanggal_pr date, logistik_result smallint NOT NULL DEFAULT '0'::smallint, logistik_pic varchar(80), logistik_tanggal timestamp(0) without time zone, finance_result smallint NOT NULL DEFAULT '0'::smallint, finance_pic varchar(80), finance_tanggal timestamp(0) without time zone, sm_result smallint NOT NULL DEFAULT '0'::smallint, sm_pic varchar(80), sm_tanggal timestamp(0) without time zone, sm_summary text, purchasing_result smallint NOT NULL DEFAULT '0'::smallint, purchasing_pic varchar(80), purchasing_tanggal timestamp(0) without time zone, purchasing_summary text, cfo_result smallint NOT NULL DEFAULT '0'::smallint, cfo_pic varchar(80), cfo_tanggal timestamp(0) without time zone, cfo_summary text, ceo_result smallint NOT NULL DEFAULT '0'::smallint, ceo_pic varchar(80), ceo_tanggal timestamp(0) without time zone, ceo_summary text, is_ceo smallint NOT NULL DEFAULT '0'::smallint, revert_cfo smallint NOT NULL DEFAULT '0'::smallint, revert_cfo_summary text, revert_ceo smallint NOT NULL DEFAULT '0'::smallint, revert_ceo_summary text, disposisi_pr smallint NOT NULL DEFAULT '0'::smallint, ada_ar smallint NOT NULL DEFAULT '0'::smallint, ar_approved smallint NOT NULL DEFAULT '0'::smallint, is_edited smallint NOT NULL DEFAULT '0'::smallint, coo_result smallint DEFAULT '0'::smallint, coo_pic varchar(80), coo_summary text, coo_tanggal timestamp(0) without time zone, jam_submit timestamp(0) without time zone, submit_bm timestamp(0) without time zone, pr_con integer, lampiran_con varchar(255), lampiran_con_ori varchar(255), PRIMARY KEY (id_pr))");
            DB::statement("CREATE INDEX pro_pr_idx1 ON pro_pr USING btree (id_wilayah, id_group)");
            DB::statement("CREATE TABLE pro_pr_detail (id_prd serial, id_pr integer, id_plan integer, produk varchar(50), volume integer DEFAULT 0, vol_potongan integer DEFAULT 0, vol_ket integer, vol_ori integer NOT NULL DEFAULT 0, transport integer, pr_mobil smallint NOT NULL DEFAULT '1'::smallint, pr_top varchar(20), pr_actual_top varchar(50), pr_pelanggan varchar(30), pr_ar_notyet integer, pr_ar_satu integer, pr_ar_dua integer, pr_kredit_limit bigint, pr_terminal integer, pr_vendor integer, pr_harga_beli integer, pr_price_list integer NOT NULL DEFAULT 0, nomor_lo_pr varchar(80), schedule_payment varchar(200), is_approved smallint NOT NULL DEFAULT '0'::smallint, splitted_from_pr integer, vol_ori_pr integer, splitted_from integer, nomor_do_accurate varchar(80), no_do_acurate varchar(255), pr_po varchar(255), no_do_syop varchar(255), cabang varchar(10), nomor_po_supplier varchar(255), id_po_supplier bigint, id_po_receive bigint, is_split integer DEFAULT 0, PRIMARY KEY (id_prd))");
            DB::statement("CREATE INDEX pro_prd_idx1 ON pro_pr_detail USING btree (id_plan)");
            DB::statement("CREATE INDEX pro_prd_idx2 ON pro_pr_detail USING btree (id_pr)");
            DB::statement("CREATE INDEX pro_prd_idx3 ON pro_pr_detail USING btree (pr_vendor)");
            DB::statement("CREATE INDEX pro_prd_idx4 ON pro_pr_detail USING btree (pr_terminal)");
            DB::statement("ALTER TABLE pro_pr_detail ADD CONSTRAINT pro_pr_detail_fk_pr FOREIGN KEY (id_pr) REFERENCES pro_pr(id_pr) ON UPDATE CASCADE ON DELETE CASCADE");
            DB::statement("CREATE TABLE pro_pr_detail_items (id_prdi bigserial, id_prd bigint NOT NULL, id_penawaran_item bigint, produk varchar(100), ukuran varchar(50), volume_item integer NOT NULL DEFAULT 0, harga_item integer, subtotal integer, id_produk bigint, PRIMARY KEY (id_prdi))");
            DB::statement("CREATE INDEX pro_prdi_idx_penawaran_item ON pro_pr_detail_items USING btree (id_penawaran_item)");
            DB::statement("CREATE INDEX pro_prdi_idx_prd ON pro_pr_detail_items USING btree (id_prd)");
            DB::statement("CREATE INDEX pro_prdi_idx_produk ON pro_pr_detail_items USING btree (id_produk)");
            DB::statement("ALTER TABLE pro_pr_detail_items ADD CONSTRAINT pro_pr_detail_items_id_prd_foreign FOREIGN KEY (id_prd) REFERENCES pro_pr_detail(id_prd) ON UPDATE CASCADE ON DELETE CASCADE");
            DB::statement("CREATE TABLE stock_allocations (id bigserial, stock_id bigint NOT NULL, allocated_volume numeric(22,4) NOT NULL, allocated_price numeric(22,4), created_at timestamp(0) without time zone, updated_at timestamp(0) without time zone, id_prd bigint NOT NULL, qty numeric(22,4) NOT NULL DEFAULT '0'::numeric, harga_tebus numeric(22,4), created_by varchar(100), PRIMARY KEY (id))");
            DB::statement("CREATE INDEX stock_allocations_id_prd_idx ON stock_allocations USING btree (id_prd)");
            DB::statement("CREATE INDEX stock_allocations_stock_id_index ON stock_allocations USING btree (stock_id)");
            DB::statement("ALTER TABLE stock_allocations ADD CONSTRAINT stock_allocations_fk_stock FOREIGN KEY (stock_id) REFERENCES stocks(id) ON UPDATE CASCADE ON DELETE RESTRICT");
            DB::statement("ALTER TABLE stock_allocations ADD CONSTRAINT stock_allocations_id_prd_fk FOREIGN KEY (id_prd) REFERENCES pro_pr_detail(id_prd) ON UPDATE CASCADE ON DELETE CASCADE");
    }

    private function assertTablesEmpty(): void
    {
        $filled = [];

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $count = DB::table($table)->count();

            if ($count > 0) {
                $filled[] = "{$table} ({$count} rows)";
            }
        }

        if ($filled !== []) {
            throw new RuntimeException('Cannot drop legacy tables; they contain data: ' . implode(', ', $filled));
        }
    }

    private function assertNoExternalForeignKeys(): void
    {
        $references = DB::select(
            "SELECT c.conrelid::regclass::text AS source, c.confrelid::regclass::text AS target, c.conname "
            . "FROM pg_constraint c "
            . "WHERE c.contype = 'f' "
            . "AND c.confrelid::regclass::text IN ('stock_allocations', 'pro_pr_detail_items', 'pro_pr_detail', 'pro_pr') "
            . "AND c.conrelid::regclass::text NOT IN ('stock_allocations', 'pro_pr_detail_items', 'pro_pr_detail', 'pro_pr') "
            . "ORDER BY 1, 3"
        );

        if ($references === []) {
            return;
        }

        $lines = array_map(fn ($row) => "{$row->source}.{$row->conname} -> {$row->target}", $references);

        throw new RuntimeException('Cannot drop legacy tables; foreign keys still reference them: ' . implode('; ', $lines));
    }
};
