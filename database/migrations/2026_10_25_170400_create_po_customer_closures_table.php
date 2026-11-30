<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEMPLATE_CODE = 'po_customer_closure';

    private const TEMPLATE_NAME = 'Close Sisa PO Customer';

    private const STEP_NAME = 'Branch Manager';

    private const BRANCH_MANAGER_ROLE_ID = 8;

    public function up(): void
    {
        $this->assertUpPreconditions();

        Schema::create('po_customer_closures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_customer_id');
            $table->text('reason');
            $table->string('revised_customer_po_number')->nullable();
            $table->string('revised_customer_po_file_path')->nullable();
            $table->string('status');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('po_customer_id');

            $table->foreign('po_customer_id')->references('id')->on('po_customers')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        $this->ensureTemplate();
    }

    public function down(): void
    {
        if (! Schema::hasTable('po_customer_closures')) {
            throw new RuntimeException('Table po_customer_closures does not exist.');
        }

        $rows = DB::table('po_customer_closures')->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop po_customer_closures; {$rows} rows exist.");
        }

        Schema::drop('po_customer_closures');
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable('po_customer_closures')) {
            throw new RuntimeException('Table po_customer_closures already exists.');
        }

        foreach (['po_customers', 'users', 'roles', 'approval_templates', 'approval_template_steps'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }

    private function ensureTemplate(): void
    {
        if (! DB::table('roles')->where('id', self::BRANCH_MANAGER_ROLE_ID)->exists()) {
            return;
        }

        $templateId = DB::table('approval_templates')->where('code', self::TEMPLATE_CODE)->value('id_template');

        if ($templateId === null) {
            $templateId = DB::table('approval_templates')->insertGetId([
                'code' => self::TEMPLATE_CODE,
                'name' => self::TEMPLATE_NAME,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_template');
        }

        $hasStep = DB::table('approval_template_steps')
            ->where('id_template', $templateId)
            ->where('step_order', 1)
            ->exists();

        if (! $hasStep) {
            DB::table('approval_template_steps')->insert([
                'id_template' => $templateId,
                'step_order' => 1,
                'step_name' => self::STEP_NAME,
                'id_role' => self::BRANCH_MANAGER_ROLE_ID,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
