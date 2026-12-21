<?php

namespace App\Queries;

use App\Enums\DeliveryResult;
use App\Models\DeliveryOrder;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class BillingQueueQuery
{
    private const DEFAULT_PER_PAGE = 25;

    private const ESTIMATED_DPP_SQL = 'ROUND(proof_of_deliveries.received_volume * (po_customer_items.unit_price + po_customer_items.transport_price), 2)';

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->select('delivery_orders.*')
            ->selectRaw('proof_of_deliveries.received_at as billing_received_at')
            ->selectRaw('proof_of_deliveries.received_volume as billing_volume')
            ->selectRaw('(po_customer_items.unit_price + po_customer_items.transport_price) as billing_unit_price')
            ->selectRaw(self::ESTIMATED_DPP_SQL . ' as billing_estimated_dpp')
            ->selectRaw('cabangs.inisial_cabang as billing_branch_code')
            ->with($this->relations())
            ->orderBy('customers.company_name')
            ->orderBy('customers.id_customer')
            ->orderBy('po_customers.customer_po_number')
            ->orderBy('po_customers.id')
            ->orderBy('delivery_orders.number')
            ->orderBy('delivery_orders.id')
            ->paginate(
                (int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE),
                ['delivery_orders.id'],
                'page',
                (int) ($filters['page'] ?? 1)
            );
    }

    public function summary(array $filters): array
    {
        $totals = $this->filtered($filters)
            ->toBase()
            ->selectRaw('COUNT(delivery_orders.id) as delivery_order_count')
            ->selectRaw('COUNT(DISTINCT po_customers.customer_id) as customer_count')
            ->selectRaw('COALESCE(SUM(' . self::ESTIMATED_DPP_SQL . '), 0) as estimated_dpp')
            ->selectRaw('MIN(proof_of_deliveries.received_at) as oldest_received_at')
            ->first();

        return [
            'delivery_order_count' => (int) $totals->delivery_order_count,
            'customer_count'      => (int) $totals->customer_count,
            'estimated_dpp'       => (float) $totals->estimated_dpp,
            'oldest_received'     => $this->oldestReceived($filters, $totals->oldest_received_at),
        ];
    }

    private function oldestReceived(array $filters, ?string $oldestReceivedAt): ?array
    {
        if ($oldestReceivedAt === null) {
            return null;
        }

        $oldest = $this->filtered($filters)
            ->where('proof_of_deliveries.received_at', $oldestReceivedAt)
            ->orderBy('delivery_orders.number')
            ->orderBy('delivery_orders.id')
            ->first(['delivery_orders.number']);

        return [
            'delivery_order_number' => $oldest->number,
            'received_at'           => Carbon::parse($oldestReceivedAt)->toIso8601String(),
        ];
    }

    public function billable(): Builder
    {
        return DeliveryOrder::query()
            ->join('proof_of_deliveries', 'proof_of_deliveries.delivery_order_id', '=', 'delivery_orders.id')
            ->join('delivery_plan_items', 'delivery_plan_items.id', '=', 'delivery_orders.delivery_plan_item_id')
            ->join('po_customer_items', 'po_customer_items.id', '=', 'delivery_plan_items.po_customer_item_id')
            ->join('delivery_plans', 'delivery_plans.id', '=', 'delivery_plan_items.delivery_plan_id')
            ->join('po_customers', 'po_customers.id', '=', 'delivery_plans.po_customer_id')
            ->join('customers', 'customers.id_customer', '=', 'po_customers.customer_id')
            ->join('quotations', 'quotations.id', '=', 'po_customers.quotation_id')
            ->leftJoin('cabangs', 'cabangs.id_cabang', '=', 'quotations.branch_id')
            ->whereNotNull('proof_of_deliveries.verified_at')
            ->where('proof_of_deliveries.result', DeliveryResult::Accepted->value)
            ->whereDoesntHave('activeInvoice');
    }

    public function billableRows(array $deliveryOrderIds): Collection
    {
        return $this->billable()
            ->whereIn('delivery_orders.id', $deliveryOrderIds)
            ->toBase()
            ->select([
                'delivery_orders.id',
                'delivery_orders.number',
                'delivery_orders.delivery_note_number',
                'proof_of_deliveries.received_at',
                'proof_of_deliveries.received_volume',
                'po_customer_items.unit_price as material_price',
                'po_customer_items.transport_price',
                'po_customers.id as po_customer_id',
                'po_customers.customer_id',
                'po_customers.payment_type',
                'po_customers.payment_term_days',
                'po_customers.ppn_rate',
                'cabangs.inisial_cabang as branch_code',
            ])
            ->get();
    }

    private function filtered(array $filters): Builder
    {
        return $this->billable()
            ->when($filters['customer_id'] ?? null, fn (Builder $query, mixed $customerId) => $query
                ->where('po_customers.customer_id', (int) $customerId))
            ->when($filters['po_customer_id'] ?? null, fn (Builder $query, mixed $poCustomerId) => $query
                ->where('po_customers.id', (int) $poCustomerId))
            ->when($filters['branch_code'] ?? null, fn (Builder $query, string $branchCode) => $query
                ->where('cabangs.inisial_cabang', $branchCode))
            ->when($filters['received_from'] ?? null, fn (Builder $query, string $from) => $query
                ->whereDate('proof_of_deliveries.received_at', '>=', $from))
            ->when($filters['received_to'] ?? null, fn (Builder $query, string $to) => $query
                ->whereDate('proof_of_deliveries.received_at', '<=', $to))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->applySearch($query, $search));
    }

    private function applySearch(Builder $query, string $search): void
    {
        $pattern = '%' . addcslashes($search, '\\%_') . '%';

        $query->where(fn (Builder $matches) => $matches
            ->where('delivery_orders.number', 'ilike', $pattern)
            ->orWhere('delivery_orders.delivery_note_number', 'ilike', $pattern)
            ->orWhere('po_customers.customer_po_number', 'ilike', $pattern)
            ->orWhere('customers.company_name', 'ilike', $pattern));
    }

    private function relations(): array
    {
        return [
            'deliveryPlanItem.deliveryPlan:id,number,po_customer_id',
            'deliveryPlanItem.deliveryPlan.poCustomer:id,customer_id,customer_po_number,payment_type,payment_term_days',
            'deliveryPlanItem.deliveryPlan.poCustomer.customer' => fn (BelongsTo $customer) => $customer
                ->select('id_customer', 'customer_code', 'company_name'),
            'deliveryPlanItem.poCustomerItem:id,quotation_item_id',
            'deliveryPlanItem.poCustomerItem.quotationItem:id,product_id',
            'deliveryPlanItem.poCustomerItem.quotationItem.product:id_produk,nama_produk',
        ];
    }
}
