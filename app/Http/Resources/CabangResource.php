<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CabangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_cabang'       => $this->id_cabang,
            'nama_cabang'     => $this->nama_cabang,
            'is_active'       => $this->is_active,
            'inisial_cabang'  => $this->inisial_cabang,
            'inisial_segel'   => $this->inisial_segel,
            'catatan_cabang'  => $this->catatan_cabang,
            'created_time'    => $this->created_time,
            'created_by'      => $this->created_by,
            'lastupdate_time' => $this->lastupdate_time,
            'lastupdate_by'   => $this->lastupdate_by,
        ];
    }
}
