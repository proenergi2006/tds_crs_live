<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_movements')) {
            throw new RuntimeException('Table stock_movements already exists.');
        }

        foreach (['produks', 'suppliers', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('supplier_id');
            $table->string('movement_type');
            $table->string('from_state')->nullable();
            $table->string('to_state')->nullable();
            $table->decimal('volume', 20, 2);
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->timestamp('moved_at');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('product_id')->references('id_produk')->on('produks')->restrictOnDelete();
            $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete();

            $table->index(['product_id', 'supplier_id'], 'stock_movements_product_supplier_index');
            $table->index('supplier_id', 'stock_movements_supplier_id_index');
            $table->index(['reference_type', 'reference_id'], 'stock_movements_reference_index');
        });

        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_volume_check CHECK (volume > 0)');
        DB::statement(
            'ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_state_check CHECK (from_state IS NOT NULL OR to_state IS NOT NULL)'
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_movements')) {
            $total = DB::table('stock_movements')->count();

            if ($total > 0) {
                throw new RuntimeException("Cannot drop stock_movements; it still contains {$total} rows.");
            }
        }

        Schema::dropIfExists('stock_movements');
    }
};
