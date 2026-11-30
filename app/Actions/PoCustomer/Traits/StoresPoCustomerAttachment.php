<?php

namespace App\Actions\PoCustomer\Traits;

use Illuminate\Http\UploadedFile;

trait StoresPoCustomerAttachment
{
    private function storeAttachment(UploadedFile $file): array
    {
        $filename = time() . '_' . $file->getClientOriginalName();

        return [
            'customer_po_file_path' => $file->storeAs('lampiran_po', $filename, 'public'),
            'customer_po_file_name' => $file->getClientOriginalName(),
        ];
    }
}
