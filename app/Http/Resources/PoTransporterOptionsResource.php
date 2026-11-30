<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsPoCustomerProduct;
use App\Models\TransportArea;
use App\Models\Transporter;
use App\Models\TransportTariff;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoTransporterOptionsResource extends JsonResource
{
    use PresentsPoCustomerProduct;

    public function toArray(Request $request): array
    {
        $options = $this->resource;
        $area    = $options['transport_area'];

        return [
            'basis'            => $options['basis']->value,
            'transport_source' => $options['transport_source']?->value,
            'transport_area'   => $area ? ['id' => $area->id, 'name' => $area->name, 'label' => $this->areaLabel($area)] : null,
            'default_ppn_rate' => (float) $options['default_ppn_rate'],
            'transporters'     => $options['transporters']->map(fn (Transporter $transporter) => [
                'id'                   => $transporter->id,
                'company_name'         => $transporter->company_name,
                'transport_capability' => $transporter->transport_capability?->value,
            ])->all(),
            'tariffs'          => $options['tariffs']->map(fn (TransportTariff $tariff) => $this->tariffBlock($tariff))->all(),
            'items'            => $options['items']->map(fn (array $item) => $this->itemBlock($item))->all(),
            'quotation_legs'   => $options['quotation_legs'],
            'trips'            => $options['trips']->map(fn (array $row) => $this->deliveryOrderBlock($row))->all(),
        ];
    }

    private function areaLabel(TransportArea $area): string
    {
        return collect([
            $area->province?->name ?? $area->provinsi?->nama_provinsi,
            $area->regency?->name ?? $area->kabupaten?->nama_kabupaten,
            $area->name,
        ])->filter()->implode(' - ');
    }

    private function tariffBlock(TransportTariff $tariff): array
    {
        return [
            'id'             => $tariff->id,
            'transporter_id' => $tariff->transporter_id,
            'transport_type' => $tariff->transport_type->value,
            'volume_class'   => $tariff->volume ? ['id' => $tariff->volume->id, 'volume' => $tariff->volume->volume] : null,
            'rate'           => (float) $tariff->rate,
        ];
    }

    private function itemBlock(array $item): array
    {
        return [
            'delivery_plan_item_id' => $item['delivery_plan_item_id'],
            'product'               => $this->productBlock($item['po_customer_item']),
            'transport_price'       => (float) $item['transport_price'],
            'transport_cogs'        => $item['transport_cogs'] !== null ? (float) $item['transport_cogs'] : null,
        ];
    }

    private function deliveryOrderBlock(array $row): array
    {
        $order          = $row['trip'];
        $status        = $order->computedStatus();
        $poTransporter = $order->poTransporterLine?->poTransporter;

        return [
            'id'                    => $order->id,
            'number'                => $order->number,
            'trip_no'               => $order->trip_no,
            'delivery_plan_item_id' => $order->delivery_plan_item_id,
            'planned_volume'        => (float) $order->planned_volume,
            'status'                => $status->value,
            'status_label'          => $status->label(),
            'po_transporter'        => $poTransporter ? [
                'id'     => $poTransporter->id,
                'number' => $poTransporter->number,
                'status' => $poTransporter->status->value,
            ] : null,
            'eligible'              => $row['blocker'] === null,
            'reason'                => $row['blocker'],
        ];
    }
}
