<?php

namespace App\Actions\Invoice;

use App\Enums\CustomerAddressType;
use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\PoCustomerPaymentType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerDocument;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\InvoiceGroup;
use App\Models\PoCustomer;
use App\Models\User;
use App\Queries\BillingQueueQuery;
use App\Services\DocumentNumberGenerator;
use App\Support\InvoiceAmountCalculator;
use App\Support\InvoiceGroupSuffix;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IssueInvoicesAction
{
    private const MODE_GROUP = 'group';

    private const MIN_GROUP_SIZE = 2;

    private const ISSUED_DELIVERY_ORDER_INDEX = 'invoices_delivery_order_issued_unique';

    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly BillingQueueQuery $billingQueue
    ) {
    }

    public function preview(array $data): array
    {
        $lines = $this->buildLines($data);
        $isGroup = $data['mode'] === self::MODE_GROUP;

        return [
            'mode'           => $data['mode'],
            'invoice_date'   => $data['invoice_date'],
            'number_pattern' => $this->numberGenerator->preview(
                DocumentType::Invoice,
                $lines->first()['row']->branch_code,
                CarbonImmutable::parse($data['invoice_date'])
            ),
            'invoices'       => $lines->map(fn (array $line, int $index) => [
                'delivery_order' => ['id' => $line['row']->id, 'number' => $line['row']->number],
                'suffix'         => $isGroup ? InvoiceGroupSuffix::forIndex($index) : null,
                'volume'         => (float) $line['volume'],
                'unit_price'     => (float) $line['amounts']['unit_price'],
                'dpp'            => (float) $line['amounts']['dpp'],
                'ppn_rate'       => (float) $line['ppn_rate'],
                'ppn'            => (float) $line['amounts']['ppn'],
                'total'          => (float) $line['amounts']['total'],
                'due_date'       => $line['due_date']->format('Y-m-d'),
                'payment_type'   => $line['payment_type']->value,
            ])->all(),
            'totals'         => $this->totals($lines),
        ];
    }

    public function execute(array $data, User $user): array
    {
        try {
            return DB::transaction(fn () => $this->issue($data, $user));
        } catch (UniqueConstraintViolationException $e) {
            if (! str_contains($e->getMessage(), self::ISSUED_DELIVERY_ORDER_INDEX)) {
                throw $e;
            }

            throw new BusinessRuleException('Salah satu DO sudah ditagih oleh permintaan lain.', 409, $e);
        }
    }

    private function issue(array $data, User $user): array
    {
        $this->lockDeliveryOrdersAndPoCustomers($data['delivery_order_ids']);

        $lines = $this->buildLines($data);
        $invoiceDate = CarbonImmutable::parse($data['invoice_date']);
        $group = $data['mode'] === self::MODE_GROUP ? $this->createGroup($lines, $invoiceDate, $user) : null;
        $billTo = [];
        $invoiceIds = [];

        foreach ($lines->values() as $index => $line) {
            $row = $line['row'];
            $billTo[$row->customer_id] ??= $this->resolveBillTo($row->customer_id);

            $invoice = Invoice::create([
                'number'            => $group
                    ? $group->number . '-' . InvoiceGroupSuffix::forIndex($index)
                    : $this->numberGenerator->next(DocumentType::Invoice, $row->branch_code, $invoiceDate),
                'invoice_group_id'  => $group?->id,
                'group_suffix'      => $group ? InvoiceGroupSuffix::forIndex($index) : null,
                'delivery_order_id' => $row->id,
                'customer_id'       => $row->customer_id,
                'po_customer_id'    => $row->po_customer_id,
                'branch_code'       => $row->branch_code,
                'invoice_date'      => $invoiceDate,
                'due_date'          => $line['due_date'],
                'payment_type'      => $line['payment_type'],
                'payment_term_days' => $row->payment_term_days,
                'volume'            => $line['volume'],
                'material_price'    => $row->material_price,
                'transport_price'   => $row->transport_price,
                'unit_price'        => $line['amounts']['unit_price'],
                'dpp'               => $line['amounts']['dpp'],
                'ppn'               => $line['amounts']['ppn'],
                'total'             => $line['amounts']['total'],
                'ppn_rate'          => $line['ppn_rate'],
                'bill_to'           => $billTo[$row->customer_id],
                'status'            => InvoiceStatus::Issued,
                'created_by'        => $user->id,
                'updated_by'        => $user->id,
            ]);

            $invoiceIds[] = $invoice->id;
        }

        return ['group' => $group, 'invoice_ids' => $invoiceIds];
    }

    private function lockDeliveryOrdersAndPoCustomers(array $deliveryOrderIds): void
    {
        DeliveryOrder::query()->whereIn('id', $deliveryOrderIds)->orderBy('id')->lockForUpdate()->get(['id']);

        $poCustomerIds = $this->billingQueue->billableRows($deliveryOrderIds)->pluck('po_customer_id')->unique()->sort()->values();

        PoCustomer::query()->whereIn('id', $poCustomerIds)->orderBy('id')->lockForUpdate()->get(['id']);
    }

    private function buildLines(array $data): Collection
    {
        $deliveryOrderIds = $data['delivery_order_ids'];
        $rows = $this->billingQueue->billableRows($deliveryOrderIds)
            ->sort(fn (object $a, object $b) => [$a->number, $a->id] <=> [$b->number, $b->id])
            ->values();

        $this->assertAllBillable($deliveryOrderIds, $rows);
        $this->assertBranchesResolved($rows);

        if ($data['mode'] === self::MODE_GROUP) {
            $this->assertGroupable($rows);
        }

        $invoiceDate = CarbonImmutable::parse($data['invoice_date'])->startOfDay();
        $this->assertInvoiceDateAllowed($invoiceDate, $rows);

        return $rows->map(fn (object $row) => $this->buildLine($row, $invoiceDate));
    }

    private function buildLine(object $row, CarbonImmutable $invoiceDate): array
    {
        $paymentType = PoCustomerPaymentType::from($row->payment_type);
        $ppnRate = (string) $row->ppn_rate;
        $volume = (string) $row->received_volume;

        return [
            'row'          => $row,
            'volume'       => $volume,
            'ppn_rate'     => $ppnRate,
            'payment_type' => $paymentType,
            'amounts'      => InvoiceAmountCalculator::amounts($volume, (string) $row->material_price, (string) $row->transport_price, $ppnRate),
            'due_date'     => InvoiceAmountCalculator::dueDate($invoiceDate, $paymentType, $row->payment_term_days),
        ];
    }

    private function assertAllBillable(array $requestedIds, Collection $billableRows): void
    {
        $unbillableIds = array_values(array_diff($requestedIds, $billableRows->pluck('id')->all()));

        if ($unbillableIds === []) {
            return;
        }

        $messages = DeliveryOrder::query()
            ->with(['proofOfDelivery', 'activeInvoice'])
            ->whereIn('id', $unbillableIds)
            ->orderBy('number')
            ->get()
            ->map(fn (DeliveryOrder $order) => $this->unbillableReason($order));

        throw new BusinessRuleException($messages->implode(' '), 409);
    }

    private function unbillableReason(DeliveryOrder $order): string
    {
        if ($order->activeInvoice !== null) {
            return "DO {$order->number} sudah ditagih.";
        }

        if ($order->proofOfDelivery?->verified_at === null) {
            return "DO {$order->number} belum Delivered.";
        }

        return "DO {$order->number} berstatus Rejected dan tidak bisa ditagih.";
    }

    private function assertBranchesResolved(Collection $rows): void
    {
        $unresolved = $rows->filter(fn (object $row) => trim((string) $row->branch_code) === '');

        if ($unresolved->isNotEmpty()) {
            throw new BusinessRuleException('Cabang penawaran DO ' . $unresolved->first()->number . ' belum punya inisial.', 422);
        }
    }

    private function assertGroupable(Collection $rows): void
    {
        if ($rows->count() < self::MIN_GROUP_SIZE) {
            throw new BusinessRuleException('Kelompok invoice minimal berisi dua DO.', 409);
        }

        if ($rows->pluck('po_customer_id')->unique()->count() > 1) {
            throw new BusinessRuleException('Kelompok invoice hanya boleh berisi DO dari satu PO Customer.', 409);
        }
    }

    private function assertInvoiceDateAllowed(CarbonImmutable $invoiceDate, Collection $rows): void
    {
        if ($invoiceDate->gt(today())) {
            throw new BusinessRuleException('Tanggal invoice tidak boleh di masa depan.', 409);
        }

        $latestReceived = $rows
            ->map(fn (object $row) => CarbonImmutable::parse($row->received_at)->startOfDay())
            ->max();

        if ($invoiceDate->lt($latestReceived)) {
            throw new BusinessRuleException(
                'Tanggal invoice tidak boleh sebelum tanggal diterima DO terakhir (' . $latestReceived->format('Y-m-d') . ').',
                409
            );
        }
    }

    private function createGroup(Collection $lines, CarbonImmutable $invoiceDate, User $user): InvoiceGroup
    {
        $row = $lines->first()['row'];

        return InvoiceGroup::create([
            'number'         => $this->numberGenerator->next(DocumentType::Invoice, $row->branch_code, $invoiceDate),
            'customer_id'    => $row->customer_id,
            'po_customer_id' => $row->po_customer_id,
            'branch_code'    => $row->branch_code,
            'invoice_date'   => $invoiceDate,
            'created_by'     => $user->id,
            'updated_by'     => $user->id,
        ]);
    }

    private function totals(Collection $lines): array
    {
        return [
            'count' => $lines->count(),
            'dpp'   => (float) $this->sumAmounts($lines, 'dpp'),
            'ppn'   => (float) $this->sumAmounts($lines, 'ppn'),
            'total' => (float) $this->sumAmounts($lines, 'total'),
        ];
    }

    private function sumAmounts(Collection $lines, string $key): string
    {
        return $lines->reduce(fn (string $sum, array $line) => bcadd($sum, $line['amounts'][$key], 2), '0.00');
    }

    private function resolveBillTo(int $customerId): array
    {
        $customer = Customer::query()->findOrFail($customerId, ['id_customer', 'company_name']);
        $addresses = CustomerAddress::query()
            ->where('id_customer', $customerId)
            ->whereIn('address_type', [CustomerAddressType::Billing->value, CustomerAddressType::HeadOffice->value])
            ->get()
            ->keyBy(fn (CustomerAddress $address) => $address->address_type->value);

        $address = $addresses->get(CustomerAddressType::Billing->value) ?? $addresses->get(CustomerAddressType::HeadOffice->value);

        return [
            'name'    => $customer->company_name,
            'npwp'    => $this->npwpNumber($customerId),
            'address' => $address?->address_line,
        ];
    }

    private function npwpNumber(int $customerId): ?string
    {
        $number = CustomerDocument::query()
            ->where('id_customer', $customerId)
            ->whereHas('documentType', fn ($type) => $type->where('code', 'npwp'))
            ->whereNotNull('document_number')
            ->orderByDesc('id_document')
            ->value('document_number');

        return $number === null || trim($number) === '' ? null : $number;
    }
}
