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

        Schema::create('invoice_groups', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('po_customer_id');
            $table->string('branch_code', 10);
            $table->date('invoice_date');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('number', 'invoice_groups_number_unique');
            $table->index('customer_id', 'invoice_groups_customer_id_index');
            $table->index('po_customer_id', 'invoice_groups_po_customer_id_index');

            $table->foreign('customer_id')->references('id_customer')->on('customers')->restrictOnDelete();
            $table->foreign('po_customer_id')->references('id')->on('po_customers')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('invoice_groups')) {
            throw new RuntimeException('Table invoice_groups does not exist.');
        }

        $rows = DB::table('invoice_groups')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop invoice_groups; {$rows} rows exist.");
        }

        Schema::drop('invoice_groups');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('invoice_groups')) {
            throw new RuntimeException('Table invoice_groups already exists.');
        }

        foreach (['customers', 'po_customers', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
