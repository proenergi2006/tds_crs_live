<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('customers_id_user_foreign');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('id_user', 'customers_id_user_foreign')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('customers_id_user_foreign');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('id_user', 'customers_id_user_foreign')
                ->references('id')->on('users')
                ->cascadeOnDelete();
        });
    }
};
