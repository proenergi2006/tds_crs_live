<?php

namespace App\Queries;

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MarketingDashboardSummaryQuery
{
    public const EXPIRING_SOON_DAYS = 7;

    public function summary(int $userId, ?Carbon $today = null): array
    {
        $today ??= Carbon::today();

        return [
            'customers'  => $this->customers($userId),
            'quotations' => $this->quotations($userId, $today),
        ];
    }

    private function customers(int $userId): array
    {
        $total = Customer::where('id_user', $userId)->count();
        $verified = Customer::where('id_user', $userId)->whereHas('latestApprovedVerification')->count();

        return [
            'total'      => $total,
            'verified'   => $verified,
            'unverified' => $total - $verified,
        ];
    }

    private function quotations(int $userId, Carbon $today): array
    {
        $own = fn (): Builder => Quotation::query()->where('user_id', $userId);
        $ready = fn (): Builder => $own()->readyForPoCustomer($today);

        $total = $own()->count();
        $approved = $own()->where('status', QuotationStatus::Approved)->count();

        return [
            'total'                    => $total,
            'approved'                 => $approved,
            'unapproved'               => $total - $approved,
            'converted_to_po_customer' => $own()->where('status', QuotationStatus::Approved)->whereHas('poCustomers')->count(),
            'ready_for_po_customer'    => $ready()->count(),
            'my_draft_active'          => $own()->activeDraftOn($today)->count(),
            'my_rejected'              => $own()->activeRejectedOn($today)->count(),
            'expiring_soon'            => $own()->expiringSoon($today, self::EXPIRING_SOON_DAYS)->count(),
            'expiring_soon_days'       => self::EXPIRING_SOON_DAYS,
            'ready_value'              => $this->readyValue($ready()),
        ];
    }

    private function readyValue(Builder $ready): float
    {
        $total = QuotationItem::query()
            ->whereIn('quotation_id', $ready->select('quotations.id'))
            ->sum(DB::raw('ROUND(quantity * (unit_price + transport_price), 2)'));

        return round((float) $total, 2);
    }
}
