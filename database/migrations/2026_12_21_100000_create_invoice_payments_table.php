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

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('invoice_group_id')->nullable();
            $table->date('paid_at');
            $table->decimal('amount', 15, 2);
            $table->string('bank_account_code');
            $table->string('bank_reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->string('status');
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('invoice_id', 'invoice_payments_invoice_id_index');
            $table->index('invoice_group_id', 'invoice_payments_invoice_group_id_index');
            $table->index(['status', 'paid_at'], 'invoice_payments_status_paid_at_index');

            $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
            $table->foreign('invoice_group_id')->references('id')->on('invoice_groups')->restrictOnDelete();
            $table->foreign('cancelled_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::statement("CREATE UNIQUE INDEX invoice_payments_invoice_active_unique ON invoice_payments (invoice_id) WHERE status = 'active'");
        DB::statement('ALTER TABLE invoice_payments ADD CONSTRAINT invoice_payments_amount_check CHECK (amount > 0)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('invoice_payments')) {
            throw new RuntimeException('Table invoice_payments does not exist.');
        }

        $rows = DB::table('invoice_payments')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop invoice_payments; {$rows} rows exist.");
        }

        Schema::drop('invoice_payments');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('invoice_payments')) {
            throw new RuntimeException('Table invoice_payments already exists.');
        }

        foreach (['invoices', 'invoice_groups', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
