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

        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->unsignedBigInteger('delivery_plan_item_id');
            $table->smallInteger('trip_no');
            $table->decimal('planned_volume', 20, 2);
            $table->unsignedBigInteger('po_transporter_line_id')->nullable();
            $table->string('transport_type')->nullable();
            $table->unsignedBigInteger('truck_id')->nullable();
            $table->unsignedBigInteger('vessel_id')->nullable();
            $table->decimal('loaded_volume', 20, 2)->nullable();
            $table->timestamp('estimated_loading_at')->nullable();
            $table->timestamp('estimated_arrival_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->unsignedBigInteger('dispatched_by')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('number', 'delivery_orders_number_unique');
            $table->unique(['delivery_plan_item_id', 'trip_no'], 'delivery_orders_item_trip_no_unique');
            $table->index('po_transporter_line_id', 'delivery_orders_po_transporter_line_id_index');

            $table->foreign('delivery_plan_item_id')->references('id')->on('delivery_plan_items')->restrictOnDelete();
            $table->foreign('po_transporter_line_id')->references('id')->on('po_transporter_lines')->restrictOnDelete();
            $table->foreign('truck_id')->references('id')->on('trucks')->restrictOnDelete();
            $table->foreign('vessel_id')->references('id')->on('vessels')->restrictOnDelete();
            $table->foreign('dispatched_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::statement('ALTER TABLE delivery_orders ADD CONSTRAINT delivery_orders_planned_volume_check CHECK (planned_volume > 0)');
        DB::statement('ALTER TABLE delivery_orders ADD CONSTRAINT delivery_orders_loaded_volume_check CHECK (loaded_volume IS NULL OR loaded_volume > 0)');
        DB::statement(
            "ALTER TABLE delivery_orders ADD CONSTRAINT delivery_orders_unit_check CHECK ((truck_id IS NULL OR vessel_id IS NULL) AND (transport_type IS NULL OR (transport_type = 'TRUCK' AND vessel_id IS NULL) OR (transport_type = 'VESSEL' AND truck_id IS NULL)))"
        );
        DB::statement(
            "ALTER TABLE delivery_orders ADD CONSTRAINT delivery_orders_dispatch_check CHECK (dispatched_at IS NULL OR (loaded_volume IS NOT NULL AND po_transporter_line_id IS NOT NULL AND transport_type IS NOT NULL))"
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('delivery_orders')) {
            throw new RuntimeException('Table delivery_orders does not exist.');
        }

        $rows = DB::table('delivery_orders')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop delivery_orders; {$rows} rows exist.");
        }

        Schema::drop('delivery_orders');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('delivery_orders')) {
            throw new RuntimeException('Table delivery_orders already exists.');
        }

        foreach (['delivery_plan_items', 'po_transporter_lines', 'trucks', 'vessels', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
