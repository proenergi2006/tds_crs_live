<?php

namespace App\Actions\PoCustomer;

use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoCustomerScProcessState;
use App\Enums\QuotationVerifierRole;
use App\Enums\SalesConfirmationStatus;
use App\Models\PoCustomer;
use App\Models\SalesConfirmation;
use App\Models\User;

class BuildPoCustomerInsightsAction
{
    private const VOLUME_UNIT = 'm³';

    public function execute(PoCustomer $poCustomer, User $user): array
    {
        return [
            'exception'   => $this->exception($poCustomer),
            'next_action' => $this->nextAction($poCustomer, $user),
        ];
    }

    private function exception(PoCustomer $poCustomer): ?string
    {
        return match (true) {
            $poCustomer->sc_process_state === PoCustomerScProcessState::Blocked        => 'blocked',
            $poCustomer->salesConfirmation?->disposisi === SalesConfirmationStatus::Rejected => 'sc_rejected',
            default                                                                    => null,
        };
    }

    private function nextAction(PoCustomer $poCustomer, User $user): ?array
    {
        return $this->processAction($poCustomer, $user)
            ?? $this->blockedAction($poCustomer, $user)
            ?? $this->adminVerificationAction($poCustomer, $user)
            ?? $this->decisionAction($poCustomer, $user)
            ?? $this->planDeliveryAction($poCustomer, $user);
    }

    private function processAction(PoCustomer $poCustomer, User $user): ?array
    {
        if ($poCustomer->status_key !== 'draft' || ! $user->can('update', $poCustomer)) {
            return null;
        }

        return $this->action(
            'process_sc',
            'info',
            'PO Customer belum diajukan',
            'Ajukan SC agar limit kredit customer diperiksa lalu diteruskan ke Admin Finance dan Branch Manager.',
            [['process_sc', 'Ajukan SC']]
        );
    }

    private function blockedAction(PoCustomer $poCustomer, User $user): ?array
    {
        if ($poCustomer->status_key !== 'blocked') {
            return null;
        }

        if ($user->can('update', $poCustomer)) {
            return $this->action(
                'reprocess_sc',
                'warning',
                'Limit kredit tidak mencukupi',
                'Nilai PO melebihi sisa limit kredit customer. Ubah PO Customer, atau ajukan ulang SC bila kredit customer sudah berubah.',
                [['edit_po', 'Ubah PO Customer'], ['reprocess_sc', 'Ajukan Ulang SC']],
                'reprocess_sc'
            );
        }

        if ($user->can('submitSalesConfirmation', $poCustomer)) {
            return $this->action(
                'open_sc',
                'warning',
                'Limit kredit tidak mencukupi',
                'Limit kredit customer tidak mencukupi untuk PO ini. Keputusan Unblock dilakukan di halaman Sales Confirmation.',
                [['open_sc', 'Buka SC']]
            );
        }

        return null;
    }

    private function adminVerificationAction(PoCustomer $poCustomer, User $user): ?array
    {
        $sc = $poCustomer->salesConfirmation;

        $awaitingAdmin = in_array($poCustomer->progress_step, ['waiting_af', 'rejected'], true);

        if (! $awaitingAdmin || ! $user->can('submitSalesConfirmation', $poCustomer)) {
            return null;
        }

        if ($sc?->disposisi !== SalesConfirmationStatus::Rejected) {
            return $this->action(
                'open_sc',
                'info',
                'SC menunggu verifikasi Anda',
                'Limit kredit customer mencukupi. Verifikasi dan ajukan Sales Confirmation di halaman SC.',
                [['open_sc', 'Buka SC']]
            );
        }

        $rejectedBy = $this->rejectedByLabel($sc);

        return $this->action(
            'open_sc',
            'warning',
            $rejectedBy ? "SC ditolak {$rejectedBy}" : 'SC ditolak',
            'Tinjau ulang catatan penolakan di halaman SC, lalu ajukan kembali.',
            [['open_sc', 'Buka SC']]
        );
    }

    private function decisionAction(PoCustomer $poCustomer, User $user): ?array
    {
        $sc = $poCustomer->salesConfirmation;

        if ($sc?->disposisi !== SalesConfirmationStatus::InApproval || ! $user->can('decideSalesConfirmation', $poCustomer)) {
            return null;
        }

        return $this->action(
            'open_sc',
            'info',
            'SC menunggu keputusan Anda',
            $this->submittedDescription($sc),
            [['open_sc', 'Buka SC']]
        );
    }

    private function planDeliveryAction(PoCustomer $poCustomer, User $user): ?array
    {
        $unplannedCents = $this->unplannedCents($poCustomer);

        if ($poCustomer->status_key !== 'approved' || $unplannedCents <= 0 || ! $user->can('update', $poCustomer)) {
            return null;
        }

        return $this->action(
            'plan_delivery',
            'info',
            $this->volumeLabel($unplannedCents) . ' ' . self::VOLUME_UNIT . ' belum direncanakan',
            'Tambahkan jadwal kirim untuk sisa volume.',
            [['plan_delivery', 'Atur Delivery Plan']]
        );
    }

    private function rejectedByLabel(SalesConfirmation $sc): ?string
    {
        $step = $sc->latestDocumentApproval?->steps
            ->firstWhere('status', DocumentApprovalStepStatus::Rejected);

        return $step === null
            ? null
            : (QuotationVerifierRole::tryFrom((int) $step->id_role)?->label() ?? $step->displayName());
    }

    private function submittedDescription(SalesConfirmation $sc): string
    {
        $submittedAt = $sc->approval?->adm_result_date;

        return $submittedAt === null
            ? 'Admin Finance sudah mengajukan Sales Confirmation.'
            : 'Admin Finance mengajukan pada ' . $submittedAt->locale('id')->isoFormat('D MMM YYYY HH:mm') . '.';
    }

    private function action(
        string $key,
        string $tone,
        string $title,
        string $description,
        array $actions,
        ?string $primary = null
    ): array {
        $primary ??= $key;

        return [
            'key'         => $key,
            'tone'        => $tone,
            'title'       => $title,
            'description' => $description,
            'actions'     => array_map(fn (array $action) => [
                'key'     => $action[0],
                'label'   => $action[1],
                'primary' => $action[0] === $primary,
            ], $actions),
        ];
    }

    private function unplannedCents(PoCustomer $poCustomer): int
    {
        return $poCustomer->items->sum(fn ($item) => $this->cents($item->remainingToPlanVolume()));
    }

    private function cents(mixed $volume): int
    {
        return (int) round((float) $volume * 100);
    }

    private function volumeLabel(int $cents): string
    {
        return rtrim(rtrim(number_format($cents / 100, 2, ',', '.'), '0'), ',');
    }
}
