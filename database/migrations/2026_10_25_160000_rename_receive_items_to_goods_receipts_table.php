<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE_OLD = 'receive_items';

    private const TABLE_NEW = 'goods_receipts';

    private const SEQUENCES = [
        'receive_items_id_seq' => 'goods_receipts_id_seq',
    ];

    private const COLUMNS = [
        'po_id' => 'po_supplier_id',
        'nama_pic' => 'received_by_name',
    ];

    private const CONSTRAINTS = [
        'receive_items_pkey' => 'goods_receipts_pkey',
        'receive_items_id_not_null' => 'goods_receipts_id_not_null',
        'receive_items_po_id_foreign' => 'goods_receipts_po_supplier_id_foreign',
        'receive_items_po_id_not_null' => 'goods_receipts_po_supplier_id_not_null',
        'receive_items_received_at_not_null' => 'goods_receipts_received_at_not_null',
        'receive_items_nama_pic_not_null' => 'goods_receipts_received_by_name_not_null',
    ];

    private const NUMBER_FORMULA = "'GR-' || EXTRACT(YEAR FROM received_at)::int || '-' || "
        . "CASE WHEN length(id::text) >= 3 THEN id::text ELSE lpad(id::text, 3, '0') END";

    public function up(): void
    {
        $this->assertUpPreconditions();

        DB::statement('ALTER TABLE receive_items RENAME TO goods_receipts');
        $this->renameColumns(self::COLUMNS);
        $this->renameSequences(self::SEQUENCES);
        $this->renameConstraints(self::CONSTRAINTS);

        $this->ensureForeignKey('po_supplier_id', 'po_suppliers', 'id');

        $this->backfillNumbers();

        DB::statement(
            'ALTER TABLE goods_receipts '
            . 'ADD COLUMN created_by bigint NULL, '
            . 'ADD COLUMN updated_by bigint NULL, '
            . 'ADD COLUMN cancelled_at timestamp(0) without time zone NULL, '
            . 'ADD COLUMN cancelled_by bigint NULL, '
            . 'ADD COLUMN cancel_reason text NULL'
        );
        DB::statement('ALTER TABLE goods_receipts DROP COLUMN deleted_at');
        DB::statement(
            'ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_created_by_foreign FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL'
        );
        DB::statement(
            'ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL'
        );
        DB::statement(
            'ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_cancelled_by_foreign FOREIGN KEY (cancelled_by) REFERENCES users(id) ON DELETE SET NULL'
        );
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        DB::statement('ALTER TABLE goods_receipts DROP CONSTRAINT goods_receipts_cancelled_by_foreign');
        DB::statement('ALTER TABLE goods_receipts DROP CONSTRAINT goods_receipts_updated_by_foreign');
        DB::statement('ALTER TABLE goods_receipts DROP CONSTRAINT goods_receipts_created_by_foreign');
        DB::statement('ALTER TABLE goods_receipts DROP CONSTRAINT goods_receipts_number_unique');
        DB::statement(
            'ALTER TABLE goods_receipts DROP COLUMN cancel_reason, DROP COLUMN cancelled_by, DROP COLUMN cancelled_at, DROP COLUMN updated_by, DROP COLUMN created_by, DROP COLUMN number'
        );
        DB::statement('ALTER TABLE goods_receipts ADD COLUMN deleted_at timestamp(0) without time zone NULL');

        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameSequences(array_flip(self::SEQUENCES));
        $this->renameColumns(array_flip(self::COLUMNS));
        DB::statement('ALTER TABLE goods_receipts RENAME TO receive_items');
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table receive_items does not exist.');
        }

        if ($this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table goods_receipts already exists.');
        }

        foreach (['users', 'po_suppliers'] as $table) {
            if (! $this->tableExists($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        foreach (array_merge(array_keys(self::COLUMNS), ['id', 'received_at', 'file_path', 'deleted_at']) as $column) {
            if (! $this->columnExists(self::TABLE_OLD, $column)) {
                throw new RuntimeException("Column receive_items.{$column} does not exist.");
            }
        }

        $missingDate = DB::selectOne('SELECT COUNT(*) AS total FROM receive_items WHERE received_at IS NULL');

        if ($missingDate->total > 0) {
            throw new RuntimeException("Cannot number goods receipts; {$missingDate->total} rows have no received_at.");
        }

        $deleted = DB::selectOne('SELECT COUNT(*) AS total FROM receive_items WHERE deleted_at IS NOT NULL');

        if ($deleted->total > 0) {
            throw new RuntimeException("Cannot drop deleted_at; {$deleted->total} receive_items rows are soft-deleted.");
        }

        $orphans = DB::selectOne(
            'SELECT COUNT(*) AS total FROM receive_items r WHERE NOT EXISTS (SELECT 1 FROM po_suppliers p WHERE p.id = r.po_id)'
        );

        if ($orphans->total > 0) {
            throw new RuntimeException("Cannot rename receive_items; {$orphans->total} rows reference a missing PO supplier.");
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table goods_receipts does not exist.');
        }

        if ($this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table receive_items already exists.');
        }

        if ($this->tableExists('goods_receipt_items')) {
            throw new RuntimeException('Cannot revert goods_receipts; roll back the goods_receipt_items migration first.');
        }

        $cancelled = DB::selectOne('SELECT COUNT(*) AS total FROM goods_receipts WHERE cancelled_at IS NOT NULL');

        if ($cancelled->total > 0) {
            throw new RuntimeException("Cannot revert goods_receipts; {$cancelled->total} rows are cancelled.");
        }

        $audited = DB::selectOne('SELECT COUNT(*) AS total FROM goods_receipts WHERE created_by IS NOT NULL OR updated_by IS NOT NULL');

        if ($audited->total > 0) {
            throw new RuntimeException("Cannot revert goods_receipts; {$audited->total} rows hold created_by/updated_by.");
        }

        $renumbered = DB::selectOne(
            'SELECT COUNT(*) AS total FROM goods_receipts WHERE number <> (' . self::NUMBER_FORMULA . ')'
        );

        if ($renumbered->total > 0) {
            throw new RuntimeException("Cannot revert goods_receipts; {$renumbered->total} rows hold a number different from the legacy format.");
        }
    }

    private function backfillNumbers(): void
    {
        DB::statement('ALTER TABLE goods_receipts ADD COLUMN number varchar(255) NULL');
        DB::statement('UPDATE goods_receipts SET number = ' . self::NUMBER_FORMULA);
        DB::statement('ALTER TABLE goods_receipts ALTER COLUMN number SET NOT NULL');
        DB::statement('ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_number_unique UNIQUE (number)');
    }

    private function ensureForeignKey(string $column, string $referencedTable, string $referencedColumn): void
    {
        $constraint = "goods_receipts_{$column}_foreign";

        if ($this->constraintExists(self::TABLE_NEW, $constraint)) {
            return;
        }

        DB::statement(
            "ALTER TABLE goods_receipts ADD CONSTRAINT {$constraint} FOREIGN KEY ({$column}) REFERENCES {$referencedTable}({$referencedColumn}) ON DELETE CASCADE"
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
