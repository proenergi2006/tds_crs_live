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

        Schema::create('stock_allocation_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_allocation_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('volume', 20, 2);
            $table->timestamps();

            $table->unique(['stock_allocation_id', 'product_id'], 'stock_allocation_lines_allocation_product_unique');
            $table->index('stock_allocation_id');

            $table->foreign('stock_allocation_id')->references('id')->on('stock_allocations')->restrictOnDelete();
            $table->foreign('product_id')->references('id_produk')->on('produks')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE stock_allocation_lines ADD CONSTRAINT stock_allocation_lines_volume_check CHECK (volume > 0)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('stock_allocation_lines')) {
            throw new RuntimeException('Table stock_allocation_lines does not exist.');
        }

        $rows = DB::table('stock_allocation_lines')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop stock_allocation_lines; {$rows} rows exist.");
        }

        Schema::drop('stock_allocation_lines');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('stock_allocation_lines')) {
            throw new RuntimeException('Table stock_allocation_lines already exists.');
        }

        foreach (['stock_allocations', 'produks'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
