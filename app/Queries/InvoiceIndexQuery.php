<?php

namespace App\Queries;

use App\Enums\InvoicePaymentRecordStatus;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class InvoiceIndexQuery
{
    public const PAYMENT_STATUSES = ['unpaid', 'paid', 'overdue'];

    public const STATUSES = ['issued', 'cancelled'];

    public const SORTS = ['number', '-number', 'invoice_date', '-invoice_date', 'due_date', '-due_date', 'outstanding', '-outstanding'];

    private const DEFAULT_PER_PAGE = 25;

    private const OUTSTANDING_SQL = '(invoices.total - invoices.settled_amount)';

    private const DEFAULT_SORT = '-invoice_date';

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->tabFiltered($this->scoped($filters), $filters)
            ->with([
                'invoiceGroup' => fn (BelongsTo $group) => $group->withCount('invoices'),
                'customer:id_customer,customer_code,company_name',
                'poCustomer:id,customer_po_number',
                'deliveryOrder:id,number,delivery_note_number',
            ]);

        $this->applySort($query, $filters['sort'] ?? self::DEFAULT_SORT);

        return $query->paginate(
            (int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE),
            ['invoices.*'],
            'page',
            (int) ($filters['page'] ?? 1)
        );
    }

    public function summary(array $filters): array
    {
        $today = today()->toDateString();
        $issued = InvoiceStatus::Issued->value;
        $overdue = "invoices.status = '{$issued}' AND invoices.settled_amount < invoices.total AND invoices.due_date < ?";
        $notOverdue = "invoices.due_date >= ?";

        $totals = $this->scoped($filters)
            ->toBase()
            ->selectRaw('COUNT(*) as all_count')
            ->selectRaw("COUNT(*) FILTER (WHERE invoices.status = '{$issued}' AND invoices.settled_amount < invoices.total AND {$notOverdue}) as unpaid_count", [$today])
            ->selectRaw("COUNT(*) FILTER (WHERE {$overdue}) as overdue_count", [$today])
            ->selectRaw("COUNT(*) FILTER (WHERE invoices.status = '{$issued}' AND invoices.settled_amount >= invoices.total) as paid_count")
            ->selectRaw("COUNT(*) FILTER (WHERE invoices.status = '" . InvoiceStatus::Cancelled->value . "') as cancelled_count")
            ->selectRaw("COALESCE(SUM(" . self::OUTSTANDING_SQL . ") FILTER (WHERE invoices.status = '{$issued}'), 0) as outstanding_total")
            ->selectRaw("COALESCE(SUM(" . self::OUTSTANDING_SQL . ") FILTER (WHERE {$overdue}), 0) as overdue_total", [$today])
            ->first();

        return [
            'counts' => [
                'unpaid'    => (int) $totals->unpaid_count,
                'overdue'   => (int) $totals->overdue_count,
                'paid'      => (int) $totals->paid_count,
                'cancelled' => (int) $totals->cancelled_count,
                'all'       => (int) $totals->all_count,
            ],
            'outstanding_total'   => (float) $totals->outstanding_total,
            'overdue_total'       => (float) $totals->overdue_total,
            ...$this->paymentSummary($filters),
        ];
    }

    private function paymentSummary(array $filters): array
    {
        $monthStart = today()->startOfMonth()->toDateString();
        $monthEnd = today()->endOfMonth()->toDateString();

        $totals = DB::table('invoice_payments')
            ->join('invoices', 'invoices.id', '=', 'invoice_payments.invoice_id')
            ->where('invoice_payments.status', InvoicePaymentRecordStatus::Active->value)
            ->whereBetween('invoice_payments.paid_at', [$monthStart, $monthEnd])
            ->when($filters['customer_id'] ?? null, fn ($query, mixed $customerId) => $query
                ->where('invoices.customer_id', (int) $customerId))
            ->when($filters['branch_code'] ?? null, fn ($query, string $branchCode) => $query
                ->where('invoices.branch_code', $branchCode))
            ->selectRaw('COALESCE(SUM(invoice_payments.amount), 0) as month_amount, COUNT(*) as month_count')
            ->first();

        return [
            'received_this_month' => [
                'amount' => (float) $totals->month_amount,
                'count'  => (int) $totals->month_count,
            ],
        ];
    }

    private function scoped(array $filters): Builder
    {
        return Invoice::query()
            ->when($filters['customer_id'] ?? null, fn (Builder $query, mixed $customerId) => $query
                ->where('invoices.customer_id', (int) $customerId))
            ->when($filters['po_customer_id'] ?? null, fn (Builder $query, mixed $poCustomerId) => $query
                ->where('invoices.po_customer_id', (int) $poCustomerId))
            ->when($filters['branch_code'] ?? null, fn (Builder $query, string $branchCode) => $query
                ->where('invoices.branch_code', $branchCode))
            ->when($filters['invoice_date_from'] ?? null, fn (Builder $query, string $from) => $query
                ->where('invoices.invoice_date', '>=', $from))
            ->when($filters['invoice_date_to'] ?? null, fn (Builder $query, string $to) => $query
                ->where('invoices.invoice_date', '<=', $to))
            ->when($filters['due_date_from'] ?? null, fn (Builder $query, string $from) => $query
                ->where('invoices.due_date', '>=', $from))
            ->when($filters['due_date_to'] ?? null, fn (Builder $query, string $to) => $query
                ->where('invoices.due_date', '<=', $to))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->applySearch($query, $search));
    }

    private function tabFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query
                ->where('invoices.status', $status))
            ->when($filters['payment_status'] ?? null, fn (Builder $query, string $paymentStatus) => $this
                ->applyPaymentStatus($query, $paymentStatus));
    }

    private function applyPaymentStatus(Builder $query, string $paymentStatus): Builder
    {
        $today = today()->toDateString();
        $query->where('invoices.status', InvoiceStatus::Issued->value);

        return match ($paymentStatus) {
            'unpaid'  => $query->whereColumn('invoices.settled_amount', '<', 'invoices.total')->where('invoices.due_date', '>=', $today),
            'overdue' => $query->whereColumn('invoices.settled_amount', '<', 'invoices.total')->where('invoices.due_date', '<', $today),
            'paid'    => $query->whereColumn('invoices.settled_amount', '>=', 'invoices.total'),
        };
    }

    private function applySearch(Builder $query, string $search): void
    {
        $pattern = '%' . addcslashes($search, '\\%_') . '%';

        $query->where(fn (Builder $matches) => $matches
            ->where('invoices.number', 'ilike', $pattern)
            ->orWhereHas('deliveryOrder', fn (Builder $order) => $order
                ->where('number', 'ilike', $pattern)
                ->orWhere('delivery_note_number', 'ilike', $pattern))
            ->orWhereHas('customer', fn (Builder $customer) => $customer->where('company_name', 'ilike', $pattern)));
    }

    private function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        match ($column) {
            'outstanding' => $query->orderByRaw(self::OUTSTANDING_SQL . ' ' . $direction),
            default       => $query->orderBy("invoices.{$column}", $direction),
        };

        if ($column !== 'number') {
            $query->orderBy('invoices.number');
        }

        $query->orderBy('invoices.id');
    }
}
