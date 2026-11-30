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

        Schema::create('po_transporters', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->unsignedBigInteger('delivery_plan_id');
            $table->unsignedBigInteger('transporter_id');
            $table->string('status');
            $table->unsignedSmallInteger('revision_no')->default(0);
            $table->decimal('subtotal', 20, 2)->default(0);
            $table->decimal('ppn_rate', 5, 4);
            $table->decimal('ppn_amount', 20, 2)->default(0);
            $table->decimal('total', 20, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('number', 'po_transporters_number_unique');
            $table->index('delivery_plan_id');
            $table->index('transporter_id');

            $table->foreign('delivery_plan_id')->references('id')->on('delivery_plans')->restrictOnDelete();
            $table->foreign('transporter_id')->references('id')->on('transporters')->restrictOnDelete();
            $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('cancelled_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('po_transporters')) {
            throw new RuntimeException('Table po_transporters does not exist.');
        }

        $rows = DB::table('po_transporters')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop po_transporters; {$rows} rows exist.");
        }

        Schema::drop('po_transporters');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('po_transporters')) {
            throw new RuntimeException('Table po_transporters already exists.');
        }

        foreach (['delivery_plans', 'transporters', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
