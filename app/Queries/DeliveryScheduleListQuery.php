<?php

namespace App\Queries;

use App\Enums\PoCustomerClosureStatus;
use App\Models\DeliveryOrder;
use App\Models\PoCustomerItem;
use App\Models\ProofOfDelivery;
use App\Models\Transporter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryScheduleListQuery
{
    public const TABS = ['ready', 'in_transit', 'done', 'all'];

    private const DEFAULT_TAB = 'ready';

    private const DEFAULT_PER_PAGE = 25;

    public function paginate(array $filters): LengthAwarePaginator
    {
        $tab = $filters['tab'] ?? self::DEFAULT_TAB;
        $query = $this->forTab($this->filtered($filters), $tab)->with($this->relations());

        $this->applyOrder($query, $tab);

        return $query->paginate(
            (int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE),
            ['delivery_orders.*'],
            'page',
            (int) ($filters['page'] ?? 1)
        );
    }

    public function counts(array $filters): array
    {
        $filtered = $this->filtered($filters);

        return array_combine(
            self::TABS,
            array_map(fn (string $tab) => $this->forTab(clone $filtered, $tab)->count(), self::TABS)
        );
    }

    public function transporterOptions(): array
    {
        return Transporter::query()
            ->whereIn('id', DeliveryOrder::query()
                ->onDeliverySchedule()
                ->join('po_transporter_lines', 'po_transporter_lines.id', '=', 'delivery_orders.po_transporter_line_id')
                ->join('po_transporters', 'po_transporters.id', '=', 'po_transporter_lines.po_transporter_id')
                ->select('po_transporters.transporter_id'))
            ->orderBy('company_name')
            ->orderBy('id')
            ->get(['id', 'company_name'])
            ->map(fn (Transporter $transporter) => [
                'id'           => $transporter->id,
                'company_name' => $transporter->company_name,
            ])
            ->all();
    }

    private function filtered(array $filters): Builder
    {
        return DeliveryOrder::query()
            ->onDeliverySchedule()
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->applySearch($query, $search))
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $from) => $query->whereDate('delivery_orders.estimated_loading_at', '>=', $from)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $to) => $query->whereDate('delivery_orders.estimated_loading_at', '<=', $to)
            )
            ->when($filters['transporter_id'] ?? null, fn (Builder $query, mixed $transporterId) => $query->whereHas(
                'poTransporterLine.poTransporter',
                fn (Builder $po) => $po->where('transporter_id', (int) $transporterId)
            ));
    }

    private function applySearch(Builder $query, string $search): void
    {
        $query->where(fn (Builder $matches) => $matches
            ->where('delivery_orders.number', 'ilike', "%{$search}%")
            ->orWhereHas(
                'poTransporterLine.poTransporter',
                fn (Builder $po) => $po->where('number', 'ilike', "%{$search}%")
            )
            ->orWhereHas('deliveryPlanItem.deliveryPlan', fn (Builder $plans) => $plans->matchingSearch($search)));
    }

    private function forTab(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'ready' => $query->whereAwaitingDispatch(),
            'in_transit' => $query->whereAwaitingProof(),
            'done' => $query->whereDeliveryCompleted(),
            'all' => $query,
        };
    }

    private function applyOrder(Builder $query, string $tab): void
    {
        match ($tab) {
            'ready' => $query
                ->orderByRaw('delivery_orders.estimated_loading_at ASC NULLS LAST')
                ->orderBy('delivery_orders.id'),
            'in_transit' => $query
                ->orderBy('delivery_orders.dispatched_at')
                ->orderBy('delivery_orders.id'),
            'done' => $query
                ->orderByDesc(ProofOfDelivery::query()
                    ->select('verified_at')
                    ->whereColumn('proof_of_deliveries.delivery_order_id', 'delivery_orders.id'))
                ->orderBy('delivery_orders.id'),
            'all' => $query
                ->orderByRaw('delivery_orders.estimated_loading_at DESC NULLS LAST')
                ->orderByDesc('delivery_orders.id'),
        };
    }

    private function relations(): array
    {
        return [
            ...DeliveryOrder::PRESENTATION_RELATIONS,
            'poTransporterLine.poTransporter.transporter',
            'proofOfDelivery.documents',
            'crews' => fn (HasMany $crews) => $crews->orderBy('id'),
            'crews.personnel',
            ...array_map(
                fn (string $relation) => "deliveryPlanItem.poCustomerItem.{$relation}",
                PoCustomerItem::PRODUCT_RELATIONS
            ),
            'deliveryPlanItem.deliveryPlan.customerLcr.address',
            'deliveryPlanItem.deliveryPlan.poCustomer' => fn (BelongsTo $poCustomer) => $poCustomer->withExists([
                'closures as has_approved_closure' => fn (Builder $closures) => $closures
                    ->where('status', PoCustomerClosureStatus::Approved),
            ]),
            'deliveryPlanItem.deliveryPlan.poCustomer.salesConfirmation',
            'deliveryPlanItem.deliveryPlan.poCustomer.customer:id_customer,company_name',
            'deliveryPlanItem.deliveryPlan.poCustomer.items' => fn (HasMany $items) => $items
                ->withSum('deliveryPlanItems as planned_volume_sum', 'volume'),
        ];
    }
}
