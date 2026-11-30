<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertUpPreconditions();

        DB::statement('ALTER TABLE po_customer_items ADD COLUMN closed_volume numeric(20,2) NULL');
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        DB::statement('ALTER TABLE po_customer_items DROP COLUMN closed_volume');
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists('po_customer_items')) {
            throw new RuntimeException('Table po_customer_items does not exist.');
        }

        if ($this->columnExists('po_customer_items', 'closed_volume')) {
            throw new RuntimeException('Column po_customer_items.closed_volume already exists.');
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists('po_customer_items')) {
            throw new RuntimeException('Table po_customer_items does not exist.');
        }

        if (! $this->columnExists('po_customer_items', 'closed_volume')) {
            throw new RuntimeException('Column po_customer_items.closed_volume does not exist.');
        }

        $closed = DB::selectOne('SELECT COUNT(*) AS total FROM po_customer_items WHERE closed_volume IS NOT NULL');

        if ($closed->total > 0) {
            throw new RuntimeException("Cannot drop po_customer_items.closed_volume; {$closed->total} rows have closed volume.");
        }
    }

    private function tableExists(string $table): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relname = ? AND c.relkind = 'r'",
            [$table]
        ) !== null;
    }

    private function columnExists(string $table, string $column): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?',
            [$table, $column]
        ) !== null;
    }
};
