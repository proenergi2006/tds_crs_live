<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Invoice;
use App\Support\CompanyBankAccounts;
use Illuminate\Http\JsonResponse;

class CompanyBankAccountController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        return ApiResponse::success(
            CompanyBankAccounts::all(),
            'Daftar rekening perusahaan berhasil dimuat.'
        );
    }
}
