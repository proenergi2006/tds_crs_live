<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'delivery_plan_volume_returns';

    public function up(): void
    {
        DB::transaction(function () {
            $this->assertUpPreconditions();

            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('delivery_plan_item_id');
                $table->unsignedBigInteger('process_event_id');
                $table->decimal('volume', 20, 2);

                $table->unique(['process_event_id', 'delivery_plan_item_id'], 'delivery_plan_volume_returns_event_item_unique');
                $table->index('delivery_plan_item_id', 'delivery_plan_volume_returns_item_index');

                $table->foreign('delivery_plan_item_id')->references('id')->on('delivery_plan_items')->restrictOnDelete();
                $table->foreign('process_event_id')->references('id')->on('process_events')->restrictOnDelete();
            });

            DB::statement('ALTER TABLE delivery_plan_volume_returns ADD CONSTRAINT delivery_plan_volume_returns_volume_check CHECK (volume > 0)');
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->assertDownPreconditions();

            Schema::drop(self::TABLE);
        });
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            throw new RuntimeException('Table delivery_plan_volume_returns already exists.');
        }

        foreach (['delivery_plan_items', 'process_events'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            throw new RuntimeException('Table delivery_plan_volume_returns does not exist.');
        }

        $rows = DB::table(self::TABLE)->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop delivery_plan_volume_returns; {$rows} rows exist.");
        }
    }
};
