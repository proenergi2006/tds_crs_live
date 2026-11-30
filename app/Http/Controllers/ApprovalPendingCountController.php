<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalPendingCountController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $breakdown = [];
        $total     = 0;

        foreach (config('approvals.providers') as $providerClass) {
            $provider = app($providerClass);

            if (! $provider->appliesTo($user)) {
                continue;
            }

            $count = $provider->pendingCountFor($user);

            $breakdown[$provider->label()] = $count;
            $total += $count;
        }

        return response()->json([
            'total'     => $total,
            'breakdown' => $breakdown,
        ]);
    }
}
