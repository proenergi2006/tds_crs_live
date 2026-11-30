<?php

namespace App\Queries;

use App\Enums\PoSupplierStatus;
use App\Models\Supplier;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class PoSupplierPipelineQuery
{
    private const SUPPLIER_LIMIT = 5;

    public function openRealization(): array
    {
        $open = fn () => DB::query()
            ->fromSub($this->approvedPoTotals(), 'po')
            ->whereRaw('NOT (ordered > 0 AND received + closed >= ordered)');

        $totals = $open()
            ->selectRaw('COALESCE(SUM(ordered), 0) AS ordered, COALESCE(SUM(received), 0) AS received, COALESCE(SUM(closed), 0) AS closed, COALESCE(SUM(GREATEST(ordered - closed - received, 0)), 0) AS remaining')
            ->first();

        $rows = $open()
            ->select('supplier_id')
            ->selectRaw('SUM(ordered) AS ordered, SUM(received) AS received')
            ->groupBy('supplier_id')
            ->orderByRaw('SUM(ordered) DESC')
            ->orderBy('supplier_id')
            ->limit(self::SUPPLIER_LIMIT)
            ->get();

        $suppliers = Supplier::whereIn('id', $rows->pluck('supplier_id')->all())->pluck('name', 'id');

        return [
            'ordered' => (float) $totals->ordered,
            'received' => (float) $totals->received,
            'closed' => (float) $totals->closed,
            'remaining' => (float) $totals->remaining,
            'received_ratio' => $this->ratio($totals->received, $totals->ordered),
            'top_suppliers' => $rows->map(fn ($row) => [
                'supplier' => ['id' => (int) $row->supplier_id, 'name' => $suppliers[$row->supplier_id] ?? null],
                'ordered' => (float) $row->ordered,
                'received' => (float) $row->received,
                'received_ratio' => $this->ratio($row->received, $row->ordered),
            ])->all(),
        ];
    }

    private function ratio(mixed $part, mixed $whole): float
    {
        return (float) $whole > 0 ? round((float) $part / (float) $whole, 4) : 0.0;
    }

    private function approvedPoTotals(): QueryBuilder
    {
        return DB::table('po_suppliers AS p')
            ->where('p.status', PoSupplierStatus::Approved->value)
            ->selectRaw('p.id, p.supplier_id')
            ->selectRaw('(SELECT COALESCE(SUM(i.volume), 0) FROM po_supplier_items i WHERE i.po_supplier_id = p.id) AS ordered')
            ->selectRaw('(SELECT COALESCE(SUM(COALESCE(i.closed_volume, 0)), 0) FROM po_supplier_items i WHERE i.po_supplier_id = p.id) AS closed')
            ->selectRaw('(SELECT COALESCE(SUM(gi.received_volume), 0) FROM goods_receipt_items gi JOIN po_supplier_items i ON i.id = gi.po_supplier_item_id JOIN goods_receipts g ON g.id = gi.goods_receipt_id WHERE i.po_supplier_id = p.id AND g.cancelled_at IS NULL) AS received');
    }
}
