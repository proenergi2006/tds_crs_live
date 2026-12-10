<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMN = 'allocation_request_status';

    private const STATUS_DRAFT = 'draft';

    private const STATUS_SUBMITTED = 'submitted';

    private const HISTORY_TABLES = ['process_events', 'delivery_plan_volume_returns'];

    private const REQUIRED_TABLES = ['delivery_plans', 'delivery_plan_items', 'delivery_orders', 'stock_allocations'];

    public function up(): void
    {
        DB::transaction(function () {
            $this->assertUpPreconditions();

            Schema::table('delivery_plans', function (Blueprint $table) {
                $table->string(self::COLUMN)->default(self::STATUS_DRAFT);
            });

            $this->markHandedOverPlansAsSubmitted();
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->assertDownPreconditions();

            Schema::table('delivery_plans', function (Blueprint $table) {
                $table->dropColumn(self::COLUMN);
            });
        });
    }

    private function markHandedOverPlansAsSubmitted(): void
    {
        $planItems = 'FROM delivery_plan_items dpi WHERE dpi.delivery_plan_id = delivery_plans.id';
        $splitComplete = "(EXISTS (SELECT 1 {$planItems}) AND NOT EXISTS (SELECT 1 {$planItems}"
            . ' AND dpi.volume <> (SELECT COALESCE(SUM(dt.planned_volume), 0) FROM delivery_orders dt WHERE dt.delivery_plan_item_id = dpi.id)))';
        $everAllocated = 'EXISTS (SELECT 1 FROM stock_allocations sa WHERE sa.delivery_plan_id = delivery_plans.id)';

        DB::update(
            'UPDATE delivery_plans SET ' . self::COLUMN . " = ? WHERE {$splitComplete} OR {$everAllocated}",
            [self::STATUS_SUBMITTED]
        );
    }

    private function assertUpPreconditions(): void
    {
        $this->assertTablesExist();

        if (Schema::hasColumn('delivery_plans', self::COLUMN)) {
            throw new RuntimeException('Column delivery_plans.allocation_request_status already exists.');
        }
    }

    private function assertDownPreconditions(): void
    {
        $this->assertTablesExist();

        if (! Schema::hasColumn('delivery_plans', self::COLUMN)) {
            throw new RuntimeException('Column delivery_plans.allocation_request_status does not exist.');
        }

        foreach (self::HISTORY_TABLES as $table) {
            $rows = Schema::hasTable($table) ? DB::table($table)->count() : 0;

            if ($rows > 0) {
                throw new RuntimeException(
                    "Cannot drop delivery_plans.allocation_request_status; {$table} holds {$rows} rows."
                );
            }
        }
    }

    private function assertTablesExist(): void
    {
        foreach (self::REQUIRED_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
