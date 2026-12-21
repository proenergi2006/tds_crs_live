<?php

use App\Http\Controllers\Admin\CustomerMigrationController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\ApprovalPendingCountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\CustomerArAgingController;
use App\Http\Controllers\Customer\CustomerAddressController;
use App\Http\Controllers\Customer\CustomerContactController;
use App\Http\Controllers\Customer\CustomerController;
use App\Http\Controllers\Customer\CustomerCreditRequestController;
use App\Http\Controllers\Customer\CustomerDocumentController;
use App\Http\Controllers\Customer\CustomerLcrController;
use App\Http\Controllers\Customer\CustomerOnboardingController;
use App\Http\Controllers\Customer\CustomerReviewController;
use App\Http\Controllers\Customer\CustomerVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Delivery\DeliveryOrderDispatchController;
use App\Http\Controllers\Delivery\DeliveryOrderTransportController;
use App\Http\Controllers\Delivery\DeliveryPlanAllocationSubmissionController;
use App\Http\Controllers\Delivery\DeliveryPlanController;
use App\Http\Controllers\Delivery\DeliveryPlanDeliveryOrderController;
use App\Http\Controllers\Delivery\DeliveryPlanPoTransporterController;
use App\Http\Controllers\Delivery\DeliveryPlanScheduleController;
use App\Http\Controllers\Delivery\DeliveryScheduleController;
use App\Http\Controllers\Delivery\PoCustomerDeliveryPlanController;
use App\Http\Controllers\Delivery\PoTransporterController;
use App\Http\Controllers\Delivery\ProofOfDeliveryController;
use App\Http\Controllers\Delivery\ProofOfDeliveryDocumentController;
use App\Http\Controllers\Dev\MailTestController;
use App\Http\Controllers\DocumentNumberController;
use App\Http\Controllers\GoodsReceipt\GoodsReceiptController;
use App\Http\Controllers\Inventory\StockAllocationController;
use App\Http\Controllers\Inventory\StockAllocationPlanController;
use App\Http\Controllers\Inventory\StockBalanceController;
use App\Http\Controllers\Inventory\StockOverviewController;
use App\Http\Controllers\Invoice\BillingQueueController;
use App\Http\Controllers\Invoice\CompanyBankAccountController;
use App\Http\Controllers\Invoice\InvoiceController;
use App\Http\Controllers\Invoice\InvoiceGroupController;
use App\Http\Controllers\Invoice\InvoicePaymentController;
use App\Http\Controllers\MapsLinkController;
use App\Http\Controllers\MasterData\AddressController;
use App\Http\Controllers\MasterData\ApprovalTemplateController;
use App\Http\Controllers\MasterData\CustomerDocumentTypeController;
use App\Http\Controllers\MasterData\JenisProdukController;
use App\Http\Controllers\MasterData\PricePeriodController;
use App\Http\Controllers\MasterData\ProductPriceController;
use App\Http\Controllers\MasterData\ProdukController;
use App\Http\Controllers\MasterData\SatuanController;
use App\Http\Controllers\MasterData\SupplierController;
use App\Http\Controllers\MasterData\TerminalController;
use App\Http\Controllers\MasterData\TransportMarginController;
use App\Http\Controllers\MasterData\UkuranController;
use App\Http\Controllers\MasterLogistik\LogisticDocumentController;
use App\Http\Controllers\MasterLogistik\PersonnelController;
use App\Http\Controllers\MasterLogistik\TransportAreaController;
use App\Http\Controllers\MasterLogistik\TransportTariffController;
use App\Http\Controllers\MasterLogistik\TransporterController;
use App\Http\Controllers\MasterLogistik\TruckController;
use App\Http\Controllers\MasterLogistik\VesselController;
use App\Http\Controllers\MasterLogistik\VolumeController;
use App\Http\Controllers\Monitoring\ActivityLogController;
use App\Http\Controllers\Monitoring\DocumentSequenceController;
use App\Http\Controllers\Monitoring\LogViewerController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PoCustomer\PoCustomerClosureController;
use App\Http\Controllers\PoCustomer\PoCustomerController;
use App\Http\Controllers\PoSupplier\PoSupplierController;
use App\Http\Controllers\PoSupplier\PoSupplierVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\QuotationVerificationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesConfirmation\PoCustomerUnblockRequestController;
use App\Http\Controllers\SalesConfirmation\SalesConfirmationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);

