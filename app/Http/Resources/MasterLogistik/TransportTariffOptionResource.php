<?php

namespace App\Http\Resources\MasterLogistik;

use App\Models\TransportArea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransportTariffOptionResource extends JsonResource
{
    public static function areaLabel(TransportArea $area): string
    {
        $parts = [
            $area->province?->name ?: $area->provinsi?->nama_provinsi,
            $area->regency?->name ?: $area->kabupaten?->nama_kabupaten,
            $area->name,
        ];

        return implode(' - ', array_filter($parts, fn ($part) => filled($part)));
    }

    public function toArray(Request $request): array
    {
        $price = $this->sellingPrice();

        return [
            'id' => $this->id,
            'transport_type' => $this->transport_type->value,
            'transporter' => ['id' => $this->transporter->id, 'name' => $this->transporter->company_name],
            'transport_area' => ['id' => $this->transportArea->id, 'label' => self::areaLabel($this->transportArea)],
            'volume' => ['id' => $this->volume->id, 'volume' => $this->volume->volume],
            'available' => $price !== null,
            'price' => $price,
        ];
    }
}
