<?php

namespace App\Actions\Customer;

use App\Enums\CustomerAddressType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCustomerDataAction
{
    public function __construct(private readonly UpsertCustomerAddressAction $upsertAddress)
    {
    }

    public function execute(Customer $customer, array $data, User $actor): Customer
    {
        DB::transaction(function () use ($customer, $data, $actor) {
            $customer->refresh();

            if ($customer->isEditLocked()) {
                throw new BusinessRuleException($customer->editLockReason(), 409);
            }

            if (is_array($data['corporate'] ?? null)) {
                $this->updateCorporate($customer, $data['corporate'], $actor);
            }

            if (is_array($data['head_office'] ?? null)) {
                $this->upsertAddress->execute($customer->id_customer, CustomerAddressType::HeadOffice, $data['head_office']);
            }

            if (is_array($data['npwp'] ?? null)) {
                $this->upsertAddress->execute($customer->id_customer, CustomerAddressType::RegisteredNpwp, $data['npwp']);
            }

            if (is_array($data['payment'] ?? null)) {
                $this->updatePayment($customer, $data['payment']);
            }
        });

        return $customer->refresh();
    }

    private function updateCorporate(Customer $customer, array $corporate, User $actor): void
    {
        $corporate['updated_at'] = now();
        $corporate['updated_by'] = $actor->name;

        foreach (['company_name', 'parent_company'] as $nameKey) {
            if (array_key_exists($nameKey, $corporate)) {
                $corporate[$nameKey] = $this->normalizeName($corporate[$nameKey]);
            }
        }

        if (array_key_exists('website', $corporate)) {
            $corporate['website'] = $corporate['website'] ?? '';
        }

        $customer->update($corporate);
    }

    private function updatePayment(Customer $customer, array $payment): void
    {
        CustomerPayment::updateOrCreate(
            ['id_customer' => $customer->id_customer],
            [
                'payment_schedule'       => $payment['payment_schedule'] ?? null,
                'payment_schedule_other' => $payment['payment_schedule_other'] ?? null,
                'payment_method'         => $payment['payment_method'] ?? null,
                'payment_method_other'   => $payment['payment_method_other'] ?? null,
                'invoice'                => $payment['invoice'] ?? false,
                'extra_notes'            => $payment['extra_notes'] ?? '',
                'calculate_method'       => 'Quotation',
                'bank_name'              => $payment['bank_name'] ?? null,
                'currency'               => $payment['currency'] ?? null,
                'bank_address'           => $payment['bank_address'] ?? null,
                'account_number'         => $payment['account_number'] ?? null,
                'credit_facility'        => $payment['credit_facility'] ?? false,
                'creditor'               => $payment['creditor'] ?? null,
                'payment_term'           => $payment['payment_term'] ?? null,
                'payment_term_days'      => $payment['payment_term_days'] ?? null,
                'payment_term_basis'     => $payment['payment_term_basis'] ?? null,
            ]
        );
    }

    private function normalizeName(?string $name): ?string
    {
        if (empty($name)) {
            return $name;
        }

        return mb_strtoupper(trim($name), 'UTF-8');
    }
}
