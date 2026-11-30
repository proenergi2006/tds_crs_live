<?php

namespace App\Support\Approval;

use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\QuotationStatus;
use App\Enums\QuotationVerifierRole;
use App\Models\DocumentApproval;
use App\Models\DocumentApprovalStep;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class QuotationApprovalStepsBuilder
{
    public function buildAttempts(Model $quotation): array
    {
        $cycles     = $quotation->documentApprovals->sortBy('id_approval')->values();
        $isDraftNow = $quotation->status === QuotationStatus::Draft;

        $steps = [$this->draftStep($quotation, $cycles->isEmpty() && $isDraftNow)];

        if ($cycles->isEmpty()) {
            if (! $isDraftNow) {
                array_push($steps, $this->submissionStep(null), $this->legacyVerificationStep($quotation));
            }

            return [['label' => null, 'steps' => $steps]];
        }

        $lastIndex = $cycles->count() - 1;

        foreach ($cycles as $index => $cycle) {
            $hasDecision = $cycle->steps->contains(
                fn(DocumentApprovalStep $step) => $step->status !== DocumentApprovalStepStatus::Cancelled,
            );

            if ($hasDecision && $cycle->started_at !== null) {
                $steps[] = $this->submissionStep($cycle->started_at);
            }

            $isCancelled = $cycle->status === DocumentApprovalStatus::Cancelled;

            foreach ($cycle->steps as $step) {
                if ($step->status === DocumentApprovalStepStatus::Cancelled) {
                    continue;
                }

                if ($isCancelled && $step->status === DocumentApprovalStepStatus::Pending) {
                    continue;
                }

                $steps[] = $this->decisionStep($step, $cycle);
            }

            if ($isCancelled) {
                $steps[] = $this->returnStep($cycle, $index === $lastIndex && $isDraftNow);
            }
        }

        return [['label' => null, 'steps' => $steps]];
    }

    private function draftStep(Model $quotation, bool $active): array
    {
        return [
            'title'           => 'Draft',
            'description'     => $active ? 'Penawaran dibuat dan masih dapat diubah.' : 'Penawaran dibuat.',
            'note'            => null,
            'status'          => $active ? 'active' : 'completed',
            'approval_status' => null,
            'timestamp'       => $quotation->created_at,
        ];
    }

    private function submissionStep(?CarbonInterface $startedAt): array
    {
        return [
            'title'           => 'Diajukan',
            'description'     => 'Penawaran diajukan untuk diverifikasi.',
            'note'            => null,
            'status'          => 'completed',
            'approval_status' => null,
            'timestamp'       => $startedAt,
        ];
    }

    private function decisionStep(DocumentApprovalStep $step, DocumentApproval $cycle): array
    {
        $name    = QuotationVerifierRole::tryFrom((int) $step->id_role)?->shortLabel()
            ?? $step->displayName()
            ?? "Tahap {$step->step_order}";
        $actor   = $step->actor?->name;
        $current = $cycle->status === DocumentApprovalStatus::InProgress
            && $step->step_order === $cycle->current_step_order;

        return [
            'title'           => "Verifikasi {$name}",
            'description'     => match ($step->status) {
                DocumentApprovalStepStatus::Approved => $actor ? "Disetujui oleh {$actor}." : 'Disetujui.',
                DocumentApprovalStepStatus::Rejected => $actor ? "Ditolak oleh {$actor}." : 'Ditolak.',
                default                              => "Menunggu keputusan {$name}.",
            },
            'note'            => $this->cleanNote($step->decision_note),
            'status'          => match (true) {
                $step->status === DocumentApprovalStepStatus::Approved => 'completed',
                $step->status === DocumentApprovalStepStatus::Rejected => 'rejected',
                $current                                               => 'active',
                default                                                => 'pending',
            },
            'approval_status' => $step->status->value,
            'timestamp'       => $step->acted_at,
        ];
    }

    private function returnStep(DocumentApproval $cycle, bool $isActive): array
    {
        $cancelStep = $cycle->steps->first(
            fn(DocumentApprovalStep $step) => $step->status === DocumentApprovalStepStatus::Cancelled,
        );
        $actor = $cancelStep?->actor?->name;

        return [
            'title'           => 'Dikembalikan ke Draft',
            'description'     => $actor ? "Oleh {$actor}." : 'Penawaran dikembalikan ke Draft.',
            'note'            => $this->cleanNote($cancelStep?->decision_note),
            'status'          => $isActive ? 'active' : 'completed',
            'approval_status' => 'cancelled',
            'timestamp'       => $cancelStep?->acted_at ?? $cycle->completed_at,
        ];
    }

    private function legacyVerificationStep(Model $quotation): array
    {
        [$status, $approvalStatus, $description] = match ($quotation->status) {
            QuotationStatus::Approved => ['completed', 'approved', 'Disetujui. Penawaran final.'],
            QuotationStatus::Rejected => ['rejected', 'rejected', 'Ditolak oleh verifikator.'],
            default                   => ['active', 'pending', 'Menunggu keputusan verifikator.'],
        };

        return [
            'title'           => 'Verifikasi',
            'description'     => $description,
            'note'            => null,
            'status'          => $status,
            'approval_status' => $approvalStatus,
            'timestamp'       => null,
        ];
    }

    private function cleanNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $text = trim(preg_replace('/^\s*\[migrasi\]\s*/i', '', $note));

        if ($text === '' || $text === '-' || strcasecmp($text, 'Tanpa catatan') === 0) {
            return null;
        }

        return $text;
    }
}
