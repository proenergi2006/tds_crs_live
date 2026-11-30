<?php

namespace App\Enums;

enum ActivityEvent: string
{
    case QuotationCreated        = 'quotation.created';
    case QuotationUpdated        = 'quotation.updated';
    case QuotationDetailsUpdated = 'quotation.details_updated';
    case QuotationDeleted        = 'quotation.deleted';
    case QuotationSubmitted      = 'quotation.submitted';
    case QuotationApproved       = 'quotation.approved';
    case QuotationRejected       = 'quotation.rejected';
    case QuotationReopened       = 'quotation.reopened';

    case PoCustomerCreated          = 'po_customer.created';
    case PoCustomerUpdated          = 'po_customer.updated';
    case PoCustomerDeleted          = 'po_customer.deleted';
    case PoCustomerNumberUpdated    = 'po_customer.customer_po_number_updated';
    case PoCustomerScProcessed      = 'po_customer.sc_processed';
    case PoCustomerUnblockRequested = 'po_customer.unblock_requested';
    case PoCustomerClosureRequested = 'po_customer.closure_requested';
    case PoCustomerClosureApproved  = 'po_customer.closure_approved';
    case PoCustomerClosureRejected  = 'po_customer.closure_rejected';

    case SalesConfirmationSaved                = 'sales_confirmation.saved';
    case SalesConfirmationApproved             = 'sales_confirmation.approved';
    case SalesConfirmationRejected             = 'sales_confirmation.rejected';
    case SalesConfirmationReturnedToMarketing  = 'sales_confirmation.returned_to_marketing';

    case PoSupplierCreated    = 'po_supplier.created';
    case PoSupplierUpdated    = 'po_supplier.updated';
    case PoSupplierDeleted    = 'po_supplier.deleted';
    case PoSupplierSubmitted  = 'po_supplier.submitted';
    case PoSupplierApproved   = 'po_supplier.approved';
    case PoSupplierRejected   = 'po_supplier.rejected';
    case PoSupplierItemClosed = 'po_supplier.item_closed';

    case GoodsReceiptCreated   = 'goods_receipt.created';
    case GoodsReceiptCancelled = 'goods_receipt.cancelled';

    case StockAllocationCreated   = 'stock_allocation.created';
    case StockAllocationUpdated   = 'stock_allocation.updated';
    case StockAllocationCompleted = 'stock_allocation.completed';
    case StockAllocationCancelled = 'stock_allocation.cancelled';

    case DeliveryPlanCreated = 'delivery_plan.created';
    case DeliveryPlanUpdated = 'delivery_plan.updated';
    case DeliveryPlanDeleted = 'delivery_plan.deleted';

    case DeliveryOrderDispatched                 = 'delivery_order.dispatched';
    case DeliveryOrderDispatchCancelled          = 'delivery_order.dispatch_cancelled';
    case DeliveryOrderTransportDetailsUpdated    = 'delivery_order.transport_details_updated';

    case PoTransporterCreated   = 'po_transporter.created';
    case PoTransporterUpdated   = 'po_transporter.updated';
    case PoTransporterIssued    = 'po_transporter.issued';
    case PoTransporterCancelled = 'po_transporter.cancelled';
    case PoTransporterDeleted   = 'po_transporter.deleted';

    case ProofOfDeliveryRecorded       = 'proof_of_delivery.recorded';
    case ProofOfDeliveryVerified       = 'proof_of_delivery.verified';
    case ProofOfDeliveryDiscarded      = 'proof_of_delivery.discarded';
    case ProofOfDeliveryDocumentStored = 'proof_of_delivery.document_stored';

    case AuthLogin                = 'auth.login';
    case AuthLoginFailed          = 'auth.login_failed';
    case AuthLogout               = 'auth.logout';
    case AuthTwoFactorVerified    = 'auth.two_factor_verified';
    case AuthImpersonationStarted = 'auth.impersonation_started';
    case AuthImpersonationEnded   = 'auth.impersonation_ended';

    case RecordCreated  = 'created';
    case RecordUpdated  = 'updated';
    case RecordDeleted  = 'deleted';
    case RecordRestored = 'restored';

