<?php

namespace App\Actions\Quotation;

use App\Actions\Quotation\Traits\ManagesQuotationLineItems;
use App\Enums\DocumentType;
use App\Enums\QuotationBrand;
use App\Enums\QuotationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Cabang;
use App\Models\PricePeriod;
use App\Models\Quotation;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;

class CreateQuotationAction
{
    use ManagesQuotationLineItems;

    public function __construct(
        private readonly ResolveQuotationTransportPricingAction $resolveTransportPricing,
        private readonly DocumentNumberGenerator $numberGenerator
    ) {
    }

    public function execute(array $data, QuotationBrand $brand, User $user): Quotation
    {
        $pricing = $this->resolveTransportPricing->execute(
            $data['items'],
            $data['transport_mode'] ?? null,
            $data['transports'] ?? []
        );
        $this->resolveTransportPricing->assertMetodeMatchesBasis($pricing['basis'], $data['metode'] ?? null);

        return DB::transaction(function () use ($data, $brand, $user, $pricing) {
            $data['user_id'] = $user->id ?? ($data['user_id'] ?? null);
            $data['brand'] = $brand;

            $cabang = Cabang::lockForUpdate()->findOrFail($data['branch_id']);
            $branchCode = trim((string) $cabang->inisial_cabang);

            if ($branchCode === '') {
                throw new BusinessRuleException('Cabang belum punya inisial.', 422);
            }

            $period = PricePeriod::findOrFail($data['price_period_id']);
            $data['masa_berlaku'] = $period->start_date->format('Y-m-d');
            $data['sampai_dengan'] = $period->end_date->format('Y-m-d');
            $data['items'] = $this->applyTransportPricing($this->resolveItemPrices($data['items']), $pricing);
            $data['transport_basis'] = $pricing['basis'];

            $data['nomor_penawaran'] = $this->numberGenerator->next(
                DocumentType::Quotation,
                $branchCode,
                now(),
                ['BRAND' => $brand->documentNumberCode()]
            );
            $data['status'] = QuotationStatus::Draft;
            $data['type_pengiriman'] = $data['type_pengiriman'] ?? null;
            $data['created_at'] = now();
            $data['created_by'] = optional($user)->name;

            $quotation = Quotation::create($data);

            $this->replaceTransports($quotation, $pricing['transports']);
            $this->replaceItems($quotation, $data['items']);

            return $quotation->refresh();
        });
    }
}
