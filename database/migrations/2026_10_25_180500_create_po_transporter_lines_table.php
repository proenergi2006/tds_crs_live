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

        Schema::create('po_transporter_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_transporter_id');
            $table->string('transport_type');
            $table->unsignedBigInteger('transport_tariff_id')->nullable();
            $table->decimal('volume', 20, 2);
            $table->decimal('rate', 20, 2);
            $table->decimal('amount', 20, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('po_transporter_id', 'po_transporter_lines_po_transporter_id_index');

            $table->foreign('po_transporter_id')->references('id')->on('po_transporters')->cascadeOnDelete();
            $table->foreign('transport_tariff_id')->references('id')->on('transport_tariffs')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE po_transporter_lines ADD CONSTRAINT po_transporter_lines_volume_check CHECK (volume > 0)');
        DB::statement('ALTER TABLE po_transporter_lines ADD CONSTRAINT po_transporter_lines_rate_check CHECK (rate >= 0)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('po_transporter_lines')) {
            throw new RuntimeException('Table po_transporter_lines does not exist.');
        }

        $rows = DB::table('po_transporter_lines')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop po_transporter_lines; {$rows} rows exist.");
        }

        Schema::drop('po_transporter_lines');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('po_transporter_lines')) {
            throw new RuntimeException('Table po_transporter_lines already exists.');
        }

        foreach (['po_transporters', 'transport_tariffs'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
