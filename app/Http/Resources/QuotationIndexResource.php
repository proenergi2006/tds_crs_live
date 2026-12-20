<?php

namespace App\Http\Resources;

use App\Support\Approval\QuotationVerifierSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class QuotationIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canSeeInternals = QuotationVerifierSummary::canSeeInternals($request->user());

        $summary = QuotationVerifierSummary::for($this->resource, $request->user());

        if (! $canSeeInternals) {
            unset($summary['verifier_role']);
        }

        return [
            'id'                  => $this->id,
            'nomor_penawaran'     => $this->nomor_penawaran,
            'keterangan'          => $this->keterangan,
            'lokasi_pengiriman'   => $this->lokasi_pengiriman,
            'user_id'             => $this->user_id,
            ...$this->displayStatusPayload(),
            'brand'               => $this->brand?->value,
            ...($canSeeInternals ? ['price_tier' => $this->price_tier?->value] : []),
            ...$summary,
            'sampai_dengan'       => $this->sampai_dengan,
            'created_at'          => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
            'total_volume'        => $this->total_volume,
            'dpp'                 => $this->aggregatedDpp(),
            'customer'            => $this->customer ? [
                'id_customer'  => $this->customer->id_customer,
                'company_name' => $this->customer->company_name,
            ] : null,
            'marketing'          => $this->user ? ['name' => $this->user->name] : null,
            'items'              => $this->items->map(fn ($it) => [
                'product'            => $it->product ? [
                    'nama_produk' => $it->product->nama_produk,
                    'ukuran'      => $it->product->ukuran ? [
                        'nama_ukuran' => $it->product->ukuran->nama_ukuran,
                    ] : null,
                ] : null,
            ])->values()->all(),
        ];
    }
}
