<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertNoPrDetailReferencesPlan();

        if (Schema::hasTable('pro_pr_detail')) {
            DB::statement('ALTER TABLE pro_pr_detail DROP CONSTRAINT IF EXISTS pro_pr_detail_fk_plan');
        }

        Schema::dropIfExists('po_customer_plan');
    }

    public function down(): void
    {
        if (! Schema::hasTable('po_customer_plan')) {
            Schema::create('po_customer_plan', function (Blueprint $table) {
                $table->increments('id_plan');
                $table->bigInteger('id_poc');
                $table->integer('id_lcr');
                $table->date('tanggal_kirim')->nullable();
                $table->integer('volume_kirim')->nullable();
                $table->integer('realisasi_kirim')->default(0);
                $table->tinyInteger('is_urgent')->default(0);
                $table->string('top_plan', 20)->nullable();
                $table->string('actual_top_plan', 50)->nullable();
                $table->string('pelanggan_plan', 30)->nullable();
                $table->integer('ar_notyet')->nullable();
                $table->integer('ar_satu')->nullable();
                $table->integer('ar_dua')->nullable();
                $table->integer('kredit_limit')->nullable();
                $table->tinyInteger('status_plan')->default(0);
                $table->string('status_jadwal', 1500)->nullable();
                $table->tinyInteger('ask_approval')->default(0);
                $table->text('catatan_reschedule')->nullable();
                $table->tinyInteger('is_approved')->default(1);
                $table->dateTime('created_time');
                $table->string('created_ip', 20);
                $table->string('created_by', 50);
                $table->integer('splitted_from_plan')->nullable();
                $table->integer('vol_ori_plan')->nullable();

                $table->index(['id_poc']);
            });
        }

        if (Schema::hasTable('pro_pr_detail') && ! $this->planForeignKeyExists()) {
            DB::statement('ALTER TABLE pro_pr_detail ADD CONSTRAINT pro_pr_detail_fk_plan FOREIGN KEY (id_plan) REFERENCES po_customer_plan (id_plan) ON DELETE RESTRICT ON UPDATE CASCADE');
        }
    }

    private function assertNoPrDetailReferencesPlan(): void
    {
        if (! Schema::hasTable('pro_pr_detail')) {
            return;
        }

        $count = DB::table('pro_pr_detail')->whereNotNull('id_plan')->count();

        if ($count > 0) {
            throw new RuntimeException('Cannot drop po_customer_plan; pro_pr_detail still references '.$count.' plan rows.');
        }
    }

    private function planForeignKeyExists(): bool
    {
        return DB::table('pg_constraint')
            ->where('conname', 'pro_pr_detail_fk_plan')
            ->exists();
    }
};
