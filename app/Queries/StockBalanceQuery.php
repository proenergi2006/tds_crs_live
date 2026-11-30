<?php

namespace App\Queries;

use App\Enums\PoSupplierStatus;
use App\Enums\StockState;
use App\Models\Produk;
use App\Models\Supplier;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockBalanceQuery
{
    private const LEDGER_STATES = [
        'on_hand' => StockState::OnHand,
        'allocated' => StockState::Allocated,
        'in_transit' => StockState::InTransit,
        'blocked' => StockState::Blocked,
    ];

    public function get(array $filters = []): Collection
    {
        $rows = DB::query()
            ->fromSub($this->ledgerBalances($filters)->unionAll($this->onOrderBalances($filters)), 'balances')
            ->select('product_id', 'supplier_id')
            ->selectRaw('SUM(on_order) AS on_order, SUM(on_hand) AS on_hand, SUM(allocated) AS allocated, SUM(in_transit) AS in_transit, SUM(blocked) AS blocked')
            ->groupBy('product_id', 'supplier_id')
            ->havingRaw('SUM(on_order) <> 0 OR SUM(on_hand) <> 0 OR SUM(allocated) <> 0 OR SUM(in_transit) <> 0 OR SUM(blocked) <> 0')
            ->orderBy('supplier_id')
            ->orderBy('product_id')
            ->get();

        return $this->attachReferences($rows);
    }

    private function ledgerBalances(array $filters): QueryBuilder
    {
        $query = DB::table('stock_movements')
            ->select('product_id', 'supplier_id')
            ->selectRaw('0 AS on_order');

        foreach (self::LEDGER_STATES as $alias => $state) {
            $query->selectRaw(
                "SUM(CASE WHEN to_state = ? THEN volume ELSE 0 END) - SUM(CASE WHEN from_state = ? THEN volume ELSE 0 END) AS {$alias}",
                [$state->value, $state->value]
            );
        }

        $query->groupBy('product_id', 'supplier_id');

        return $this->applyFilters($query, 'product_id', 'supplier_id', $filters);
    }

    private function onOrderBalances(array $filters): QueryBuilder
    {
        $query = DB::table('po_supplier_items AS i')
            ->join('po_suppliers AS p', 'p.id', '=', 'i.po_supplier_id')
            ->where('p.status', PoSupplierStatus::Approved->value)
            ->selectRaw('i.product_id, p.supplier_id, SUM(GREATEST(i.volume - COALESCE(i.closed_volume, 0) - COALESCE((SELECT SUM(gi.received_volume) FROM goods_receipt_items gi JOIN goods_receipts g ON g.id = gi.goods_receipt_id WHERE gi.po_supplier_item_id = i.id AND g.cancelled_at IS NULL), 0), 0)) AS on_order, 0 AS on_hand, 0 AS allocated, 0 AS in_transit, 0 AS blocked')
            ->groupBy('i.product_id', 'p.supplier_id');

        return $this->applyFilters($query, 'i.product_id', 'p.supplier_id', $filters);
    }

    private function applyFilters(
        QueryBuilder $query,
        string $productColumn,
        string $supplierColumn,
        array $filters
    ): QueryBuilder {
        if (isset($filters['product_id'])) {
            $query->where($productColumn, $filters['product_id']);
        }

        if (isset($filters['product_ids'])) {
            $query->whereIn($productColumn, $filters['product_ids']);
        }

        if (isset($filters['supplier_id'])) {
            $query->where($supplierColumn, $filters['supplier_id']);
        }

        return $query;
    }

    private function attachReferences(Collection $rows): Collection
    {
        $products = Produk::with('ukuran')
            ->whereIn('id_produk', $rows->pluck('product_id')->unique()->all())
            ->get()
            ->keyBy('id_produk');

        $suppliers = Supplier::query()
            ->select(['id', 'name'])
            ->whereIn('id', $rows->pluck('supplier_id')->unique()->all())
            ->get()
            ->keyBy('id');

        foreach ($rows as $row) {
            $row->product = $products[$row->product_id] ?? null;
            $row->supplier = $suppliers[$row->supplier_id] ?? null;
        }

        return $rows;
    }
}
