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

        Schema::create('po_transporter_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_transporter_id');
            $table->unsignedSmallInteger('revision_no');
            $table->text('reason')->nullable();
            $table->jsonb('snapshot');
            $table->string('pdf_path')->nullable();
            $table->timestamp('issued_at');
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamps();

            $table->unique(['po_transporter_id', 'revision_no'], 'po_transporter_revisions_po_revision_unique');

            $table->foreign('po_transporter_id')->references('id')->on('po_transporters')->cascadeOnDelete();
            $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('po_transporter_revisions')) {
            throw new RuntimeException('Table po_transporter_revisions does not exist.');
        }

        $rows = DB::table('po_transporter_revisions')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop po_transporter_revisions; {$rows} rows exist.");
        }

        Schema::drop('po_transporter_revisions');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('po_transporter_revisions')) {
            throw new RuntimeException('Table po_transporter_revisions already exists.');
        }

        foreach (['po_transporters', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
