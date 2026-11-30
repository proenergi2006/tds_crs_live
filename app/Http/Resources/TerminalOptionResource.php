<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TerminalOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_terminal'   => $this->id_terminal,
            'nama_terminal' => $this->nama_terminal,
            'id_cabang'     => $this->id_cabang,
            'inisial'       => $this->inisial,
        ];
    }
}
