<?php

namespace App\Actions\Customer;

use App\Enums\CustomerAddressType;
use App\Models\Customer;
use App\Models\CustomerAdminArnya;
use App\Models\CustomerLogistik;
use App\Models\CustomerPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateCustomerAction
{
    public function __construct(private readonly UpsertCustomerAddressAction $upsertAddress)
    {
    }

    public function execute(array $validated, User $actor): Customer
    {
        $data = $validated['corporate_detail'];

        $data['id_user']      = $actor->id;
        $data['created_at']   = now();
        $data['created_by']   = $actor->name;
        $data['company_name'] = $this->normalizeName($data['company_name'] ?? null);

        return DB::transaction(function () use ($data, $validated) {
            $customer = Customer::create($data);

            $this->seedRelatedRecords($customer);
            $this->upsertAddress->execute($customer->id_customer, CustomerAddressType::HeadOffice, $validated['head_office_address']);

            return $customer;
        });
    }

    private function seedRelatedRecords(Customer $customer): void
    {
        $id = $customer->id_customer;

        CustomerLogistik::firstOrCreate(['id_customer' => $id]);

        CustomerPayment::firstOrCreate(['id_customer' => $id], [
            'payment_schedule' => null,
            'payment_method'   => null,
            'invoice'          => false,
            'extra_notes'      => '',
        ]);

        CustomerAdminArnya::firstOrCreate(['id_customer' => $id], [
            'not_yet'     => 0,
            'ov_up_07'    => 0,
            'ov_under_30' => 0,
            'ov_under_60' => 0,
            'ov_under_90' => 0,
            'ov_up_90'    => 0,
        ]);
    }

    private function normalizeName(?string $name): ?string
    {
        if (empty($name)) {
            return $name;
        }

        return mb_strtoupper(trim($name), 'UTF-8');
    }
}
