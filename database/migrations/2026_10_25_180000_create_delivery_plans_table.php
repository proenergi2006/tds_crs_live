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

        Schema::create('delivery_plans', function (Blueprint $table) {
            $table->id();
            $table->string('number');
            $table->unsignedBigInteger('po_customer_id');
            $table->unsignedBigInteger('customer_lcr_id');
            $table->date('planned_date');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('number', 'delivery_plans_number_unique');
            $table->index('po_customer_id');
            $table->index('planned_date');

            $table->foreign('po_customer_id')->references('id')->on('po_customers')->restrictOnDelete();
            $table->foreign('customer_lcr_id')->references('id_lcr')->on('customer_lcr')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('delivery_plans')) {
            throw new RuntimeException('Table delivery_plans does not exist.');
        }

        $rows = DB::table('delivery_plans')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop delivery_plans; {$rows} rows exist.");
        }

        Schema::drop('delivery_plans');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('delivery_plans')) {
            throw new RuntimeException('Table delivery_plans already exists.');
        }

        foreach (['po_customers', 'customer_lcr', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
