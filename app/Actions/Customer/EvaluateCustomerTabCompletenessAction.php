<?php

namespace App\Actions\Customer;

use App\Enums\CustomerAddressType;
use App\Enums\CustomerPaymentTerm;
use App\Enums\CustomerReviewQuestionCode;
use App\Enums\CustomerTabStatus;
use App\Enums\CustomerVerificationStatus;
use App\Enums\DocumentApprovalStatus;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerLcr;
use App\Models\CustomerReview;
use Illuminate\Support\Collection;

class EvaluateCustomerTabCompletenessAction
{
    public function execute(Customer $customer): array
    {
        return $this->toBooleans($this->evaluate($customer));
    }

    public function statuses(Customer $customer): array
    {
        return $this->toValues($this->evaluate($customer));
    }

    public function summary(Customer $customer): array
    {
        $evaluation = $this->evaluate($customer);

        return [
            'tab_completeness' => $this->toBooleans($evaluation),
            'tab_status' => $this->toValues($evaluation),
            'tab_missing' => collect($evaluation)->map(fn (array $tab) => $tab['missing'])->all(),
        ];
    }

    private function evaluate(Customer $customer): array
    {
        return [
            'data_customer' => $this->dataCustomerTab($customer),
            'review' => $this->reviewTab($customer),
            'credit' => $this->creditTab($customer),
            'lcr' => $this->lcrTab($customer),
        ];
    }

    private function toBooleans(array $evaluation): array
    {
        return collect($evaluation)
            ->map(fn (array $tab) => $tab['status'] === CustomerTabStatus::Complete)
            ->all();
    }

    private function toValues(array $evaluation): array
    {
        return collect($evaluation)
            ->map(fn (array $tab) => $tab['status']->value)
            ->all();
    }

    private function dataCustomerTab(Customer $customer): array
    {
        $corporateFilled = collect([
            $customer->company_name,
            $customer->phone,
            $customer->email,
            $customer->business_type,
            $customer->ownership_type,
            $customer->inco_terms,
        ])->every(fn ($v) => filled($v));

        $headOffice = $customer->addresses->firstWhere('address_type', CustomerAddressType::HeadOffice);
        $npwpAddress = $customer->addresses->firstWhere('address_type', CustomerAddressType::RegisteredNpwp);
        $addressFilled = $this->addressComplete($headOffice) && $this->addressComplete($npwpAddress);

        $pay = $customer->payment;
        $paymentFilled = $pay && collect([
            $pay->payment_schedule,
            $pay->payment_method,
            $pay->payment_term,
            $pay->bank_name,
            $pay->account_number,
            $pay->bank_address,
        ])->every(fn ($v) => filled($v))
            && ($pay->payment_term !== CustomerPaymentTerm::Credit || (filled($pay->payment_term_days) && filled($pay->payment_term_basis)));

        $contactFilled = $customer->contacts->isNotEmpty();

        $documentsFilled = collect(['nib', 'npwp'])->every(function (string $code) use ($customer) {
            $doc = $customer->documents->first(fn ($d) => $d->documentType?->code === $code);
            return $doc && $doc->fileExists() && filled($doc->document_number);
        });

        $missing = collect([
            'corporate' => $corporateFilled,
            'address' => $addressFilled,
            'payment' => (bool) $paymentFilled,
            'contact' => $contactFilled,
            'documents' => $documentsFilled,
        ])->reject(fn (bool $filled) => $filled)->keys()->all();

        return [
            'status' => $missing === [] ? CustomerTabStatus::Complete : CustomerTabStatus::Empty,
            'missing' => $missing,
        ];
    }

    private function addressComplete(?CustomerAddress $address): bool
    {
        if (!$address) {
            return false;
        }

        return collect([
            $address->address_line,
            $address->province_id,
            $address->regency_id,
            $address->district_id,
            $address->village_id,
            $address->postal_code,
        ])->every(fn ($v) => filled($v));
    }

    private function reviewTab(Customer $customer): array
    {
        $review = $customer->relationLoaded('review')
            ? $customer->review
            : CustomerReview::where('id_customer', $customer->id_customer)->first();

        $answeredCodes = collect($review?->review_answers ?? [])
            ->filter(fn (array $item) => isset($item['answer']) && $item['answer'] !== '')
            ->pluck('question_code');

        $complete = $review && collect(CustomerReviewQuestionCode::cases())
            ->every(fn (CustomerReviewQuestionCode $code) => $answeredCodes->contains($code->value));

        return [
            'status' => $complete ? CustomerTabStatus::Complete : CustomerTabStatus::Empty,
            'missing' => $complete ? [] : ['review_answers'],
        ];
    }

    private function creditTab(Customer $customer): array
    {
        $request = $customer->creditRequest;

        $dataFilled = $request
            && $request->requested_limit > 0
            && $request->requested_top !== null
            && $request->requested_qty > 0
            && $request->product_category !== null;

        if (!$dataFilled) {
            return ['status' => CustomerTabStatus::Empty, 'missing' => ['credit_request']];
        }

        $status = match ($customer->latestVerification?->status) {
            CustomerVerificationStatus::Approved => CustomerTabStatus::Complete,
            CustomerVerificationStatus::Rejected => CustomerTabStatus::Rejected,
            default => CustomerTabStatus::InProgress,
        };

        return ['status' => $status, 'missing' => []];
    }

    private function lcrSitesWithApproval(Customer $customer): Collection
    {
        if ($customer->relationLoaded('lcr')
            && $customer->lcr->every(fn (CustomerLcr $site) => $site->relationLoaded('latestDocumentApproval'))) {
            return $customer->lcr;
        }

        return $customer->lcr()->with('latestDocumentApproval')->get();
    }

    private function lcrTab(Customer $customer): array
    {
        $sites = $this->lcrSitesWithApproval($customer);

        if ($sites->isEmpty()) {
            return ['status' => CustomerTabStatus::Empty, 'missing' => ['lcr_sites']];
        }

        $anyRejected = $sites->contains(
            fn (CustomerLcr $site) => $site->latestDocumentApproval?->status === DocumentApprovalStatus::Rejected
        );

        $allApproved = $sites->every(
            fn (CustomerLcr $site) => $site->latestDocumentApproval?->status === DocumentApprovalStatus::Approved
        );

        $status = match (true) {
            $anyRejected => CustomerTabStatus::Rejected,
            $allApproved => CustomerTabStatus::Complete,
            default => CustomerTabStatus::InProgress,
        };

        return [
            'status' => $status,
            'missing' => $allApproved ? [] : ['lcr_approval'],
        ];
    }
}
