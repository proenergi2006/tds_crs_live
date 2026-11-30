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

        Schema::create('proof_of_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_order_id');
            $table->string('result');
            $table->timestamp('received_at');
            $table->decimal('shrinkage_volume', 20, 2)->default(0);
            $table->decimal('received_volume', 20, 2);
            $table->decimal('shrinkage_tolerance_percent', 5, 2)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('delivery_order_id', 'proof_of_deliveries_delivery_order_id_unique');

            $table->foreign('delivery_order_id')->references('id')->on('delivery_orders')->restrictOnDelete();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::statement('ALTER TABLE proof_of_deliveries ADD CONSTRAINT proof_of_deliveries_shrinkage_volume_check CHECK (shrinkage_volume >= 0)');
        DB::statement('ALTER TABLE proof_of_deliveries ADD CONSTRAINT proof_of_deliveries_received_volume_check CHECK (received_volume >= 0)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('proof_of_deliveries')) {
            throw new RuntimeException('Table proof_of_deliveries does not exist.');
        }

        $rows = DB::table('proof_of_deliveries')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop proof_of_deliveries; {$rows} rows exist.");
        }

        Schema::drop('proof_of_deliveries');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('proof_of_deliveries')) {
            throw new RuntimeException('Table proof_of_deliveries already exists.');
        }

        foreach (['delivery_orders', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
