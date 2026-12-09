<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONSTRAINT = 'delivery_plan_items_volume_check';

    public function up(): void
    {
        DB::transaction(function () {
            $this->assertConstraintExists();

            if ($this->constraintAllowsZero()) {
                throw new RuntimeException('Constraint delivery_plan_items_volume_check already allows zero volume.');
            }

            $this->replaceConstraint('volume >= 0');
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->assertDownPreconditions();

            $this->replaceConstraint('volume > 0');
        });
    }

    private function replaceConstraint(string $condition): void
    {
        DB::statement('ALTER TABLE delivery_plan_items DROP CONSTRAINT ' . self::CONSTRAINT);
        DB::statement('ALTER TABLE delivery_plan_items ADD CONSTRAINT ' . self::CONSTRAINT . " CHECK ({$condition})");
    }

    private function assertDownPreconditions(): void
    {
        $this->assertConstraintExists();

        if (! $this->constraintAllowsZero()) {
            throw new RuntimeException('Constraint delivery_plan_items_volume_check already rejects zero volume.');
        }

        $emptiedItems = DB::table('delivery_plan_items')->where('volume', 0)->count();

        if ($emptiedItems > 0) {
            throw new RuntimeException(
                "Cannot restore delivery_plan_items_volume_check; {$emptiedItems} items have zero volume."
            );
        }

        $returns = Schema::hasTable('delivery_plan_volume_returns')
            ? DB::table('delivery_plan_volume_returns')->count()
            : 0;

        if ($returns > 0) {
            throw new RuntimeException(
                "Cannot restore delivery_plan_items_volume_check; delivery_plan_volume_returns holds {$returns} rows."
            );
        }
    }

    private function assertConstraintExists(): void
    {
        if (! Schema::hasTable('delivery_plan_items')) {
            throw new RuntimeException('Table delivery_plan_items does not exist.');
        }

        if ($this->constraintDefinition() === null) {
            throw new RuntimeException('Constraint delivery_plan_items_volume_check does not exist.');
        }
    }

    private function constraintAllowsZero(): bool
    {
        return str_contains((string) $this->constraintDefinition(), '>=');
    }

    private function constraintDefinition(): ?string
    {
        return DB::selectOne(
            'SELECT pg_get_constraintdef(oid) AS definition FROM pg_constraint '
            . "WHERE conrelid = to_regclass('delivery_plan_items') AND conname = ?",
            [self::CONSTRAINT]
        )?->definition;
    }
};
