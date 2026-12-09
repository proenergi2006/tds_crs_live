<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $this->assertNoValueWouldBeLost();

            Schema::table('quotation_items', function (Blueprint $table) {
                $table->decimal('refund', 20, 2)->default(0);
                $table->decimal('other_cost', 20, 2)->default(0);
            });

            DB::statement(
                'UPDATE quotation_items qi SET refund = COALESCE(q.refund, 0), other_cost = COALESCE(q.other_cost, 0)
                FROM quotations q WHERE q.id = qi.quotation_id'
            );

            Schema::table('quotations', function (Blueprint $table) {
                $table->dropColumn(['refund', 'other_cost']);
            });
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->assertItemValuesAreUniformPerQuotation();

            Schema::table('quotations', function (Blueprint $table) {
                $table->decimal('refund', 20, 2)->nullable();
                $table->decimal('other_cost', 20, 2)->nullable();
            });

            DB::statement(
                'UPDATE quotations q SET refund = qi.refund, other_cost = qi.other_cost
                FROM (
                    SELECT quotation_id, MAX(refund) AS refund, MAX(other_cost) AS other_cost
                    FROM quotation_items GROUP BY quotation_id
                ) qi WHERE qi.quotation_id = q.id'
            );

            Schema::table('quotation_items', function (Blueprint $table) {
                $table->dropColumn(['refund', 'other_cost']);
            });
        });
    }

    private function assertNoValueWouldBeLost(): void
    {
        $ids = DB::table('quotations')
            ->where(fn ($query) => $query->where('refund', '>', 0)->orWhere('other_cost', '>', 0))
            ->whereNotExists(fn ($query) => $query
                ->from('quotation_items')
                ->whereColumn('quotation_items.quotation_id', 'quotations.id'))
            ->orderBy('id')
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            throw new RuntimeException(
                'Cannot move quotations.refund and quotations.other_cost to quotation_items; quotations with a value but no item: '
                . $ids->implode(', ') . '.'
            );
        }
    }

    private function assertItemValuesAreUniformPerQuotation(): void
    {
        $ids = DB::table('quotation_items')
            ->groupBy('quotation_id')
            ->havingRaw('COUNT(DISTINCT refund) > 1 OR COUNT(DISTINCT other_cost) > 1')
            ->orderBy('quotation_id')
            ->pluck('quotation_id');

        if ($ids->isNotEmpty()) {
            throw new RuntimeException(
                'Cannot restore quotations.refund and quotations.other_cost; items hold different values for quotations: '
                . $ids->implode(', ') . '.'
            );
        }
    }
};
