<?php

namespace App\Support\Approvals;

use App\Enums\DocumentApprovalStatus;
use App\Enums\PoCustomerScProcessState;
use App\Enums\SalesConfirmationStatus;
use App\Models\PoCustomer;
use App\Models\SalesConfirmation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class SalesConfirmationPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'sales_confirmation';
    }

    public function appliesTo(User $user): bool
    {
        return $this->isAdminFinance($user) || $user->can('sales-confirmation.approve');
    }

    public function pendingCountFor(User $user): int
    {
        $count = 0;

        if ($this->isAdminFinance($user)) {
            $count += $this->adminFinanceCount($user);
        }

        if ($user->can('sales-confirmation.approve')) {
            $count += $this->approverCount($user);
        }

        return $count;
    }

    private function isAdminFinance(User $user): bool
    {
        return $user->can('submitSalesConfirmation', new PoCustomer());
    }

    private function adminFinanceCount(User $user): int
    {
        return PoCustomer::query()
            ->salesConfirmationVisibleTo($user)
            ->where(fn (Builder $state) => $state
                ->where('sc_process_state', PoCustomerScProcessState::Blocked->value)
                ->orWhere(fn (Builder $cleared) => $cleared
                    ->where('sc_process_state', PoCustomerScProcessState::Cleared->value)
                    ->where(fn (Builder $awaiting) => $awaiting
                        ->whereDoesntHave('salesConfirmation')
                        ->orWhereHas('salesConfirmation', fn (Builder $sc) => $sc
                            ->where('disposisi', SalesConfirmationStatus::PendingAdmin->value)))))
            ->count();
    }

    private function approverCount(User $user): int
    {
        $roleIds = $user->roles->pluck('id')->all();

        return SalesConfirmation::query()
            ->where('disposisi', SalesConfirmationStatus::InApproval->value)
            ->whereHas('documentApprovals', fn (Builder $cycle) => $cycle
                ->where('status', DocumentApprovalStatus::InProgress)
                ->whereHas('steps', fn (Builder $step) => $step
                    ->whereColumn('document_approval_steps.step_order', 'document_approvals.current_step_order')
                    ->whereIn('id_role', $roleIds)))
            ->count();
    }
}
