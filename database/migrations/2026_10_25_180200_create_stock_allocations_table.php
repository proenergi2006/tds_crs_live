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

        Schema::create('stock_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_plan_id');
            $table->string('number');
            $table->unsignedBigInteger('supplier_id');
            $table->string('status');
            $table->timestamp('completed_at');
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('number', 'stock_allocations_number_unique');
            $table->index('delivery_plan_id');
            $table->index('supplier_id');

            $table->foreign('delivery_plan_id')->references('id')->on('delivery_plans')->restrictOnDelete();
            $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete();
            $table->foreign('completed_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('cancelled_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::statement("ALTER TABLE stock_allocations ADD CONSTRAINT stock_allocations_status_check CHECK (status IN ('completed', 'cancelled'))");
        DB::statement("ALTER TABLE stock_allocations ADD CONSTRAINT stock_allocations_cancelled_at_check CHECK ((status = 'cancelled') = (cancelled_at IS NOT NULL))");
        DB::statement("CREATE UNIQUE INDEX stock_allocations_active_per_plan_unique ON stock_allocations (delivery_plan_id) WHERE status = 'completed'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('stock_allocations')) {
            throw new RuntimeException('Table stock_allocations does not exist.');
        }

        $rows = DB::table('stock_allocations')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop stock_allocations; {$rows} rows exist.");
        }

        Schema::drop('stock_allocations');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('stock_allocations')) {
            throw new RuntimeException('Table stock_allocations already exists; drop the legacy table first.');
        }

        foreach (['suppliers', 'users', 'delivery_plans'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
