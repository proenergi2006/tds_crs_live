<?php

namespace App\Actions\PoSupplier;

use App\Models\PoSupplier;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoadPoSupplierDetailAction
{
    private const RELATIONS = [
        'supplier:id,name,code',
        'terminal:id_terminal,nama_terminal,id_cabang',
        'terminal.cabang:id_cabang,nama_cabang',
        'creator:id,name,id_cabang',
        'latestDocumentApproval.steps.templateStep',
        'latestDocumentApproval.steps.actor',
        'latestDocumentApproval.steps.role',
    ];

    public function __construct(private readonly ResolvePoSupplierDraftNumberAction $resolveDraftNumber)
    {
    }

    public function execute(PoSupplier $poSupplier): PoSupplier
    {
        $poSupplier->load([
            ...self::RELATIONS,
            'items' => fn (HasMany $items) => $items
                ->withReceivedVolume()
                ->with(['product.ukuran', 'closer:id,name'])
                ->orderBy('id'),
        ]);

        $poSupplier->loadRealizationSums();

        foreach ($poSupplier->items as $item) {
            $item->setRelation('poSupplier', $poSupplier);
        }

        $poSupplier->numberPreview = $this->numberPreview($poSupplier);

        return $poSupplier;
    }

    private function numberPreview(PoSupplier $poSupplier): ?string
    {
        if ($poSupplier->number !== null) {
            return null;
        }

        $poSupplier->loadMissing('creator.cabang:id_cabang,inisial_cabang');

        return $this->resolveDraftNumber->execute($poSupplier);
    }
}
