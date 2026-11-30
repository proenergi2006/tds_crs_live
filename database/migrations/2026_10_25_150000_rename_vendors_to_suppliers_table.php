<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE_OLD = 'vendors';

    private const TABLE_NEW = 'suppliers';

    private const SEQUENCES = [
        'vendors_id_vendor_seq' => 'suppliers_id_seq',
    ];

    private const COLUMNS = [
        'id_vendor' => 'id',
        'nama_vendor' => 'name',
        'inisial' => 'code',
        'catatan' => 'notes',
        'npwp_file' => 'npwp_file_path',
        'nib_file' => 'nib_file_path',
        'sppkp_file' => 'sppkp_file_path',
        'bank_account_letter_file' => 'bank_account_letter_file_path',
        'company_profile_file' => 'company_profile_file_path',
        'created_time' => 'created_at',
        'lastupdate_time' => 'updated_at',
    ];

    private const CONSTRAINTS = [
        'vendors_pkey' => 'suppliers_pkey',
        'vendors_id_vendor_not_null' => 'suppliers_id_not_null',
        'vendors_nama_vendor_not_null' => 'suppliers_name_not_null',
        'vendors_inisial_not_null' => 'suppliers_code_not_null',
        'vendors_is_active_not_null' => 'suppliers_is_active_not_null',
        'vendors_urut_po_not_null' => 'suppliers_urut_po_not_null',
    ];

    private const INDEXES = [
        'vendors_npwp_number_idx' => 'suppliers_npwp_number_idx',
        'vendors_nib_number_idx' => 'suppliers_nib_number_idx',
        'vendors_sppkp_number_idx' => 'suppliers_sppkp_number_idx',
    ];

    private const VICA_NAME = 'vica krisdianatha';

    private const VICA_USER_ID = 22;

    public function up(): void
    {
        $this->assertUpPreconditions();

        DB::statement('ALTER TABLE vendors RENAME TO suppliers');
        $this->renameColumns(self::COLUMNS);
        $this->renameSequences(self::SEQUENCES);
        $this->renameConstraints(self::CONSTRAINTS);
        $this->renameIndexes(self::INDEXES);

        DB::statement('ALTER TABLE suppliers DROP COLUMN urut_po');

        $this->convertAuditNamesToUserIds('suppliers', 'created_by', 'created_by');
        $this->convertAuditNamesToUserIds('suppliers', 'lastupdate_by', 'updated_by');
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        $this->restoreAuditNamesFromUserIds('suppliers', 'updated_by', 'lastupdate_by');
        $this->restoreAuditNamesFromUserIds('suppliers', 'created_by', 'created_by');

        DB::statement('ALTER TABLE suppliers ADD COLUMN urut_po integer NOT NULL DEFAULT 0');
        DB::statement(
            'UPDATE suppliers s SET urut_po = (SELECT COUNT(*) FROM vendor_pos p WHERE p.id_vendor = s.id)'
        );

        $this->renameIndexes(array_flip(self::INDEXES));
        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameSequences(array_flip(self::SEQUENCES));
        $this->renameColumns(array_flip(self::COLUMNS));
        DB::statement('ALTER TABLE suppliers RENAME TO vendors');
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table vendors does not exist.');
        }

        if ($this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table suppliers already exists.');
        }

        if (! $this->tableExists('users')) {
            throw new RuntimeException('Table users does not exist.');
        }

        foreach (array_merge(array_keys(self::COLUMNS), ['urut_po', 'created_by', 'lastupdate_by']) as $column) {
            if (! $this->columnExists(self::TABLE_OLD, $column)) {
                throw new RuntimeException("Column vendors.{$column} does not exist.");
            }
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table suppliers does not exist.');
        }

        if ($this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table vendors already exists.');
        }

        if (! $this->tableExists('vendor_pos') || ! $this->columnExists('vendor_pos', 'id_vendor')) {
            throw new RuntimeException('Cannot revert suppliers; roll back the po_suppliers migration first.');
        }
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

        DB::statement("ALTER TABLE {$table} ADD COLUMN {$tmp} varchar(255) NULL");
        DB::statement("UPDATE {$table} t SET {$tmp} = u.name FROM users u WHERE u.id = t.{$fromColumn}");
        DB::statement("ALTER TABLE {$table} DROP COLUMN {$fromColumn}");
        DB::statement("ALTER TABLE {$table} RENAME COLUMN {$tmp} TO {$toColumn}");
    }

    private function renameColumns(array $map): void
    {
        $table = $this->currentTable();

        foreach ($map as $from => $to) {
            DB::statement("ALTER TABLE {$table} RENAME COLUMN {$from} TO {$to}");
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
        $table = $this->currentTable();

        foreach ($map as $from => $to) {
            if ($this->constraintExists($table, $from)) {
                DB::statement("ALTER TABLE {$table} RENAME CONSTRAINT {$from} TO {$to}");
            }
        }
    }

    private function renameIndexes(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($this->indexExists($from)) {
                DB::statement("ALTER INDEX {$from} RENAME TO {$to}");
            }
        }
    }

    private function currentTable(): string
    {
        return $this->tableExists(self::TABLE_NEW) ? self::TABLE_NEW : self::TABLE_OLD;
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
