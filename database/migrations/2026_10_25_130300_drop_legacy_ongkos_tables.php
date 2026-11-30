<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['ongkos_trucks', 'ongkos_truck_details', 'ongkos_kapals', 'ongkos_details'];

    public function up(): void
    {
        if (! Schema::hasTable('transport_tariffs')) {
            throw new RuntimeException('Cannot drop ongkos tables; transport_tariffs does not exist.');
        }

        $this->assertNoExternalForeignKeys();

        Schema::dropIfExists('ongkos_details');
        Schema::dropIfExists('ongkos_kapals');
        Schema::dropIfExists('ongkos_truck_details');
        Schema::dropIfExists('ongkos_trucks');
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Cannot restore ongkos tables; {$table} already exists.");
            }
        }

        foreach (['transporters', 'transport_areas', 'volumes'] as $referenced) {
            if (! Schema::hasTable($referenced)) {
                throw new RuntimeException("Cannot restore ongkos tables; {$referenced} does not exist.");
            }
        }

            DB::statement("CREATE TABLE ongkos_trucks (id bigserial, id_transportir bigint NOT NULL, id_angkut_wilayah bigint NOT NULL, created_at timestamp(0) without time zone, updated_at timestamp(0) without time zone, created_by bigint, updated_by bigint, PRIMARY KEY (id))");
            DB::statement("ALTER TABLE ongkos_trucks ADD CONSTRAINT ongkos_trucks_id_angkut_wilayah_foreign FOREIGN KEY (id_angkut_wilayah) REFERENCES transport_areas(id) ON DELETE CASCADE");
            DB::statement("ALTER TABLE ongkos_trucks ADD CONSTRAINT ongkos_trucks_id_transportir_foreign FOREIGN KEY (id_transportir) REFERENCES transporters(id) ON DELETE CASCADE");
            DB::statement("CREATE TABLE ongkos_truck_details (id bigserial, id_ongkos_truck bigint NOT NULL, id_volume bigint NOT NULL, oa numeric(15,2) NOT NULL, created_at timestamp(0) without time zone, updated_at timestamp(0) without time zone, PRIMARY KEY (id))");
            DB::statement("ALTER TABLE ongkos_truck_details ADD CONSTRAINT ongkos_truck_details_id_ongkos_truck_foreign FOREIGN KEY (id_ongkos_truck) REFERENCES ongkos_trucks(id) ON DELETE CASCADE");
            DB::statement("ALTER TABLE ongkos_truck_details ADD CONSTRAINT ongkos_truck_details_id_volume_foreign FOREIGN KEY (id_volume) REFERENCES volumes(id) ON DELETE CASCADE");
            DB::statement("CREATE TABLE ongkos_kapals (id bigserial, id_transportir bigint NOT NULL, id_angkut_wilayah bigint NOT NULL, created_by bigint, updated_by bigint, created_at timestamp(0) without time zone, updated_at timestamp(0) without time zone, catatan text, PRIMARY KEY (id))");
            DB::statement("ALTER TABLE ongkos_kapals ADD CONSTRAINT ongkos_kapals_id_angkut_wilayah_foreign FOREIGN KEY (id_angkut_wilayah) REFERENCES transport_areas(id)");
            DB::statement("ALTER TABLE ongkos_kapals ADD CONSTRAINT ongkos_kapals_id_transportir_foreign FOREIGN KEY (id_transportir) REFERENCES transporters(id)");
            DB::statement("CREATE TABLE ongkos_details (id bigserial, id_ongkos_kapal bigint NOT NULL, id_volume bigint NOT NULL, oa numeric(12,2) NOT NULL, created_by bigint, updated_by bigint, created_at timestamp(0) without time zone, updated_at timestamp(0) without time zone, PRIMARY KEY (id))");
            DB::statement("ALTER TABLE ongkos_details ADD CONSTRAINT ongkos_details_id_ongkos_kapal_foreign FOREIGN KEY (id_ongkos_kapal) REFERENCES ongkos_kapals(id) ON DELETE CASCADE");
            DB::statement("ALTER TABLE ongkos_details ADD CONSTRAINT ongkos_details_id_volume_foreign FOREIGN KEY (id_volume) REFERENCES volumes(id)");
    }

    private function assertNoExternalForeignKeys(): void
    {
        $references = DB::select(
            "SELECT c.conrelid::regclass::text AS source, c.confrelid::regclass::text AS target, c.conname "
            . "FROM pg_constraint c "
            . "WHERE c.contype = 'f' "
            . "AND c.confrelid::regclass::text IN ('ongkos_trucks', 'ongkos_truck_details', 'ongkos_kapals', 'ongkos_details') "
            . "AND c.conrelid::regclass::text NOT IN ('ongkos_trucks', 'ongkos_truck_details', 'ongkos_kapals', 'ongkos_details') "
            . "ORDER BY 1, 3"
        );

        if ($references === []) {
            return;
        }

        $lines = array_map(fn ($row) => "{$row->source}.{$row->conname} -> {$row->target}", $references);

        throw new RuntimeException('Cannot drop ongkos tables; foreign keys still reference them: ' . implode('; ', $lines));
    }
};
