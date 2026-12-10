<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'process_events';

    public function up(): void
    {
        DB::transaction(function () {
            $this->assertUpPreconditions();

            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->id();
                $table->string('subject_type');
                $table->unsignedBigInteger('subject_id');
                $table->string('event');
                $table->string('from_state')->nullable();
                $table->string('to_state')->nullable();
                $table->string('reason_code')->nullable();
                $table->text('notes')->nullable();
                $table->jsonb('meta')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->timestamp('occurred_at');

                $table->index(['subject_type', 'subject_id', 'occurred_at'], 'process_events_subject_occurred_at_index');
                $table->index(['event', 'occurred_at'], 'process_events_event_occurred_at_index');

                $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
            });
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->assertDownPreconditions();

            Schema::drop(self::TABLE);
        });
    }

    private function assertUpPreconditions(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            throw new RuntimeException('Table process_events already exists.');
        }

        if (! Schema::hasTable('users')) {
            throw new RuntimeException('Table users does not exist.');
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            throw new RuntimeException('Table process_events does not exist.');
        }

        $rows = DB::table(self::TABLE)->count();

        if ($rows > 0) {
            throw new RuntimeException("Cannot drop process_events; {$rows} rows exist.");
        }
    }
};
