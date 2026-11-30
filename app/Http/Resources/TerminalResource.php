<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TerminalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_terminal'       => $this->id_terminal,
            'nama_terminal'     => $this->nama_terminal,
            'id_cabang'         => $this->id_cabang,
            'kategori_terminal' => $this->kategori_terminal,
            'inisial'           => $this->inisial,
            'lokasi'            => $this->lokasi,
            'telp_terminal'     => $this->telp_terminal,
            'alamat'            => $this->alamat,
            'fax'               => $this->fax,
            'pic'               => $this->pic,
            'cabang'            => $this->whenLoaded('cabang'),
            'can_update'        => $request->user()?->can('update', $this->resource) ?? false,
            'can_delete'        => $request->user()?->can('delete', $this->resource) ?? false,
        ];
    }
}
