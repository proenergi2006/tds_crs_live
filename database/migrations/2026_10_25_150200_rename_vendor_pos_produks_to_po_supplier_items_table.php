<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE_OLD = 'vendor_pos_produks';

    private const TABLE_NEW = 'po_supplier_items';

    private const SEQUENCES = [
        'vendor_pos_produks_id_po_produk_seq' => 'po_supplier_items_id_seq',
    ];

    private const COLUMNS = [
        'id_po_produk' => 'id',
        'id_po' => 'po_supplier_id',
        'id_produk' => 'product_id',
        'volume_po' => 'volume',
        'harga_tebus' => 'unit_price',
        'jumlah_harga' => 'amount',
        'created_time' => 'created_at',
        'lastupdate_time' => 'updated_at',
    ];

    private const CONSTRAINTS = [
        'vendor_pos_produks_pkey' => 'po_supplier_items_pkey',
        'vendor_pos_produks_id_po_produk_not_null' => 'po_supplier_items_id_not_null',
        'vendor_pos_produks_id_po_foreign' => 'po_supplier_items_po_supplier_id_foreign',
        'vendor_pos_produks_id_po_not_null' => 'po_supplier_items_po_supplier_id_not_null',
        'vendor_pos_produks_id_produk_foreign' => 'po_supplier_items_product_id_foreign',
        'vendor_pos_produks_id_produk_not_null' => 'po_supplier_items_product_id_not_null',
        'vendor_pos_produks_volume_po_not_null' => 'po_supplier_items_volume_not_null',
        'vendor_pos_produks_harga_tebus_not_null' => 'po_supplier_items_unit_price_not_null',
        'vendor_pos_produks_jumlah_harga_not_null' => 'po_supplier_items_amount_not_null',
        'vendor_pos_produks_tax_amount_not_null' => 'po_supplier_items_tax_amount_not_null',
    ];

    public function up(): void
    {
        $this->assertUpPreconditions();

        DB::statement('ALTER TABLE vendor_pos_produks RENAME TO po_supplier_items');
        $this->renameColumns(self::COLUMNS);
        $this->renameSequences(self::SEQUENCES);
        $this->renameConstraints(self::CONSTRAINTS);

        $this->alignTaxColumns();

        $this->ensureForeignKey('po_supplier_id', 'po_suppliers', 'id', 'CASCADE', true);
        $this->ensureForeignKey('product_id', 'produks', 'id_produk', 'RESTRICT', false);

        DB::statement(
            'ALTER TABLE po_supplier_items '
            . 'ADD COLUMN closed_volume numeric(20,2) NULL, '
            . 'ADD COLUMN closed_at timestamp NULL, '
            . 'ADD COLUMN closed_by bigint NULL, '
            . 'ADD COLUMN close_reason text NULL'
        );
        DB::statement(
            'ALTER TABLE po_supplier_items ADD CONSTRAINT po_supplier_items_closed_by_foreign FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL'
        );
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        DB::statement('ALTER TABLE po_supplier_items DROP CONSTRAINT po_supplier_items_closed_by_foreign');
        DB::statement(
            'ALTER TABLE po_supplier_items DROP COLUMN closed_volume, DROP COLUMN closed_at, DROP COLUMN closed_by, DROP COLUMN close_reason'
        );

        DB::statement('ALTER TABLE po_supplier_items RENAME COLUMN tax_code TO kd_tax');

        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameSequences(array_flip(self::SEQUENCES));
        $this->renameColumns(array_flip(self::COLUMNS));
        DB::statement('ALTER TABLE po_supplier_items RENAME TO vendor_pos_produks');
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table vendor_pos_produks does not exist.');
        }

        if ($this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table po_supplier_items already exists.');
        }

        foreach (['users', 'po_suppliers', 'produks'] as $table) {
            if (! $this->tableExists($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        foreach (array_keys(self::COLUMNS) as $column) {
            if (! $this->columnExists(self::TABLE_OLD, $column)) {
                throw new RuntimeException("Column vendor_pos_produks.{$column} does not exist.");
            }
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table po_supplier_items does not exist.');
        }

        if ($this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table vendor_pos_produks already exists.');
        }

        $closed = DB::selectOne(
            'SELECT COUNT(*) AS total FROM po_supplier_items '
            . 'WHERE closed_volume IS NOT NULL OR closed_at IS NOT NULL OR closed_by IS NOT NULL OR close_reason IS NOT NULL'
        );

        if ($closed->total > 0) {
            throw new RuntimeException("Cannot revert po_supplier_items; {$closed->total} rows hold short-close data.");
        }
    }

    private function alignTaxColumns(): void
    {
        if ($this->columnExists(self::TABLE_NEW, 'kd_tax')) {
            DB::statement('ALTER TABLE po_supplier_items RENAME COLUMN kd_tax TO tax_code');
        } else {
            DB::statement('ALTER TABLE po_supplier_items ADD COLUMN tax_code varchar(255) NULL');
        }

        if (! $this->columnExists(self::TABLE_NEW, 'tax_amount')) {
            DB::statement('ALTER TABLE po_supplier_items ADD COLUMN tax_amount numeric NOT NULL DEFAULT 0');
        }
    }

    private function ensureForeignKey(string $column, string $referencedTable, string $referencedColumn, string $onDelete, bool $enforceDeleteRule): void
    {
        $constraint = "po_supplier_items_{$column}_foreign";
        $expected = strtolower($onDelete) === 'cascade' ? 'c' : 'r';

        $existing = DB::selectOne(
            'SELECT confdeltype FROM pg_constraint WHERE conrelid = to_regclass(?) AND conname = ?',
            [self::TABLE_NEW, $constraint]
        );

        if ($existing !== null && (! $enforceDeleteRule || $existing->confdeltype === $expected)) {
            return;
        }

        if ($existing === null) {
            $orphans = DB::selectOne(
                "SELECT COUNT(*) AS total FROM po_supplier_items i WHERE NOT EXISTS (SELECT 1 FROM {$referencedTable} r WHERE r.{$referencedColumn} = i.{$column})"
            );

            if ($orphans->total > 0) {
                throw new RuntimeException("Cannot add {$constraint}; {$orphans->total} orphan rows.");
            }
        }

        DB::statement("ALTER TABLE po_supplier_items DROP CONSTRAINT IF EXISTS {$constraint}");
        DB::statement(
            "ALTER TABLE po_supplier_items ADD CONSTRAINT {$constraint} FOREIGN KEY ({$column}) REFERENCES {$referencedTable}({$referencedColumn}) ON DELETE {$onDelete}"
        );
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
};
