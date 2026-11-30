<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE_OLD = 'receive_item_produks';

    private const TABLE_NEW = 'goods_receipt_items';

    private const SEQUENCES = [
        'receive_item_produks_id_seq' => 'goods_receipt_items_id_seq',
    ];

    private const COLUMNS = [
        'receive_item_id' => 'goods_receipt_id',
        'po_produk_id' => 'po_supplier_item_id',
        'id_produk' => 'product_id',
        'harga_tebus' => 'unit_price',
        'volume_bl' => 'shipped_volume',
        'volume_terima' => 'received_volume',
        'selisih' => 'variance_volume',
    ];

    private const CONSTRAINTS = [
        'receive_item_produks_pkey' => 'goods_receipt_items_pkey',
        'receive_item_produks_id_not_null' => 'goods_receipt_items_id_not_null',
        'receive_item_produks_receive_item_id_foreign' => 'goods_receipt_items_goods_receipt_id_foreign',
        'receive_item_produks_receive_item_id_not_null' => 'goods_receipt_items_goods_receipt_id_not_null',
        'receive_item_produks_po_produk_id_foreign' => 'goods_receipt_items_po_supplier_item_id_foreign',
        'receive_item_produks_po_produk_id_not_null' => 'goods_receipt_items_po_supplier_item_id_not_null',
        'receive_item_produks_id_produk_foreign' => 'goods_receipt_items_product_id_foreign',
        'receive_item_produks_id_produk_not_null' => 'goods_receipt_items_product_id_not_null',
        'receive_item_produks_harga_tebus_not_null' => 'goods_receipt_items_unit_price_not_null',
        'receive_item_produks_volume_bl_not_null' => 'goods_receipt_items_shipped_volume_not_null',
        'receive_item_produks_volume_terima_not_null' => 'goods_receipt_items_received_volume_not_null',
        'receive_item_produks_selisih_not_null' => 'goods_receipt_items_variance_volume_not_null',
    ];

    public function up(): void
    {
        $this->assertUpPreconditions();

        DB::statement('ALTER TABLE receive_item_produks RENAME TO goods_receipt_items');
        $this->renameColumns(self::COLUMNS);
        $this->renameSequences(self::SEQUENCES);
        $this->renameConstraints(self::CONSTRAINTS);

        $this->ensureForeignKey('goods_receipt_id', 'goods_receipts', 'id', 'CASCADE', true);
        $this->ensureForeignKey('po_supplier_item_id', 'po_supplier_items', 'id', 'CASCADE', false);
        $this->ensureForeignKey('product_id', 'produks', 'id_produk', 'RESTRICT', false);
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameSequences(array_flip(self::SEQUENCES));
        $this->renameColumns(array_flip(self::COLUMNS));
        DB::statement('ALTER TABLE goods_receipt_items RENAME TO receive_item_produks');
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table receive_item_produks does not exist.');
        }

        if ($this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table goods_receipt_items already exists.');
        }

        foreach (['goods_receipts', 'po_supplier_items', 'produks'] as $table) {
            if (! $this->tableExists($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        foreach (array_keys(self::COLUMNS) as $column) {
            if (! $this->columnExists(self::TABLE_OLD, $column)) {
                throw new RuntimeException("Column receive_item_produks.{$column} does not exist.");
            }
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table goods_receipt_items does not exist.');
        }

        if ($this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table receive_item_produks already exists.');
        }
    }

    private function ensureForeignKey(string $column, string $referencedTable, string $referencedColumn, string $onDelete, bool $enforceDeleteRule): void
    {
        $constraint = "goods_receipt_items_{$column}_foreign";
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
                "SELECT COUNT(*) AS total FROM goods_receipt_items i WHERE NOT EXISTS (SELECT 1 FROM {$referencedTable} r WHERE r.{$referencedColumn} = i.{$column})"
            );

            if ($orphans->total > 0) {
                throw new RuntimeException("Cannot add {$constraint}; {$orphans->total} orphan rows.");
            }
        }

        DB::statement("ALTER TABLE goods_receipt_items DROP CONSTRAINT IF EXISTS {$constraint}");
        DB::statement(
            "ALTER TABLE goods_receipt_items ADD CONSTRAINT {$constraint} FOREIGN KEY ({$column}) REFERENCES {$referencedTable}({$referencedColumn}) ON DELETE {$onDelete}"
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
