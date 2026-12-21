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

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 45);
            $table->unsignedBigInteger('invoice_group_id')->nullable();
            $table->string('group_suffix', 3)->nullable();
            $table->unsignedBigInteger('delivery_order_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('po_customer_id');
            $table->string('branch_code', 10);
            $table->date('invoice_date');
            $table->date('due_date');
            $table->string('payment_type');
            $table->unsignedInteger('payment_term_days')->nullable();
            $table->decimal('volume', 12, 2);
            $table->decimal('material_price', 15, 2);
            $table->decimal('transport_price', 15, 2);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('dpp', 15, 2);
            $table->decimal('ppn', 15, 2);
            $table->decimal('total', 15, 2);
            $table->decimal('ppn_rate', 5, 4);
            $table->decimal('settled_amount', 15, 2)->default(0);
            $table->jsonb('bill_to');
            $table->string('status');
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('number', 'invoices_number_unique');
            $table->index(['customer_id', 'status'], 'invoices_customer_id_status_index');
            $table->index('due_date', 'invoices_due_date_index');
            $table->index('po_customer_id', 'invoices_po_customer_id_index');
            $table->index('invoice_group_id', 'invoices_invoice_group_id_index');

            $table->foreign('invoice_group_id')->references('id')->on('invoice_groups')->restrictOnDelete();
            $table->foreign('delivery_order_id')->references('id')->on('delivery_orders')->restrictOnDelete();
            $table->foreign('customer_id')->references('id_customer')->on('customers')->restrictOnDelete();
            $table->foreign('po_customer_id')->references('id')->on('po_customers')->restrictOnDelete();
            $table->foreign('cancelled_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::statement("CREATE UNIQUE INDEX invoices_delivery_order_issued_unique ON invoices (delivery_order_id) WHERE status = 'issued'");
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_settled_amount_check CHECK (settled_amount >= 0)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('invoices')) {
            throw new RuntimeException('Table invoices does not exist.');
        }

        $rows = DB::table('invoices')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop invoices; {$rows} rows exist.");
        }

        Schema::drop('invoices');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('invoices')) {
            throw new RuntimeException('Table invoices already exists.');
        }

        foreach (['invoice_groups', 'delivery_orders', 'customers', 'po_customers', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
