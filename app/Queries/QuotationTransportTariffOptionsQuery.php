<?php

namespace App\Queries;

use App\Http\Resources\MasterLogistik\TransportTariffOptionResource;
use App\Models\TransportTariff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class QuotationTransportTariffOptionsQuery
{
    public function get(): Collection
    {
        return TransportTariff::query()
            ->with([
                'transporter:id,company_name',
                'volume:id,volume',
                'transportArea.province',
                'transportArea.regency',
                'transportArea.provinsi',
                'transportArea.kabupaten',
            ])
            ->where('is_active', true)
            ->whereHas('transporter', fn (Builder $transporters) => $transporters->where('is_active', true))
            ->get()
            ->sortBy([
                fn (TransportTariff $a, TransportTariff $b) => $a->transport_type->value <=> $b->transport_type->value,
                fn (TransportTariff $a, TransportTariff $b) => $this->areaLabel($a) <=> $this->areaLabel($b),
                fn (TransportTariff $a, TransportTariff $b) => $a->transporter->company_name <=> $b->transporter->company_name,
                fn (TransportTariff $a, TransportTariff $b) => (float) $a->volume?->volume <=> (float) $b->volume?->volume,
            ])
            ->values();
    }

    private function areaLabel(TransportTariff $tariff): string
    {
        return $tariff->transportArea ? TransportTariffOptionResource::areaLabel($tariff->transportArea) : '';
    }
}
