<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertUpPreconditions();

        Schema::create('delivery_plan_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_plan_id');
            $table->unsignedBigInteger('po_customer_item_id');
            $table->decimal('volume', 20, 2);
            $table->timestamps();

            $table->unique(['delivery_plan_id', 'po_customer_item_id'], 'delivery_plan_items_plan_po_item_unique');
            $table->index('po_customer_item_id');

            $table->foreign('delivery_plan_id')->references('id')->on('delivery_plans')->cascadeOnDelete();
            $table->foreign('po_customer_item_id')->references('id')->on('po_customer_items')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE delivery_plan_items ADD CONSTRAINT delivery_plan_items_volume_check CHECK (volume > 0)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('delivery_plan_items')) {
            throw new RuntimeException('Table delivery_plan_items does not exist.');
        }

        $rows = DB::table('delivery_plan_items')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop delivery_plan_items; {$rows} rows exist.");
        }

        Schema::drop('delivery_plan_items');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('delivery_plan_items')) {
            throw new RuntimeException('Table delivery_plan_items already exists.');
        }

        foreach (['delivery_plans', 'po_customer_items'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
