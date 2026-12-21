<?php

namespace App\Queries;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\CustomerAdminArnya;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CustomerReceivableQuery
{
    private const BUCKET_KEYS = ['current', 'd1_30', 'd31_60', 'd61_90', 'd90_plus'];

    private const LEGACY_COLUMNS = [
        'current' => 'outstanding_current',
        'd1_30' => 'overdue_1_30',
        'd31_60' => 'overdue_31_60',
        'd61_90' => 'overdue_61_90',
        'd90_plus' => 'overdue_90_plus',
    ];

    private const OUTSTANDING_SQL = 'total - settled_amount';

    public function forCustomers(array $customerIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $customerIds)));

        if ($ids === []) {
            return [];
        }

        $invoiceRows = $this->bucketedInvoices($this->openInvoices()->whereIn('customer_id', $ids))
            ->groupBy('customer_id')
            ->addSelect('customer_id')
            ->get()
            ->keyBy('customer_id');

        $result = [];

        foreach ($ids as $id) {
            $result[$id] = [
                'invoice_buckets' => $this->invoiceBuckets($invoiceRows->get($id)),
            ];
        }

        return $result;
    }

    public function forCustomer(int $customerId): array
    {
        return $this->forCustomers([$customerId])[$customerId];
    }

    public function combine(?CustomerAdminArnya $arnya, array $invoiceBuckets): array
    {
        $legacy = [];
        $total = [];

        foreach (self::BUCKET_KEYS as $key) {
            $legacy[$key] = (float) ($arnya?->{self::LEGACY_COLUMNS[$key]} ?? 0);
            $total[$key] = round($legacy[$key] + $invoiceBuckets[$key], 2);
        }

        $legacy['total'] = round(array_sum($legacy), 2);
        $total['total'] = round(array_sum($total), 2);
        $legacy['updated_at'] = $arnya?->updated_at?->toISOString();

        return ['legacy' => $legacy, 'invoice_buckets' => $invoiceBuckets, 'total' => $total];
    }

    public function summary(): array
    {
        $row = $this->bucketedInvoices(
            $this->openInvoices()->whereIn('customer_id', Customer::query()->select('id_customer'))
        )->first();

        $ninetyPlusCustomerIds = $this->openInvoices()
            ->whereIn('customer_id', Customer::query()->select('id_customer'))
            ->where('due_date', '<', $this->boundary(90))
            ->distinct()
            ->pluck('customer_id')
            ->all();

        return [
            'buckets' => $this->invoiceBuckets($row),
            'ninety_plus_customer_ids' => array_map('intval', $ninetyPlusCustomerIds),
        ];
    }

    private function openInvoices(): Builder
    {
        return DB::table('invoices')
            ->where('status', InvoiceStatus::Issued->value)
            ->whereRaw('total > settled_amount');
    }

    private function bucketedInvoices(Builder $query): Builder
    {
        $today = $this->boundary(0);
        $outstanding = self::OUTSTANDING_SQL;

        return $query->selectRaw(
            "COALESCE(SUM({$outstanding}) FILTER (WHERE due_date >= ?), 0) AS current_amount,
            COALESCE(SUM({$outstanding}) FILTER (WHERE due_date < ? AND due_date >= ?), 0) AS d1_30,
            COALESCE(SUM({$outstanding}) FILTER (WHERE due_date < ? AND due_date >= ?), 0) AS d31_60,
            COALESCE(SUM({$outstanding}) FILTER (WHERE due_date < ? AND due_date >= ?), 0) AS d61_90,
            COALESCE(SUM({$outstanding}) FILTER (WHERE due_date < ?), 0) AS d90_plus,
            COUNT(*) AS open_invoice_count",
            [
                $today,
                $today, $this->boundary(30),
                $this->boundary(30), $this->boundary(60),
                $this->boundary(60), $this->boundary(90),
                $this->boundary(90),
            ]
        );
    }

    private function invoiceBuckets(?object $row): array
    {
        $buckets = [
            'current' => round((float) ($row->current_amount ?? 0), 2),
            'd1_30' => round((float) ($row->d1_30 ?? 0), 2),
            'd31_60' => round((float) ($row->d31_60 ?? 0), 2),
            'd61_90' => round((float) ($row->d61_90 ?? 0), 2),
            'd90_plus' => round((float) ($row->d90_plus ?? 0), 2),
        ];

        return [
            ...$buckets,
            'total' => round(array_sum($buckets), 2),
            'open_invoice_count' => (int) ($row->open_invoice_count ?? 0),
        ];
    }

    private function boundary(int $daysAgo): string
    {
        return today()->subDays($daysAgo)->toDateString();
    }
}
