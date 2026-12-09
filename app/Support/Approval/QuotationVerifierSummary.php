<?php

namespace App\Support\Approval;

use App\Enums\DocumentApprovalStepStatus;
use App\Enums\QuotationBrand;
use App\Enums\QuotationVerifierRole;
use App\Models\Quotation;
use App\Models\User;

class QuotationVerifierSummary
{
    public static function canSeeInternals(User $user): bool
    {
        return $user->canAny(array_map(fn (QuotationBrand $brand) => $brand->verifyPermission(), QuotationBrand::cases()));
    }

    public static function visibility(User $user): array
    {
        $internals = self::canSeeInternals($user);
        $cost      = $user->can('quotation.view-cost');
        $rank      = QuotationVerifierRole::highestHeldBy($user)?->rank();
        $fullTier  = $cost || $rank === 3;

        return [
            'internals'       => $internals,
            'cost'            => $cost,
            'margin_summary'  => $internals || $cost,
            'tier_limit_keys' => $internals ? self::tierLimitKeys($fullTier ? 3 : $rank) : null,
            'below_ceo_limit' => $internals && $fullTier,
        ];
    }

    private static function tierLimitKeys(?int $rank): ?array
    {
        return match ($rank) {
            1       => ['price_list', 'bm_price'],
            2       => ['price_list', 'bm_price', 'om_price'],
            3       => ['price_list', 'bm_price', 'om_price', 'ceo_price'],
            default => null,
        };
    }

    public static function for(Quotation $quotation, User $user): array
    {
        $cycle = $quotation->latestDocumentApproval;
        $step  = $quotation->activeVerificationStep();

        $displayStep = $step ?? $cycle?->steps
            ->reject(fn ($s) => $s->status === DocumentApprovalStepStatus::Cancelled)
            ->sortByDesc('step_order')
            ->first();

        $canVerify = $quotation->isAwaitingVerification() && $user->can('verify', $quotation);

        return [
            'verifier_role' => $displayStep?->role?->name,
            'can_verify'    => $canVerify,
        ];
    }
}
