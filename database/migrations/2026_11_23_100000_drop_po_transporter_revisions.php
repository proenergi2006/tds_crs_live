<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('po_transporters')
            ->where('status', 'revision_required')
            ->update(['status' => 'issued']);

        Schema::drop('po_transporter_revisions');

        Schema::table('po_transporters', function (Blueprint $table) {
            $table->dropColumn('revision_no');
        });
    }

    public function down(): void
    {
        Schema::table('po_transporters', function (Blueprint $table) {
            $table->unsignedSmallInteger('revision_no')->default(0)->after('status');
        });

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
};
