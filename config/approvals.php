<?php

return [
    'providers' => [
        \App\Support\Approvals\PoSupplierPendingApproval::class,
        \App\Support\Approvals\QuotationPendingApproval::class,
        \App\Support\Approvals\PricePeriodPendingApproval::class,
        \App\Support\Approvals\TransportMarginPendingApproval::class,
        \App\Support\Approvals\CustomerVerificationPendingApproval::class,
        \App\Support\Approvals\LcrPendingApproval::class,
        \App\Support\Approvals\SalesConfirmationPendingApproval::class,
        \App\Support\Approvals\PoCustomerClosurePendingApproval::class,
        \App\Support\Approvals\StockAllocationPendingWork::class,
        \App\Support\Approvals\PoTransporterPendingWork::class,
    ],

    'sales_confirmation' => [
        'tds_crushed_stone' => ['bm'],
        'tds_polimer'       => ['bm_polimer'],
        'proenergi'         => ['bm_proenergi'],
    ],

    'po_customer_closure' => [
        'tds_crushed_stone' => ['bm'],
        'tds_polimer'       => ['bm_polimer'],
        'proenergi'         => ['bm_proenergi'],
    ],
];
