<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE = 'sales_confirmation';

    private const FOREIGN_KEY = 'sales_confirmation_po_customer_id_foreign';

    public function up(): void
    {
        $this->assertUpPreconditions();
        $this->assertNoOrphans();

        DB::statement(
            'ALTER TABLE sales_confirmation ADD CONSTRAINT ' . self::FOREIGN_KEY
            . ' FOREIGN KEY (po_customer_id) REFERENCES po_customers(id) ON DELETE RESTRICT'
        );
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        DB::statement('ALTER TABLE sales_confirmation DROP CONSTRAINT ' . self::FOREIGN_KEY);
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE)) {
            throw new RuntimeException('Table sales_confirmation does not exist.');
        }

        if (! $this->tableExists('po_customers')) {
            throw new RuntimeException('Table po_customers does not exist.');
        }

        if (! $this->columnExists('po_customer_id')) {
            throw new RuntimeException('Column sales_confirmation.po_customer_id does not exist.');
        }

        if ($this->constraintExists(self::FOREIGN_KEY)) {
            throw new RuntimeException('Constraint ' . self::FOREIGN_KEY . ' already exists.');
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->constraintExists(self::FOREIGN_KEY)) {
            throw new RuntimeException('Constraint ' . self::FOREIGN_KEY . ' does not exist.');
        }
    }

    private function assertNoOrphans(): void
    {
        $orphans = DB::select(
            'SELECT sc.id FROM sales_confirmation sc WHERE NOT EXISTS (SELECT 1 FROM po_customers pc WHERE pc.id = sc.po_customer_id) ORDER BY sc.id'
        );

        if ($orphans !== []) {
            $ids = implode(', ', array_map(fn ($row) => $row->id, $orphans));

            throw new RuntimeException('Cannot add ' . self::FOREIGN_KEY . "; orphan sales_confirmation ids: {$ids}");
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
};
