<?php

namespace App\Queries;

use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Models\PoSupplier;
use App\Models\Produk;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockActivityFeedQuery
{
    private const LIMIT = 8;

    public function get(): array
    {
        $events = $this->events()->get();

        if ($events->isEmpty()) {
            return [];
        }

        $receiptIds = $events->whereIn('type', ['goods_receipt_recorded', 'goods_receipt_cancelled'])->pluck('source_id')->all();
        $poIds = $events->whereNotNull('po_id')->pluck('po_id')->unique()->all();
        $itemIds = $events->where('type', 'po_item_closed')->pluck('source_id')->all();

        $receipts = $this->receiptSummaries($receiptIds);
        $pos = $this->poSummaries($poIds);
        $closedItems = $this->closedItemSummaries($itemIds);
        $users = User::whereIn('id', $events->pluck('actor_id')->filter()->unique()->all())->pluck('name', 'id');

        return $events->map(function ($event) use ($receipts, $pos, $closedItems, $users) {
            $receipt = $receipts[$event->source_id] ?? null;
            $po = $pos[$event->po_id] ?? null;
            $closedItem = $closedItems[$event->source_id] ?? null;
            $poNumber = $po['number'] ?? '-';

            [$title, $detail] = match ($event->type) {
                'goods_receipt_recorded' => ['GR ' . $this->formatVolume($receipt['volume'] ?? 0) . ' m³ diterima', $receipt['detail'] ?? null],
                'goods_receipt_cancelled' => ['GR ' . $this->formatVolume($receipt['volume'] ?? 0) . ' m³ dibatalkan', $receipt['detail'] ?? null],
                'po_approved' => ["PO {$poNumber} disetujui", $po['detail'] ?? null],
                'po_rejected' => ["PO {$poNumber} ditolak", $po['detail'] ?? null],
                default => ['Sisa ' . $this->formatVolume($closedItem['volume'] ?? 0) . " m³ PO {$poNumber} ditutup", $closedItem['detail'] ?? null],
            };

            return [
                'type' => $event->type,
                'title' => $title,
                'detail' => $detail,
                'actor' => $event->actor_id === null ? null : ($users[$event->actor_id] ?? null),
                'occurred_at' => CarbonImmutable::parse($event->occurred_at, config('app.timezone'))->toIso8601String(),
                'link' => str_starts_with($event->type, 'goods_receipt')
                    ? ['type' => 'goods_receipt', 'id' => (int) $event->source_id]
                    : ['type' => 'po_supplier', 'id' => (int) $event->po_id],
            ];
        })->all();
    }

    private function events(): QueryBuilder
    {
        $recorded = DB::table('goods_receipts AS g')
            ->whereNotNull('g.created_at')
            ->selectRaw("CAST('goods_receipt_recorded' AS varchar) AS type, g.created_at AS occurred_at, g.created_by AS actor_id, g.id AS source_id, CAST(NULL AS bigint) AS po_id")
            ->orderByDesc('g.created_at')
            ->limit(self::LIMIT);

        $cancelled = DB::table('goods_receipts AS g')
            ->whereNotNull('g.cancelled_at')
            ->selectRaw("CAST('goods_receipt_cancelled' AS varchar) AS type, g.cancelled_at AS occurred_at, g.cancelled_by AS actor_id, g.id AS source_id, CAST(NULL AS bigint) AS po_id")
            ->orderByDesc('g.cancelled_at')
            ->limit(self::LIMIT);

        $decided = DB::table('document_approval_steps AS s')
            ->join('document_approvals AS d', 'd.id_approval', '=', 's.id_approval')
            ->join('po_suppliers AS p', 'p.id', '=', 'd.approvable_id')
            ->where('d.approvable_type', (new PoSupplier())->getMorphClass())
            ->whereNotNull('s.acted_at')
            ->where(fn ($decision) => $decision
                ->where('s.status', DocumentApprovalStepStatus::Rejected->value)
                ->orWhere(fn ($final) => $final
                    ->where('s.status', DocumentApprovalStepStatus::Approved->value)
                    ->where('d.status', DocumentApprovalStatus::Approved->value)
                    ->whereRaw('s.step_order = (SELECT MAX(x.step_order) FROM document_approval_steps x WHERE x.id_approval = d.id_approval)')))
            ->selectRaw(
                "CAST(CASE WHEN s.status = ? THEN 'po_approved' ELSE 'po_rejected' END AS varchar) AS type, s.acted_at AS occurred_at, s.actor_id AS actor_id, s.id AS source_id, p.id AS po_id",
                [DocumentApprovalStepStatus::Approved->value]
            )
            ->orderByDesc('s.acted_at')
            ->limit(self::LIMIT);

        $closed = DB::table('po_supplier_items AS i')
            ->join('po_suppliers AS p', 'p.id', '=', 'i.po_supplier_id')
            ->whereNotNull('i.closed_at')
            ->selectRaw("CAST('po_item_closed' AS varchar) AS type, i.closed_at AS occurred_at, i.closed_by AS actor_id, i.id AS source_id, p.id AS po_id")
            ->orderByDesc('i.closed_at')
            ->limit(self::LIMIT);

        return $recorded
            ->unionAll($cancelled)
            ->unionAll($decided)
            ->unionAll($closed)
            ->orderByDesc('occurred_at')
            ->limit(self::LIMIT);
    }

    private function receiptSummaries(array $receiptIds): array
    {
        if ($receiptIds === []) {
            return [];
        }

        $suppliers = DB::table('goods_receipts AS g')
            ->join('po_suppliers AS p', 'p.id', '=', 'g.po_supplier_id')
            ->join('suppliers AS s', 's.id', '=', 'p.supplier_id')
            ->whereIn('g.id', $receiptIds)
            ->pluck('s.name', 'g.id');

        $items = DB::table('goods_receipt_items')
            ->whereIn('goods_receipt_id', $receiptIds)
            ->groupBy('goods_receipt_id', 'product_id')
            ->selectRaw('goods_receipt_id, product_id, SUM(received_volume) AS volume')
            ->orderBy('product_id')
            ->get();

        $products = $this->productLabels($items->pluck('product_id')->unique()->all());

        return $items->groupBy('goods_receipt_id')->map(fn (Collection $group, $receiptId) => [
            'volume' => (float) $group->sum('volume'),
            'detail' => $this->joinParts([
                $suppliers[$receiptId] ?? null,
                $group->map(fn ($item) => $products[$item->product_id] ?? null)->filter()->implode(', '),
            ]),
        ])->all();
    }

    private function poSummaries(array $poIds): array
    {
        if ($poIds === []) {
            return [];
        }

        return DB::table('po_suppliers AS p')
            ->join('suppliers AS s', 's.id', '=', 'p.supplier_id')
            ->leftJoin('terminals AS t', 't.id_terminal', '=', 'p.terminal_id')
            ->whereIn('p.id', $poIds)
            ->select('p.id', 'p.number', 's.name AS supplier', 't.nama_terminal AS terminal')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->id => [
                'number' => $row->number,
                'detail' => $this->joinParts([$row->supplier, $row->terminal]),
            ]])
            ->all();
    }

    private function closedItemSummaries(array $itemIds): array
    {
        if ($itemIds === []) {
            return [];
        }

        $items = DB::table('po_supplier_items')
            ->whereIn('id', $itemIds)
            ->select('id', 'product_id', 'closed_volume')
            ->get();

        $products = $this->productLabels($items->pluck('product_id')->unique()->all());

        return $items->mapWithKeys(fn ($item) => [$item->id => [
            'volume' => (float) $item->closed_volume,
            'detail' => $products[$item->product_id] ?? null,
        ]])->all();
    }

    private function productLabels(array $productIds): array
    {
        return Produk::with('ukuran')
            ->whereIn('id_produk', $productIds)
            ->get()
            ->mapWithKeys(fn (Produk $product) => [
                $product->id_produk => trim($product->nama_produk . ' ' . ($product->ukuran?->nama_ukuran ?? '')),
            ])
            ->all();
    }

    private function joinParts(array $parts): ?string
    {
        $parts = array_filter($parts, fn ($part) => $part !== null && $part !== '');

        return $parts === [] ? null : implode(' · ', $parts);
    }

    private function formatVolume(float $volume): string
    {
        return rtrim(rtrim(number_format($volume, 2, ',', '.'), '0'), ',');
    }
}
