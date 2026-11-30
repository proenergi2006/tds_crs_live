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

        Schema::create('delivery_order_crews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_order_id');
            $table->unsignedBigInteger('personnel_id');
            $table->string('role');
            $table->timestamps();

            $table->unique(['delivery_order_id', 'personnel_id'], 'delivery_order_crews_order_personnel_unique');

            $table->foreign('delivery_order_id')->references('id')->on('delivery_orders')->cascadeOnDelete();
            $table->foreign('personnel_id')->references('id')->on('personnels')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('delivery_order_crews')) {
            throw new RuntimeException('Table delivery_order_crews does not exist.');
        }

        $rows = DB::table('delivery_order_crews')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop delivery_order_crews; {$rows} rows exist.");
        }

        Schema::drop('delivery_order_crews');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('delivery_order_crews')) {
            throw new RuntimeException('Table delivery_order_crews already exists.');
        }

        foreach (['delivery_orders', 'personnels'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
