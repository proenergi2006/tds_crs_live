<?php

namespace App\Http\Requests\MasterData\Traits;

trait ValidatesTerminalAttributes
{
    protected function terminalRules(): array
    {
        return [
            'nama_terminal'     => ['required', 'string', 'max:255'],
            'id_cabang'         => ['required', 'exists:cabangs,id_cabang'],
            'kategori_terminal' => ['required', 'string', 'max:100'],
            'inisial'           => ['nullable', 'string', 'max:50'],
            'lokasi'            => ['nullable', 'string', 'max:255'],
            'telp_terminal'     => ['nullable', 'string', 'max:30'],
            'alamat'            => ['nullable', 'string'],
            'fax'               => ['nullable', 'string', 'max:30'],
            'pic'               => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_terminal'     => 'nama terminal',
            'id_cabang'         => 'cabang',
            'kategori_terminal' => 'kategori terminal',
            'telp_terminal'     => 'telepon terminal',
            'pic'               => 'PIC',
        ];
    }
}
