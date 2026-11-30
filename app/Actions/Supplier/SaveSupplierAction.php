<?php

namespace App\Actions\Supplier;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveSupplierAction
{
    private const ATTRIBUTES = ['name', 'code', 'notes', 'address', 'npwp_number', 'nib_number', 'sppkp_number'];

    public function execute(array $validated, User $user, ?Supplier $supplier = null): Supplier
    {
        $stored   = [];
        $obsolete = [];

        try {
            $this->storeUploadedDocuments($validated, $stored);

            $saved = DB::transaction(function () use ($validated, $user, $supplier, $stored, &$obsolete) {
                $attributes = [
                    ...array_fill_keys(self::ATTRIBUTES, null),
                    ...Arr::only($validated, self::ATTRIBUTES),
                    ...$stored,
                ];

                if ($supplier === null) {
                    return Supplier::create([
                        ...$attributes,
                        'is_active'  => true,
                        'created_by' => $user->id,
                    ]);
                }

                $locked = Supplier::whereKey($supplier->getKey())->lockForUpdate()->firstOrFail();

                foreach (Supplier::DOCUMENT_COLUMNS as $key => $column) {
                    $replaced = array_key_exists($column, $stored);
                    $removed  = ! $replaced && ($validated["remove_{$key}_file"] ?? false);

                    if (! $replaced && ! $removed) {
                        continue;
                    }

                    if ($locked->{$column}) {
                        $obsolete[] = $locked->{$column};
                    }

                    if ($removed) {
                        $attributes[$column] = null;
                    }
                }

                $locked->update([...$attributes, 'updated_by' => $user->id]);

                return $locked;
            });
        } catch (Throwable $e) {
            Storage::disk(Supplier::DOCUMENT_DISK)->delete(array_values($stored));

            throw $e;
        }

        if ($obsolete !== []) {
            Supplier::deleteStoredDocuments($obsolete);
        }

        return $saved->refresh();
    }

    private function storeUploadedDocuments(array $validated, array &$stored): void
    {
        foreach (Supplier::DOCUMENT_DIRECTORIES as $key => $directory) {
            $file = $validated["{$key}_file"] ?? null;

            if ($file instanceof UploadedFile) {
                $stored[Supplier::DOCUMENT_COLUMNS[$key]] = $file->store($directory, Supplier::DOCUMENT_DISK);
            }
        }
    }
}