if (app()->environment('local')) {
    Route::get('product-prices/check', [ProductPriceController::class, 'check']);
}

Route::middleware('auth:sanctum')->group(function () {
    Route::get('user', [ImpersonationController::class, 'whoami']);
    Route::get('document-numbers/preview', [DocumentNumberController::class, 'preview']);
    Route::get('/dashboard/agent-summary', [DashboardController::class, 'agentSummary']);
    Route::get('/dashboard/marketing-summary', [DashboardController::class, 'marketingSummary']);
    Route::get('/dashboard/ceo-summary', [DashboardController::class, 'ceoSummary']);
    Route::get('/dashboard/ceo-po-monthly-trend', [DashboardController::class, 'ceoPoMonthlyTrend']);
    Route::get('/dashboard/ceo-vendor-value-summary', [DashboardController::class, 'ceoVendorValueSummary']);
    Route::get('/dashboard/om-summary', [DashboardController::class, 'omSummary']);

    Route::middleware('can:admin.users.manage')->group(function () {
        Route::apiResource('roles', RoleController::class);
        Route::get('roles/{role}/permissions',  [RoleController::class, 'permissions']);
        Route::put('roles/{role}/permissions',  [RoleController::class, 'syncPermissions']);
        Route::get('permissions',               [PermissionController::class, 'index']);
        Route::post('permissions',              [PermissionController::class, 'store']);
        Route::put('permissions/{id}',          [PermissionController::class, 'update']);
        Route::delete('permissions/{id}',       [PermissionController::class, 'destroy']);

        Route::apiResource('users', UserController::class)->except('destroy');
        Route::patch('/users/{user}/active', [UserController::class, 'setActive']);
        Route::put('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    });

    Route::middleware(['can:admin.users.impersonate', 'throttle:10,1'])->group(function () {
        Route::post('/users/{user}/impersonate', [ImpersonationController::class, 'start']);
    });

    Route::post('/impersonate/leave', [ImpersonationController::class, 'leave'])
        ->name('impersonate.leave')
        ->middleware('throttle:30,1');

    Route::post('user/password', [ProfileController::class, 'updatePassword']);
    Route::put('user/profile', [ProfileController::class, 'updateProfile']);
    Route::post('/user/face', [ProfileController::class, 'updateFace']);

    Route::get('/cabangs/suggest', [CabangController::class, 'suggest']);
    Route::patch('/cabangs/{cabang}/active', [CabangController::class, 'setActive']);
    Route::apiResource('cabangs', CabangController::class)->except(['destroy']);
    Route::apiResource('satuans', SatuanController::class);
    Route::apiResource('ukurans', UkuranController::class);
    Route::apiResource('produks', ProdukController::class);
    Route::get('/product-prices/by-date', [ProductPriceController::class, 'byDate']);
    Route::post('/product-prices/{id}/confirm', [ProductPriceController::class, 'confirm']);
    Route::post('/price-periods/{id}/confirm-prices', [PricePeriodController::class, 'confirmPrices']);
    Route::get('/transport-margins', [TransportMarginController::class, 'index']);
    Route::get('/transport-margins/periods', [TransportMarginController::class, 'periods']);
    Route::patch('/product-prices/{productPrice}/transport-margin', [TransportMarginController::class, 'update']);
    Route::apiResource('product-prices', ProductPriceController::class);
    Route::apiResource('price-periods', PricePeriodController::class);

    Route::middleware('can:approval-template.manage')->group(function () {
        Route::apiResource('approval-templates', ApprovalTemplateController::class);
    });

    Route::middleware('can:admin.customer-migration.manage')->group(function () {
        Route::get('admin/customers/by-owner', [CustomerMigrationController::class, 'byOwner']);
        Route::post('admin/customers/migrate-ownership', [CustomerMigrationController::class, 'migrateOwnership']);
    });

    Route::apiResource('customer-document-types', CustomerDocumentTypeController::class)
        ->only(['index', 'show']);

    Route::middleware('can:master-data.customer-document-type.manage')->group(function () {
        Route::apiResource('customer-document-types', CustomerDocumentTypeController::class)
            ->only(['store', 'update', 'destroy']);
    });

    Route::get('customers/check-company-name', [CustomerController::class, 'checkCompanyName']);
    Route::apiResource('customers', CustomerController::class);
    Route::get('customers/{customer}/tab-completeness', [CustomerController::class, 'tabCompleteness']);
    Route::post('customers/{customer}/onboarding-link', [CustomerController::class, 'generateOnboardingLink']);
    Route::post('customers/{customer}/verification', [CustomerVerificationController::class, 'store']);

    Route::get('customers/{customer}/documents', [CustomerDocumentController::class, 'index']);
    Route::post('customers/{customer}/documents', [CustomerDocumentController::class, 'store']);
    Route::put('customers/{customer}/documents/{document}', [CustomerDocumentController::class, 'update']);
    Route::delete('customers/{customer}/documents/{document}', [CustomerDocumentController::class, 'destroy']);

    Route::get('customers/{customer}/addresses', [CustomerAddressController::class, 'index']);
    Route::post('customers/{customer}/addresses', [CustomerAddressController::class, 'store']);
    Route::put('customers/{customer}/addresses/{address}', [CustomerAddressController::class, 'update'])->whereNumber('address');
    Route::delete('customers/{customer}/addresses/{address}', [CustomerAddressController::class, 'destroy'])->whereNumber('address');

    Route::get('customers/{customer}/contacts', [CustomerContactController::class, 'index']);
    Route::post('customers/{customer}/contacts', [CustomerContactController::class, 'store']);
    Route::put('customers/{customer}/contacts/{contact}', [CustomerContactController::class, 'update']);
    Route::delete('customers/{customer}/contacts/{contact}', [CustomerContactController::class, 'destroy']);

    Route::get('customers/{customer}/credit-request', [CustomerCreditRequestController::class, 'show']);
    Route::put('customers/{customer}/credit-request', [CustomerCreditRequestController::class, 'update']);

    Route::get('customers/{customer}/ar-aging', [CustomerArAgingController::class, 'show']);
    Route::put('customers/{customer}/ar-aging', [CustomerArAgingController::class, 'upsert']);
    Route::get('ar-agings', [CustomerArAgingController::class, 'index']);
    Route::get('billing-queue', [BillingQueueController::class, 'index']);
    Route::post('invoices/preview', [InvoiceController::class, 'preview']);
    Route::get('invoices', [InvoiceController::class, 'index']);
    Route::post('invoices', [InvoiceController::class, 'store']);
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->whereNumber('invoice');
    Route::post('invoices/{invoice}/payment', [InvoiceController::class, 'pay'])->whereNumber('invoice');
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->whereNumber('invoice');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->whereNumber('invoice');
    Route::get('invoice-groups/{invoiceGroup}', [InvoiceGroupController::class, 'show'])->whereNumber('invoiceGroup');
    Route::post('invoice-groups/{invoiceGroup}/payment', [InvoiceGroupController::class, 'pay'])->whereNumber('invoiceGroup');
    Route::post('invoice-payments/{invoicePayment}/cancel', [InvoicePaymentController::class, 'cancel'])->whereNumber('invoicePayment');
    Route::get('invoice-payments/{invoicePayment}/proof', [InvoicePaymentController::class, 'proof'])->whereNumber('invoicePayment');
    Route::get('invoice-groups/{invoiceGroup}/pdf', [InvoiceGroupController::class, 'pdf'])->whereNumber('invoiceGroup');
    Route::get('company-bank-accounts', [CompanyBankAccountController::class, 'index']);

    Route::get('customers/{customer}/lcr-sites', [CustomerLcrController::class, 'index']);
    Route::post('customers/{customer}/lcr-sites', [CustomerLcrController::class, 'store']);
    Route::get('customers/{customer}/lcr-sites/{lcrSite}', [CustomerLcrController::class, 'show']);
    Route::put('customers/{customer}/lcr-sites/{lcrSite}', [CustomerLcrController::class, 'update']);
    Route::delete('customers/{customer}/lcr-sites/{lcrSite}', [CustomerLcrController::class, 'destroy']);
    Route::get('lcr-sites/{lcrSite}/approval-timeline', [CustomerLcrController::class, 'approvalTimeline']);
    Route::get('maps-link/resolve', [MapsLinkController::class, 'resolve']);

    Route::get('customers/{customer}/review', [CustomerReviewController::class, 'getReview']);
    Route::post('customers/{customer}/review', [CustomerReviewController::class, 'saveReview']);
    Route::post('customers/{customer}/review-attachment', [CustomerReviewController::class, 'uploadReviewAttachment']);
    Route::delete('customers/{customer}/review-attachment/{no}', [CustomerReviewController::class, 'deleteReviewAttachment']);

    Route::get('customers/{customer}/quotations', [CustomerVerificationController::class, 'lookupForCustomer']);

    Route::get('suppliers/{supplier}/documents/{type}', [SupplierController::class, 'document'])
        ->name('suppliers.documents');
    Route::patch('suppliers/{supplier}/active', [SupplierController::class, 'setActive']);
    Route::apiResource('suppliers', SupplierController::class);
    Route::apiResource('terminals', TerminalController::class);

    Route::apiResource('po-suppliers', PoSupplierController::class)
        ->parameters(['po-suppliers' => 'poSupplier']);
    Route::get('po-suppliers/{poSupplier}/pdf', [PoSupplierController::class, 'pdf'])
        ->name('po-suppliers.pdf');
    Route::post('po-suppliers/{poSupplier}/submit', [PoSupplierController::class, 'submit']);
    Route::patch('po-suppliers/{poSupplier}/reopen', [PoSupplierController::class, 'reopen']);
    Route::post('po-suppliers/{poSupplier}/items/{item}/close', [PoSupplierController::class, 'closeItem'])
        ->scopeBindings();
    Route::get('po-supplier-verifications', [PoSupplierVerificationController::class, 'index']);
    Route::post('po-supplier-verifications/{poSupplier}/decision', [PoSupplierVerificationController::class, 'decide']);

    Route::get('approvals/pending-count', ApprovalPendingCountController::class);

    Route::get('stock-balances', [StockBalanceController::class, 'index']);
    Route::get('stock-overview', [StockOverviewController::class, 'index']);
    Route::get('stock-allocation-plans', [StockAllocationPlanController::class, 'index']);
    Route::get('stock-allocation-plans/{deliveryPlan}', [StockAllocationPlanController::class, 'show'])
        ->whereNumber('deliveryPlan');
    Route::post('stock-allocation-plans/{deliveryPlan}/allocate', [StockAllocationPlanController::class, 'allocate'])
        ->whereNumber('deliveryPlan');
    Route::post('stock-allocation-plans/{deliveryPlan}/reject', [StockAllocationPlanController::class, 'reject'])
        ->whereNumber('deliveryPlan');
    Route::post('stock-allocations/{stockAllocation}/cancel', [StockAllocationController::class, 'cancel'])
        ->whereNumber('stockAllocation');
    Route::get('goods-receipts/{goodsReceipt}/file', [GoodsReceiptController::class, 'file'])
        ->name('goods-receipts.file');
    Route::apiResource('goods-receipts', GoodsReceiptController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['goods-receipts' => 'goodsReceipt']);
    Route::post('goods-receipts/{goodsReceipt}/cancel', [GoodsReceiptController::class, 'cancel']);

    Route::get('quotations', [QuotationController::class, 'index']);
    Route::post('quotations', [QuotationController::class, 'store']);
    Route::get('quotations/{quotation}', [QuotationController::class, 'show'])->whereNumber('quotation');
    Route::put('quotations/{quotation}', [QuotationController::class, 'update'])->whereNumber('quotation');
    Route::delete('quotations/{quotation}', [QuotationController::class, 'destroy'])->whereNumber('quotation');
    Route::patch('quotations/{quotation}/submit', [QuotationController::class, 'submit'])->whereNumber('quotation');
    Route::patch('quotations/{quotation}/reopen', [QuotationController::class, 'reopen'])->whereNumber('quotation');
    Route::patch('quotations/{quotation}/details', [QuotationController::class, 'updateDetails'])->whereNumber('quotation');
    Route::get('quotations/{quotation}/preview', [QuotationController::class, 'preview'])->whereNumber('quotation');
    Route::get('quotation-verifications', [QuotationVerificationController::class, 'index']);
    Route::patch('quotation-verifications/{quotation}/approve', [QuotationVerificationController::class, 'approve'])->whereNumber('quotation');
    Route::patch('quotation-verifications/{quotation}/reject', [QuotationVerificationController::class, 'reject'])->whereNumber('quotation');

    Route::apiResource('jenis-produks', JenisProdukController::class);
    Route::apiResource('transporters', TransporterController::class);
    Route::apiResource('personnels', PersonnelController::class);
    Route::apiResource('volumes', VolumeController::class);
    Route::apiResource('transport-areas', TransportAreaController::class);
    Route::apiResource('vessels', VesselController::class);
    Route::apiResource('trucks', TruckController::class);
    Route::get('transport-tariffs/check', [TransportTariffController::class, 'check']);
    Route::get('transport-tariffs/options', [TransportTariffController::class, 'options']);
    Route::apiResource('transport-tariffs', TransportTariffController::class);

    Route::get('{parentType}/{parentId}/documents', [LogisticDocumentController::class, 'index'])
        ->where('parentType', 'transporters|personnels|vessels|trucks')
        ->whereNumber('parentId');
    Route::post('{parentType}/{parentId}/documents', [LogisticDocumentController::class, 'store'])
        ->where('parentType', 'transporters|personnels|vessels|trucks')
        ->whereNumber('parentId');
    Route::delete('{parentType}/{parentId}/documents/{documentId}', [LogisticDocumentController::class, 'destroy'])
        ->where('parentType', 'transporters|personnels|vessels|trucks')
        ->whereNumber('parentId')
        ->whereNumber('documentId');

    Route::apiResource('po-customers', PoCustomerController::class)
        ->parameters(['po-customers' => 'poCustomer']);
    Route::put('po-customers/{poCustomer}/customer-po-number', [PoCustomerController::class, 'updateCustomerPoNumber']);

    Route::get('delivery-plans', [DeliveryPlanController::class, 'index']);
    Route::get('delivery-plans/{deliveryPlan}', [DeliveryPlanController::class, 'show'])->whereNumber('deliveryPlan');
    Route::get('po-customers/{poCustomer}/delivery-plans', [PoCustomerDeliveryPlanController::class, 'index']);
    Route::get('po-customers/{poCustomer}/delivery-lcr-options', [PoCustomerDeliveryPlanController::class, 'lcrOptions']);
    Route::post('po-customers/{poCustomer}/delivery-plans', [PoCustomerDeliveryPlanController::class, 'store']);
    Route::put('delivery-plans/{deliveryPlan}', [DeliveryPlanController::class, 'update'])->whereNumber('deliveryPlan');
    Route::delete('delivery-plans/{deliveryPlan}', [DeliveryPlanController::class, 'destroy'])->whereNumber('deliveryPlan');
    Route::put('delivery-plans/{deliveryPlan}/delivery-orders', [DeliveryPlanDeliveryOrderController::class, 'sync'])->whereNumber('deliveryPlan');
    Route::get('delivery-plans/{deliveryPlan}/schedule', [DeliveryPlanScheduleController::class, 'show'])->whereNumber('deliveryPlan');
    Route::post('delivery-plans/{deliveryPlan}/allocation-submission', [DeliveryPlanAllocationSubmissionController::class, 'store'])->whereNumber('deliveryPlan');
    Route::post('delivery-plans/{deliveryPlan}/allocation-submission/withdraw', [DeliveryPlanAllocationSubmissionController::class, 'withdraw'])->whereNumber('deliveryPlan');
    Route::get('delivery-schedules', [DeliveryScheduleController::class, 'index']);
    Route::get('delivery-schedules/delivery-orders/pdf', [DeliveryScheduleController::class, 'pdf']);
    Route::get('delivery-plans/{deliveryPlan}/po-transporter-options', [DeliveryPlanPoTransporterController::class, 'options'])->whereNumber('deliveryPlan');
    Route::patch('delivery-orders/{deliveryOrder}/transport-details', [DeliveryOrderTransportController::class, 'update'])->whereNumber('deliveryOrder');
    Route::post('delivery-orders/{deliveryOrder}/dispatch', [DeliveryOrderDispatchController::class, 'dispatch'])->whereNumber('deliveryOrder');
    Route::post('delivery-orders/{deliveryOrder}/cancel-dispatch', [DeliveryOrderDispatchController::class, 'cancel'])->whereNumber('deliveryOrder');
    Route::get('delivery-orders/{deliveryOrder}/pdf', [DeliveryOrderDispatchController::class, 'pdf'])->whereNumber('deliveryOrder');
    Route::put('delivery-orders/{deliveryOrder}/proof-of-delivery', [ProofOfDeliveryController::class, 'upsert'])->whereNumber('deliveryOrder');
    Route::delete('delivery-orders/{deliveryOrder}/proof-of-delivery', [ProofOfDeliveryController::class, 'destroy'])->whereNumber('deliveryOrder');
    Route::post('delivery-orders/{deliveryOrder}/proof-of-delivery/verify', [ProofOfDeliveryController::class, 'verify'])->whereNumber('deliveryOrder');
    Route::post('delivery-orders/{deliveryOrder}/proof-of-delivery/document', [ProofOfDeliveryDocumentController::class, 'store'])->whereNumber('deliveryOrder');
    Route::get('delivery-orders/{deliveryOrder}/proof-of-delivery/document', [ProofOfDeliveryDocumentController::class, 'show'])->whereNumber('deliveryOrder');

    Route::get('po-transporters', [PoTransporterController::class, 'index']);
    Route::get('po-transporters/{poTransporter}', [PoTransporterController::class, 'show'])->whereNumber('poTransporter');
    Route::get('po-transporters/{poTransporter}/pdf', [PoTransporterController::class, 'pdf'])->whereNumber('poTransporter');
    Route::post('delivery-plans/{deliveryPlan}/po-transporters', [DeliveryPlanPoTransporterController::class, 'store'])->whereNumber('deliveryPlan');
    Route::put('po-transporters/{poTransporter}', [PoTransporterController::class, 'update'])->whereNumber('poTransporter');
    Route::delete('po-transporters/{poTransporter}', [PoTransporterController::class, 'destroy'])->whereNumber('poTransporter');
    Route::post('po-transporters/{poTransporter}/issue', [PoTransporterController::class, 'issue'])->whereNumber('poTransporter');
    Route::post('po-transporters/{poTransporter}/cancel', [PoTransporterController::class, 'cancel'])->whereNumber('poTransporter');
    Route::patch('po-transporters/{poTransporter}/delivery-order-schedule', [PoTransporterController::class, 'updateDeliveryOrderSchedule'])->whereNumber('poTransporter');

    Route::get('review/lcr-sites', [CustomerLcrController::class, 'reviewIndex']);
    Route::get('review/lcr-sites/stats', [CustomerLcrController::class, 'reviewStats']);
    Route::get('review/lcr-sites/{lcrSite}', [CustomerLcrController::class, 'reviewShow']);
    Route::patch('review/lcr-sites/{lcrSite}/decision', [CustomerLcrController::class, 'decide']);
    Route::patch('review/lcr-sites/{lcrSite}/reset-decision', [CustomerLcrController::class, 'resetDecision']);

    Route::get('customer-verifications', [CustomerVerificationController::class, 'reviewIndex']);
    Route::get('customer-verifications/{customer_verification}',               [CustomerVerificationController::class, 'reviewShow'])->whereNumber('customer_verification');
    Route::get('customer-verifications/{customer_verification}/history', [CustomerVerificationController::class, 'reviewHistory'])->whereNumber('customer_verification');
    Route::patch('customer-verifications/{customerVerification}/decision', [CustomerVerificationController::class, 'decision']);
    Route::patch('customer-verifications/{customerVerification}/financial-review', [CustomerVerificationController::class, 'saveFinancialReview']);

    Route::get('customer-verifications/{customer_verification}/document/data-customer', [CustomerVerificationController::class, 'dataCustomerDocument'])->whereNumber('customer_verification');
    Route::get('customer-verifications/{customer_verification}/document/sales-review', [CustomerVerificationController::class, 'salesReviewDocument'])->whereNumber('customer_verification');
    Route::get('customer-verifications/{customer_verification}/document/credit-application', [CustomerVerificationController::class, 'creditApplicationDocument'])->whereNumber('customer_verification');
    Route::get('customer-verifications/{customer_verification}/document/lcr', [CustomerVerificationController::class, 'lcrDocument'])->whereNumber('customer_verification');
    Route::get('customer-verifications/{customer_verification}/document/bulk', [CustomerVerificationController::class, 'bulkDocument'])->whereNumber('customer_verification');

    Route::get('/sales-confirmations', [SalesConfirmationController::class, 'index']);

    Route::get('po-customers/{poCustomer}/sales-confirmation', [SalesConfirmationController::class, 'show']);
    Route::post('po-customers/{poCustomer}/sales-confirmation', [SalesConfirmationController::class, 'submit']);
    Route::post('po-customers/{poCustomer}/sales-confirmation/decision', [SalesConfirmationController::class, 'decide']);
    Route::post('po-customers/{poCustomer}/sales-confirmation/return', [SalesConfirmationController::class, 'returnToMarketing']);
    Route::post('po-customers/{poCustomer}/sales-confirmation/process', [SalesConfirmationController::class, 'process']);

    Route::get('po-customers/{poCustomer}/unblock-context', [PoCustomerUnblockRequestController::class, 'unblockContext']);
    Route::post('po-customers/{poCustomer}/unblock-requests', [PoCustomerUnblockRequestController::class, 'store']);

    Route::post('po-customers/{poCustomer}/closures', [PoCustomerClosureController::class, 'store']);
    Route::get('po-customer-closures', [PoCustomerClosureController::class, 'index']);
    Route::post('po-customer-closures/{closure}/decision', [PoCustomerClosureController::class, 'decide']);

    Route::get('/logs/files', [LogViewerController::class, 'files'])->middleware('throttle:30,1');
    Route::get('/logs', [LogViewerController::class, 'index'])->middleware('throttle:30,1');

    Route::get('activity-logs', [ActivityLogController::class, 'index']);
    Route::get('activity-logs/filter-options', [ActivityLogController::class, 'filterOptions']);
    Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->whereNumber('activityLog');

    Route::get('document-sequences', [DocumentSequenceController::class, 'index']);
    Route::get('document-sequences/filter-options', [DocumentSequenceController::class, 'filterOptions']);

    Route::post('logout', [AuthController::class, 'logout']);
});

Route::get('/customer-onboarding/{token}', [CustomerOnboardingController::class, 'show']);
Route::put('/customer-onboarding/{token}', [CustomerOnboardingController::class, 'update']);
Route::get('/quotation-verifications/public/{token}', [QuotationVerificationController::class, 'showPublic']);
Route::get('/provinces',                       [AddressController::class, 'provinces']);
Route::get('/provinces/{province}',             [AddressController::class, 'showProvince']);
Route::get('/provinces/{province}/regencies',   [AddressController::class, 'regencies']);
Route::get('/regencies/{regency}',              [AddressController::class, 'showRegency']);
Route::get('/regencies/{regency}/districts',    [AddressController::class, 'districts']);
Route::get('/districts/{district}',             [AddressController::class, 'showDistrict']);
Route::get('/districts/{district}/villages',    [AddressController::class, 'villages']);
Route::get('/villages/{village}',               [AddressController::class, 'showVillage']);
Route::get('/captcha', [CaptchaController::class, 'generate'])->middleware('throttle:30,1');

if (app()->environment('local')) {
    Route::get('dev/test-email', [MailTestController::class, 'send']);
}
