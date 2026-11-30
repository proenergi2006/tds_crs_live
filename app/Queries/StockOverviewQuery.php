<?php

namespace App\Queries;

use Illuminate\Support\Collection;

class StockOverviewQuery
{
    private const UNIT = 'm3';

    public function __construct(
        private readonly StockBalanceQuery $balances,
        private readonly PoSupplierPipelineQuery $pipeline,
        private readonly StockActivityFeedQuery $activities
    ) {
    }

    public function get(): array
    {
        $rows = $this->balances->get();

        return [
            'unit' => self::UNIT,
            'by_supplier' => $this->bySupplier($rows),
            'by_product' => $this->byProduct($rows),
            'open_po_realization' => $this->pipeline->openRealization(),
            'recent_activities' => $this->activities->get(),
        ];
    }

    private function bySupplier(Collection $rows): array
    {
        return $rows
            ->groupBy('supplier_id')
            ->map(fn (Collection $group, $supplierId) => [
                'id' => (int) $supplierId,
                'name' => $group->first()->supplier?->name,
                'on_hand' => (float) $group->sum('on_hand'),
                'on_order' => (float) $group->sum('on_order'),
            ])
            ->filter(fn (array $row) => $row['on_hand'] != 0 || $row['on_order'] != 0)
            ->sortByDesc(fn (array $row) => $row['on_hand'] + $row['on_order'])
            ->values()
            ->all();
    }

    private function byProduct(Collection $rows): array
    {
        return $rows
            ->groupBy('product_id')
            ->map(function (Collection $group, $productId) {
                $product = $group->first()->product;

                return [
                    'id' => (int) $productId,
                    'name' => $product?->nama_produk,
                    'size' => $product?->ukuran?->nama_ukuran,
                    'on_hand' => (float) $group->sum('on_hand'),
                ];
            })
            ->filter(fn (array $row) => $row['on_hand'] > 0)
            ->sortByDesc('on_hand')
            ->values()
            ->all();
    }
}
