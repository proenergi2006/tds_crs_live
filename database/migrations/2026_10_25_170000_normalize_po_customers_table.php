<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE = 'po_customers';

    private const CUSTOMER_INDEX = 'po_customers_customer_id_customer_po_number_index';

    private const SEQUENCES = [
        'po_customers_id_poc_seq' => 'po_customers_id_seq',
    ];

    private const COLUMNS = [
        'id_poc' => 'id',
        'id_customer' => 'customer_id',
        'nomor_poc' => 'customer_po_number',
        'tanggal_poc' => 'customer_po_date',
        'lampiran_poc' => 'customer_po_file_path',
        'lampiran_poc_ori' => 'customer_po_file_name',
        'supply_date' => 'estimated_delivery_date',
        'tipe_bayar' => 'payment_type',
        'termin_hari' => 'payment_term_days',
        'created_time' => 'created_at',
        'lastupdate_time' => 'updated_at',
    ];

    private const CONSTRAINTS = [
        'po_customers_id_poc_not_null' => 'po_customers_id_not_null',
        'po_customers_id_customer_foreign' => 'po_customers_customer_id_foreign',
        'po_customers_id_customer_not_null' => 'po_customers_customer_id_not_null',
        'po_customers_nomor_poc_not_null' => 'po_customers_customer_po_number_not_null',
        'po_customers_tanggal_poc_not_null' => 'po_customers_customer_po_date_not_null',
        'po_customers_lampiran_poc_not_null' => 'po_customers_customer_po_file_path_not_null',
        'po_customers_lampiran_poc_ori_not_null' => 'po_customers_customer_po_file_name_not_null',
        'po_customers_tipe_bayar_not_null' => 'po_customers_payment_type_not_null',
        'po_customers_created_time_not_null' => 'po_customers_created_at_not_null',
    ];

    private const DROPPED_COLUMNS = [
        'disposisi_poc' => 'smallint NOT NULL DEFAULT 0',
        'poc_approved' => 'smallint NULL DEFAULT 0',
        'tgl_approved' => 'timestamp(0) without time zone NULL',
        'sm_result' => 'smallint NULL DEFAULT 0',
        'sm_pic' => 'varchar(50) NULL',
        'sm_summary' => 'text NULL',
        'sm_tanggal' => 'timestamp(0) without time zone NULL',
        'om_result' => 'smallint NULL DEFAULT 0',
        'om_pic' => 'varchar(50) NULL',
        'om_summary' => 'text NULL',
        'om_tanggal' => 'timestamp(0) without time zone NULL',
        'po_notif' => 'integer NULL',
        'st_bayar_po' => "varchar(1) NOT NULL DEFAULT 'T'",
        'tgl_bayar_po' => 'timestamp(0) without time zone NULL',
        'keterangan_bayar' => 'varchar(1000) NULL',
        'is_edit' => 'smallint NOT NULL DEFAULT 0',
        'created_ip' => "varchar(20) NOT NULL DEFAULT ''",
        'lastupdate_ip' => 'varchar(20) NULL',
    ];

    private const VICA_NAME = 'vica krisdianatha';

    private const VICA_USER_ID = 22;

    public function up(): void
    {
        $this->assertUpPreconditions();
        $this->assertItemsCoverLegacyVolume();

        DB::statement('ALTER TABLE po_customers DROP COLUMN harga_poc, DROP COLUMN produk_poc, DROP COLUMN volume_poc');

        $this->renameColumns(self::COLUMNS);
        $this->renameSequences(self::SEQUENCES);
        $this->renameConstraints(self::CONSTRAINTS);

        foreach (array_keys(self::DROPPED_COLUMNS) as $column) {
            DB::statement("ALTER TABLE po_customers DROP COLUMN IF EXISTS {$column}");
        }

        DB::statement('ALTER TABLE po_customers ADD COLUMN returned_note text NULL');

        DB::statement('CREATE INDEX ' . self::CUSTOMER_INDEX . ' ON po_customers (customer_id, customer_po_number)');

        $this->convertAuditNamesToUserIds('po_customers', 'created_by', 'created_by');
        $this->convertAuditNamesToUserIds('po_customers', 'lastupdate_by', 'updated_by');
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        DB::statement('ALTER TABLE po_customers DROP COLUMN IF EXISTS returned_note');

        DB::statement('DROP INDEX IF EXISTS ' . self::CUSTOMER_INDEX);

        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameSequences(array_flip(self::SEQUENCES));
        $this->renameColumns(array_flip(self::COLUMNS));

        $this->restoreAuditNamesFromUserIds('po_customers', 'updated_by', 'lastupdate_by');
        $this->restoreAuditNamesFromUserIds('po_customers', 'created_by', 'created_by');
        DB::statement("UPDATE po_customers SET created_by = '' WHERE created_by IS NULL");
        DB::statement('ALTER TABLE po_customers ALTER COLUMN created_by SET NOT NULL');

        foreach (self::DROPPED_COLUMNS as $column => $definition) {
            DB::statement("ALTER TABLE po_customers ADD COLUMN {$column} {$definition}");
        }

        DB::statement('ALTER TABLE po_customers ALTER COLUMN created_ip DROP DEFAULT');

        DB::statement('ALTER TABLE po_customers ADD COLUMN harga_poc numeric(22,4) NULL, ADD COLUMN produk_poc bigint NULL, ADD COLUMN volume_poc numeric(20,2) NULL');
        $this->restoreLegacyValuesFromItems();
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE)) {
            throw new RuntimeException('Table po_customers does not exist.');
        }

        if (! $this->tableExists('users')) {
            throw new RuntimeException('Table users does not exist.');
        }

        foreach (array_merge(array_keys(self::COLUMNS), ['created_by', 'lastupdate_by']) as $column) {
            if (! $this->columnExists(self::TABLE, $column)) {
                throw new RuntimeException("Column po_customers.{$column} does not exist.");
            }
        }

        if (! $this->tableExists('po_customer_items')) {
            throw new RuntimeException('Table po_customer_items does not exist.');
        }

        foreach (['harga_poc', 'volume_poc', 'produk_poc'] as $column) {
            if (! $this->columnExists(self::TABLE, $column)) {
                throw new RuntimeException("Column po_customers.{$column} does not exist.");
            }
        }

        foreach (['created_by_tmp', 'updated_by', 'returned_note'] as $column) {
            if ($this->columnExists(self::TABLE, $column)) {
                throw new RuntimeException("Column po_customers.{$column} already exists.");
            }
        }

        if ($this->indexExists(self::CUSTOMER_INDEX)) {
            throw new RuntimeException('Index ' . self::CUSTOMER_INDEX . ' already exists.');
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE)) {
            throw new RuntimeException('Table po_customers does not exist.');
        }

        foreach (['id', 'created_by', 'updated_by'] as $column) {
            if (! $this->columnExists(self::TABLE, $column)) {
                throw new RuntimeException("Column po_customers.{$column} does not exist.");
            }
        }

        foreach (array_keys(self::DROPPED_COLUMNS) as $column) {
            if ($this->columnExists(self::TABLE, $column)) {
                throw new RuntimeException("Column po_customers.{$column} already exists.");
            }
        }
    }

    private function assertItemsCoverLegacyVolume(): void
    {
        $violations = DB::select(
            'SELECT p.id_poc, p.volume_poc, x.total_volume '
            . 'FROM po_customers p '
            . 'LEFT JOIN (SELECT po_customer_id, SUM(volume) AS total_volume FROM po_customer_items GROUP BY po_customer_id) x '
            . 'ON x.po_customer_id = p.id_poc '
            . 'WHERE x.total_volume IS NULL '
            . 'OR (p.volume_poc IS NOT NULL AND x.total_volume <> p.volume_poc) '
            . 'ORDER BY p.id_poc'
        );

        if ($violations === []) {
            return;
        }

        $lines = array_map(
            fn ($row) => "id_poc {$row->id_poc}: volume_poc " . ($row->volume_poc ?? 'null') . ', items total ' . ($row->total_volume ?? 'none'),
            $violations
        );

        throw new RuntimeException('Cannot drop legacy pricing columns; PO items do not cover legacy volume: ' . implode('; ', $lines));
    }

    private function restoreLegacyValuesFromItems(): void
    {
        DB::statement(
            'UPDATE po_customers p SET '
            . 'volume_poc = agg.total_volume, '
            . 'harga_poc = ROUND(agg.dpp / NULLIF(agg.total_volume, 0), 4), '
            . 'produk_poc = agg.first_product_id '
            . 'FROM ( '
            . 'SELECT i.po_customer_id, '
            . 'SUM(i.volume) AS total_volume, '
            . 'SUM(ROUND(i.volume * (i.unit_price + i.transport_price), 2)) AS dpp, '
            . '(ARRAY_AGG(q.product_id ORDER BY i.id))[1] AS first_product_id '
            . 'FROM po_customer_items i '
            . 'JOIN quotation_items q ON q.id = i.quotation_item_id '
            . 'GROUP BY i.po_customer_id '
            . ') agg '
            . 'WHERE agg.po_customer_id = p.id_poc'
        );
    }

    private function convertAuditNamesToUserIds(string $table, string $fromColumn, string $toColumn): void
    {
        $tmp = "{$toColumn}_tmp";

        $vicaRows = DB::selectOne(
            "SELECT COUNT(*) AS total FROM {$table} WHERE lower(trim({$fromColumn})) = ?",
            [self::VICA_NAME]
        );

        if ($vicaRows->total > 0 && DB::table('users')->where('id', self::VICA_USER_ID)->doesntExist()) {
            throw new RuntimeException('Cannot map audit names; user ' . self::VICA_USER_ID . ' does not exist.');
        }

        DB::statement("ALTER TABLE {$table} ADD COLUMN {$tmp} bigint NULL");

        DB::update(
            "UPDATE {$table} t SET {$tmp} = CASE "
            . "WHEN lower(trim(t.{$fromColumn})) = ? THEN ? "
            . "ELSE (SELECT CASE WHEN COUNT(*) = 1 THEN MIN(u.id) END FROM users u WHERE lower(trim(u.name)) = lower(trim(t.{$fromColumn}))) "
            . "END WHERE t.{$fromColumn} IS NOT NULL",
            [self::VICA_NAME, self::VICA_USER_ID]
        );

        DB::statement("ALTER TABLE {$table} DROP COLUMN {$fromColumn}");
        DB::statement("ALTER TABLE {$table} RENAME COLUMN {$tmp} TO {$toColumn}");
        DB::statement(
            "ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$toColumn}_foreign FOREIGN KEY ({$toColumn}) REFERENCES users(id) ON DELETE SET NULL"
        );
    }

    private function restoreAuditNamesFromUserIds(string $table, string $fromColumn, string $toColumn): void
    {
        $tmp = "{$toColumn}_tmp";

        DB::statement("ALTER TABLE {$table} ADD COLUMN {$tmp} varchar(50) NULL");
        DB::statement("UPDATE {$table} t SET {$tmp} = u.name FROM users u WHERE u.id = t.{$fromColumn}");
        DB::statement("ALTER TABLE {$table} DROP COLUMN {$fromColumn}");
        DB::statement("ALTER TABLE {$table} RENAME COLUMN {$tmp} TO {$toColumn}");
    }

    private function renameColumns(array $map): void
    {
        foreach ($map as $from => $to) {
            DB::statement("ALTER TABLE po_customers RENAME COLUMN {$from} TO {$to}");
        }
    }

    private function renameSequences(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($this->sequenceExists($from)) {
                DB::statement("ALTER SEQUENCE {$from} RENAME TO {$to}");
            }
        }
    }

    private function renameConstraints(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($this->constraintExists(self::TABLE, $from)) {
                DB::statement("ALTER TABLE po_customers RENAME CONSTRAINT {$from} TO {$to}");
            }
        }
    }

    private function tableExists(string $table): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relname = ? AND c.relkind = 'r'",
            [$table]
        ) !== null;
    }

    private function sequenceExists(string $sequence): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relname = ? AND c.relkind = 'S'",
            [$sequence]
        ) !== null;
    }

    private function columnExists(string $table, string $column): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?',
            [$table, $column]
        ) !== null;
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM pg_constraint WHERE conrelid = to_regclass(?) AND conname = ?',
            [$table, $constraint]
        ) !== null;
    }

    private function indexExists(string $index): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM pg_indexes WHERE schemaname = current_schema() AND indexname = ?',
            [$index]
        ) !== null;
    }
};
