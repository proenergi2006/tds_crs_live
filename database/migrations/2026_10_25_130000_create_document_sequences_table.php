<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('document_sequences')) {
            throw new RuntimeException('Table document_sequences already exists.');
        }

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type');
            $table->string('scope_key')->default('');
            $table->string('period_key')->default('');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['document_type', 'scope_key', 'period_key'], 'document_sequences_type_scope_period_unique');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('document_sequences')) {
            $total = DB::table('document_sequences')->count();

            if ($total > 0) {
                throw new RuntimeException("Cannot drop document_sequences; it still contains {$total} rows.");
            }
        }

        Schema::dropIfExists('document_sequences');
    }
};