    case AccessUserRolesChanged       = 'access.user_roles_changed';
    case AccessRolePermissionsChanged = 'access.role_permissions_changed';
    case AccessPermissionCreated      = 'access.permission_created';
    case AccessPermissionUpdated      = 'access.permission_updated';
    case AccessPermissionDeleted      = 'access.permission_deleted';

    case PricePeriodPricesConfirmed = 'price_period.prices_confirmed';

    public function logName(): string
    {
        return match ($this) {
            self::QuotationCreated,
            self::QuotationUpdated,
            self::QuotationDetailsUpdated,
            self::QuotationDeleted,
            self::PoCustomerCreated,
            self::PoCustomerUpdated,
            self::PoCustomerDeleted,
            self::PoCustomerNumberUpdated,
            self::SalesConfirmationSaved,
            self::PoSupplierCreated,
            self::PoSupplierUpdated,
            self::PoSupplierDeleted,
            self::GoodsReceiptCreated,
            self::StockAllocationCreated,
            self::StockAllocationUpdated,
            self::DeliveryPlanCreated,
            self::DeliveryPlanUpdated,
            self::DeliveryPlanDeleted,
            self::DeliveryOrderTransportDetailsUpdated,
            self::PoTransporterCreated,
            self::PoTransporterUpdated,
            self::PoTransporterDeleted,
            self::ProofOfDeliveryDocumentStored,
            self::RecordCreated,
            self::RecordUpdated,
            self::RecordDeleted,
            self::RecordRestored,
            self::AccessUserRolesChanged,
            self::AccessRolePermissionsChanged,
            self::AccessPermissionCreated,
            self::AccessPermissionUpdated,
            self::AccessPermissionDeleted,
            self::PricePeriodPricesConfirmed => 'change',

            self::QuotationSubmitted,
            self::QuotationApproved,
            self::QuotationRejected,
            self::QuotationReopened,
            self::PoCustomerScProcessed,
            self::PoCustomerUnblockRequested,
            self::PoCustomerClosureRequested,
            self::PoCustomerClosureApproved,
            self::PoCustomerClosureRejected,
            self::SalesConfirmationApproved,
            self::SalesConfirmationRejected,
            self::SalesConfirmationReturnedToMarketing,
            self::PoSupplierSubmitted,
            self::PoSupplierApproved,
            self::PoSupplierRejected,
            self::PoSupplierItemClosed,
            self::GoodsReceiptCancelled,
            self::StockAllocationCompleted,
            self::StockAllocationCancelled,
            self::DeliveryOrderDispatched,
            self::DeliveryOrderDispatchCancelled,
            self::PoTransporterIssued,
            self::PoTransporterCancelled,
            self::ProofOfDeliveryRecorded,
            self::ProofOfDeliveryVerified,
            self::ProofOfDeliveryDiscarded => 'transition',

            self::AuthLogin,
            self::AuthLoginFailed,
            self::AuthLogout,
            self::AuthTwoFactorVerified,
            self::AuthImpersonationStarted,
            self::AuthImpersonationEnded => 'auth',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::QuotationCreated        => 'Membuat penawaran',
            self::QuotationUpdated        => 'Mengubah penawaran',
            self::QuotationDetailsUpdated => 'Mengubah detail non-komersial penawaran',
            self::QuotationDeleted        => 'Menghapus penawaran',
            self::QuotationSubmitted      => 'Mengajukan approval penawaran',
            self::QuotationApproved       => 'Menyetujui penawaran',
            self::QuotationRejected       => 'Menolak penawaran',
            self::QuotationReopened       => 'Mengembalikan penawaran ke Draft',

            self::PoCustomerCreated          => 'Membuat PO Customer',
            self::PoCustomerUpdated          => 'Mengubah PO Customer',
            self::PoCustomerDeleted          => 'Menghapus PO Customer',
            self::PoCustomerNumberUpdated    => 'Mengubah nomor PO customer',
            self::PoCustomerScProcessed      => 'Memproses PO Customer ke Sales Confirmation',
            self::PoCustomerUnblockRequested => 'Mengajukan permintaan unblock PO Customer',
            self::PoCustomerClosureRequested => 'Mengajukan penutupan PO Customer',
            self::PoCustomerClosureApproved  => 'Menyetujui penutupan PO Customer',
            self::PoCustomerClosureRejected  => 'Menolak penutupan PO Customer',

            self::SalesConfirmationSaved               => 'Menyimpan Sales Confirmation',
            self::SalesConfirmationApproved            => 'Menyetujui Sales Confirmation',
            self::SalesConfirmationRejected            => 'Menolak Sales Confirmation',
            self::SalesConfirmationReturnedToMarketing => 'Mengembalikan PO Customer ke Marketing',

            self::PoSupplierCreated    => 'Membuat PO Supplier',
            self::PoSupplierUpdated    => 'Mengubah PO Supplier',
            self::PoSupplierDeleted    => 'Menghapus PO Supplier',
            self::PoSupplierSubmitted  => 'Mengajukan approval PO Supplier',
            self::PoSupplierApproved   => 'Menyetujui PO Supplier',
            self::PoSupplierRejected   => 'Menolak PO Supplier',
            self::PoSupplierItemClosed => 'Menutup item PO Supplier',

            self::GoodsReceiptCreated   => 'Membuat Goods Receipt',
            self::GoodsReceiptCancelled => 'Membatalkan Goods Receipt',

            self::StockAllocationCreated   => 'Membuat alokasi stok',
            self::StockAllocationUpdated   => 'Mengubah alokasi stok',
            self::StockAllocationCompleted => 'Menyelesaikan alokasi stok',
            self::StockAllocationCancelled => 'Membatalkan alokasi stok',

            self::DeliveryPlanCreated => 'Membuat Delivery Plan',
            self::DeliveryPlanUpdated => 'Mengubah Delivery Plan',
            self::DeliveryPlanDeleted => 'Menghapus Delivery Plan',

            self::DeliveryOrderDispatched              => 'Mengirim (dispatch) Delivery Order',
            self::DeliveryOrderDispatchCancelled       => 'Membatalkan dispatch Delivery Order',
            self::DeliveryOrderTransportDetailsUpdated => 'Mengubah detail transportasi Delivery Order',

            self::PoTransporterCreated   => 'Membuat PO Transporter',
            self::PoTransporterUpdated   => 'Mengubah PO Transporter',
            self::PoTransporterIssued    => 'Menerbitkan PO Transporter',
            self::PoTransporterCancelled => 'Membatalkan PO Transporter',
            self::PoTransporterDeleted   => 'Menghapus PO Transporter',

            self::ProofOfDeliveryRecorded       => 'Mencatat bukti pengiriman',
            self::ProofOfDeliveryVerified       => 'Memverifikasi bukti pengiriman',
            self::ProofOfDeliveryDiscarded      => 'Membuang bukti pengiriman',
            self::ProofOfDeliveryDocumentStored => 'Mengunggah dokumen bukti pengiriman',

            self::AuthLogin                => 'Login berhasil',
            self::AuthLoginFailed          => 'Login gagal',
            self::AuthLogout               => 'Logout',
            self::AuthTwoFactorVerified    => 'Verifikasi 2FA berhasil',
            self::AuthImpersonationStarted => 'Memulai impersonasi user',
            self::AuthImpersonationEnded   => 'Mengakhiri impersonasi user',

            self::RecordCreated  => 'Menambah',
            self::RecordUpdated  => 'Mengubah',
            self::RecordDeleted  => 'Menghapus',
            self::RecordRestored => 'Memulihkan',

            self::AccessUserRolesChanged       => 'Mengubah role pengguna',
            self::AccessRolePermissionsChanged => 'Mengubah permission role',
            self::AccessPermissionCreated      => 'Menambah permission',
            self::AccessPermissionUpdated      => 'Mengubah permission',
            self::AccessPermissionDeleted      => 'Menghapus permission',

            self::PricePeriodPricesConfirmed => 'Mengonfirmasi harga periode',
        };
    }

    public static function selectable(): array
    {
        return [
            self::RecordCreated,
            self::RecordUpdated,
            self::RecordDeleted,
            self::RecordRestored,
            self::AccessUserRolesChanged,
            self::AccessRolePermissionsChanged,
            self::AccessPermissionCreated,
            self::AccessPermissionUpdated,
            self::AccessPermissionDeleted,
            self::PricePeriodPricesConfirmed,
            self::AuthLogin,
            self::AuthLoginFailed,
            self::AuthLogout,
            self::AuthTwoFactorVerified,
            self::AuthImpersonationStarted,
            self::AuthImpersonationEnded,
        ];
    }
}
