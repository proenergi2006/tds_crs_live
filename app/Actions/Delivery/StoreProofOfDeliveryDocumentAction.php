<?php

namespace App\Actions\Delivery;

use App\Enums\ProofOfDeliveryDocumentType;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\LogisticDocument;
use App\Models\ProofOfDelivery;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StoreProofOfDeliveryDocumentAction
{
    private const ORDER_GONE_MESSAGE = 'Delivery Order sudah tidak ada. Muat ulang halaman.';

    private const NOT_DISPATCHED_MESSAGE = 'Delivery Order belum berangkat; POD belum bisa dicatat.';

    private const NO_PROOF_MESSAGE = 'POD belum dicatat. Simpan POD sebelum mengunggah Surat Jalan bertanda tangan.';

    private const VERIFIED_MESSAGE = 'POD sudah diverifikasi dan dokumennya tidak bisa diganti.';

    public function execute(DeliveryOrder $deliveryOrder, UploadedFile $file, User $user): LogisticDocument
    {
        $newPath = null;

        try {
            [$document, $oldPaths] = DB::transaction(function () use ($deliveryOrder, $file, $user, &$newPath) {
                $order = DeliveryOrder::query()->whereKey($deliveryOrder->getKey())->lockForUpdate()->first();

                if ($order === null) {
                    throw new BusinessRuleException(self::ORDER_GONE_MESSAGE);
                }

                if ($order->dispatched_at === null) {
                    throw new BusinessRuleException(self::NOT_DISPATCHED_MESSAGE);
                }

                $proof = ProofOfDelivery::query()
                    ->where('delivery_order_id', $order->id)
                    ->lockForUpdate()
                    ->first();

                if ($proof === null) {
                    throw new BusinessRuleException(self::NO_PROOF_MESSAGE);
                }

                if ($proof->isVerified()) {
                    throw new BusinessRuleException(self::VERIFIED_MESSAGE);
                }

                $newPath = $this->storeFile($file, $order);

                $previous = $proof->documents()
                    ->where('document_type', ProofOfDeliveryDocumentType::SignedDeliveryOrder->value)
                    ->get();
                $oldPaths = $previous->pluck('file_path')->all();

                $proof->documents()->whereKey($previous->pluck('id')->all())->delete();

                $document = $proof->documents()->create([
                    'document_type' => ProofOfDeliveryDocumentType::SignedDeliveryOrder,
                    'file_path' => $newPath,
                    'file_name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
                    'uploaded_at' => now(),
                    'uploaded_by' => $user->id,
                ]);

                return [$document, $oldPaths];
            });
        } catch (Throwable $e) {
            if ($newPath !== null) {
                Storage::disk(ProofOfDelivery::FILE_DISK)->delete($newPath);
            }

            throw $e;
        }

        if ($oldPaths !== []) {
            Storage::disk(ProofOfDelivery::FILE_DISK)->delete($oldPaths);
        }

        return $document;
    }

    private function storeFile(UploadedFile $file, DeliveryOrder $order): string
    {
        return $file->store(ProofOfDelivery::FILE_DIRECTORY . '/' . $order->id, ProofOfDelivery::FILE_DISK);
    }
}
