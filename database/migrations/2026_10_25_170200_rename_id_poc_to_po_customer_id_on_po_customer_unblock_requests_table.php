<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE = 'po_customer_unblock_requests';

    private const COLUMNS = [
        'id_poc' => 'po_customer_id',
    ];

    private const CONSTRAINTS = [
        'po_customer_unblock_requests_id_poc_foreign' => 'po_customer_unblock_requests_po_customer_id_foreign',
        'po_customer_unblock_requests_id_poc_not_null' => 'po_customer_unblock_requests_po_customer_id_not_null',
    ];

    private const INDEXES = [
        'po_customer_unblock_requests_id_poc_index' => 'po_customer_unblock_requests_po_customer_id_index',
    ];

    public function up(): void
    {
        $this->assertUpPreconditions();

        $this->renameColumns(self::COLUMNS);
        $this->renameConstraints(self::CONSTRAINTS);
        $this->renameIndexes(self::INDEXES);
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        $this->renameIndexes(array_flip(self::INDEXES));
        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameColumns(array_flip(self::COLUMNS));
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE)) {
            throw new RuntimeException('Table po_customer_unblock_requests does not exist.');
        }

        if (! $this->tableExists('po_customers')) {
            throw new RuntimeException('Table po_customers does not exist.');
        }

        foreach (array_keys(self::COLUMNS) as $column) {
            if (! $this->columnExists($column)) {
                throw new RuntimeException("Column po_customer_unblock_requests.{$column} does not exist.");
            }
        }

        foreach (array_values(self::COLUMNS) as $column) {
            if ($this->columnExists($column)) {
                throw new RuntimeException("Column po_customer_unblock_requests.{$column} already exists.");
            }
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE)) {
            throw new RuntimeException('Table po_customer_unblock_requests does not exist.');
        }

        foreach (array_values(self::COLUMNS) as $column) {
            if (! $this->columnExists($column)) {
                throw new RuntimeException("Column po_customer_unblock_requests.{$column} does not exist.");
            }
        }

        foreach (array_keys(self::COLUMNS) as $column) {
            if ($this->columnExists($column)) {
                throw new RuntimeException("Column po_customer_unblock_requests.{$column} already exists.");
            }
        }
    }

    private function renameColumns(array $map): void
    {
        foreach ($map as $from => $to) {
            DB::statement("ALTER TABLE po_customer_unblock_requests RENAME COLUMN {$from} TO {$to}");
        }
    }

    private function renameConstraints(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($this->constraintExists($from)) {
                DB::statement("ALTER TABLE po_customer_unblock_requests RENAME CONSTRAINT {$from} TO {$to}");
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

    private function tableExists(string $table): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relname = ? AND c.relkind = 'r'",
            [$table]
        ) !== null;
    }

    private function columnExists(string $column): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?',
            [self::TABLE, $column]
        ) !== null;
    }

    private function constraintExists(string $constraint): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM pg_constraint WHERE conrelid = to_regclass(?) AND conname = ?',
            [self::TABLE, $constraint]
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
