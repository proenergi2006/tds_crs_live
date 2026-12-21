<?php

namespace App\Enums;

use App\Models\ApprovalTemplate;
use App\Models\ApprovalTemplateStep;
use App\Models\Cabang;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerContact;
use App\Models\CustomerCreditRequest;
use App\Models\CustomerDocument;
use App\Models\CustomerDocumentType;
use App\Models\CustomerLcr;
use App\Models\CustomerPayment;
use App\Models\CustomerVerification;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\GoodsReceipt;
use App\Models\Invoice;
use App\Models\InvoiceGroup;
use App\Models\InvoicePayment;
use App\Models\JenisProduk;
use App\Models\Personnel;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\PoTransporter;
use App\Models\PricePeriod;
use App\Models\ProductPrice;
use App\Models\Produk;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\SalesConfirmation;
use App\Models\Satuan;
use App\Models\StockAllocation;
use App\Models\Supplier;
use App\Models\Terminal;
use App\Models\TransportArea;
use App\Models\Transporter;
use App\Models\TransportTariff;
use App\Models\Truck;
use App\Models\Ukuran;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Volume;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

enum ActivitySubjectType: string
{
    case User = 'user';
    case Role = 'role';

    case Cabang               = 'cabang';
    case Produk               = 'produk';
    case JenisProduk          = 'jenis_produk';
    case Ukuran               = 'ukuran';
    case Satuan               = 'satuan';
    case Volume               = 'volume';
    case Terminal             = 'terminal';
    case Supplier             = 'supplier';
    case PricePeriod          = 'price_period';
    case ProductPrice         = 'product_price';
    case TransportArea        = 'transport_area';
    case TransportTariff      = 'transport_tariff';
    case ApprovalTemplate     = 'approval_template';
    case ApprovalTemplateStep = 'approval_template_step';
    case CustomerDocumentType = 'customer_document_type';
    case Transporter          = 'transporter';
    case Truck                = 'truck';
    case Personnel            = 'personnel';
    case Vessel               = 'vessel';

    case Customer              = 'customer';
    case CustomerAddress       = 'customer_address';
    case CustomerContact       = 'customer_contact';
    case CustomerPayment       = 'customer_payment';
    case CustomerDocument      = 'customer_document';
    case CustomerLcr           = 'customer_lcr';
    case CustomerCreditRequest = 'customer_credit_request';
    case CustomerVerification  = 'customer_verification';

    case Quotation         = 'quotation';
    case PoCustomer        = 'po_customer';
    case SalesConfirmation = 'sales_confirmation';
    case PoSupplier        = 'po_supplier';
    case GoodsReceipt      = 'goods_receipt';
    case StockAllocation   = 'stock_allocation';
    case DeliveryPlan      = 'delivery_plan';
    case DeliveryOrder     = 'delivery_order';
    case PoTransporter     = 'po_transporter';

    case InvoiceGroup   = 'invoice_group';
    case Invoice        = 'invoice';
    case InvoicePayment = 'invoice_payment';

    public function modelClass(): string
    {
        return match ($this) {
            self::User => User::class,
            self::Role => Role::class,

            self::Cabang               => Cabang::class,
            self::Produk               => Produk::class,
            self::JenisProduk          => JenisProduk::class,
            self::Ukuran               => Ukuran::class,
            self::Satuan               => Satuan::class,
            self::Volume               => Volume::class,
            self::Terminal             => Terminal::class,
            self::Supplier             => Supplier::class,
            self::PricePeriod          => PricePeriod::class,
            self::ProductPrice         => ProductPrice::class,
            self::TransportArea        => TransportArea::class,
            self::TransportTariff      => TransportTariff::class,
            self::ApprovalTemplate     => ApprovalTemplate::class,
            self::ApprovalTemplateStep => ApprovalTemplateStep::class,
            self::CustomerDocumentType => CustomerDocumentType::class,
            self::Transporter          => Transporter::class,
            self::Truck                => Truck::class,
            self::Personnel            => Personnel::class,
            self::Vessel               => Vessel::class,

            self::Customer              => Customer::class,
            self::CustomerAddress       => CustomerAddress::class,
            self::CustomerContact       => CustomerContact::class,
            self::CustomerPayment       => CustomerPayment::class,
            self::CustomerDocument      => CustomerDocument::class,
            self::CustomerLcr           => CustomerLcr::class,
            self::CustomerCreditRequest => CustomerCreditRequest::class,
            self::CustomerVerification  => CustomerVerification::class,

            self::Quotation         => Quotation::class,
            self::PoCustomer        => PoCustomer::class,
            self::SalesConfirmation => SalesConfirmation::class,
            self::PoSupplier        => PoSupplier::class,
            self::GoodsReceipt      => GoodsReceipt::class,
            self::StockAllocation   => StockAllocation::class,
            self::DeliveryPlan      => DeliveryPlan::class,
            self::DeliveryOrder     => DeliveryOrder::class,
            self::PoTransporter     => PoTransporter::class,

            self::InvoiceGroup   => InvoiceGroup::class,
            self::Invoice        => Invoice::class,
            self::InvoicePayment => InvoicePayment::class,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::User => 'Pengguna',
            self::Role => 'Role',

            self::Cabang               => 'Cabang',
            self::Produk               => 'Produk',
            self::JenisProduk          => 'Jenis Produk',
            self::Ukuran               => 'Ukuran',
            self::Satuan               => 'Satuan',
            self::Volume               => 'Volume',
            self::Terminal             => 'Terminal',
            self::Supplier             => 'Supplier',
            self::PricePeriod          => 'Periode Harga',
            self::ProductPrice         => 'Harga Produk',
            self::TransportArea        => 'Wilayah Angkut',
            self::TransportTariff      => 'Tarif Angkut',
            self::ApprovalTemplate     => 'Template Approval',
            self::ApprovalTemplateStep => 'Langkah Template Approval',
            self::CustomerDocumentType => 'Jenis Dokumen Customer',
            self::Transporter          => 'Transporter',
            self::Truck                => 'Truk',
            self::Personnel            => 'Personel',
            self::Vessel               => 'Kapal',

            self::Customer              => 'Customer',
            self::CustomerAddress       => 'Alamat Customer',
            self::CustomerContact       => 'Kontak Customer',
            self::CustomerPayment       => 'Pembayaran Customer',
            self::CustomerDocument      => 'Dokumen Customer',
            self::CustomerLcr           => 'LCR Customer',
            self::CustomerCreditRequest => 'Pengajuan Kredit Customer',
            self::CustomerVerification  => 'Verifikasi Customer',

            self::Quotation         => 'Penawaran',
            self::PoCustomer        => 'PO Customer',
            self::SalesConfirmation => 'Sales Confirmation',
            self::PoSupplier        => 'PO Supplier',
            self::GoodsReceipt      => 'Goods Receipt',
            self::StockAllocation   => 'Alokasi Stok',
            self::DeliveryPlan      => 'Delivery Plan',
            self::DeliveryOrder     => 'Delivery Order',
            self::PoTransporter     => 'PO Transporter',

            self::InvoiceGroup   => 'Kelompok Invoice',
            self::Invoice        => 'Invoice',
            self::InvoicePayment => 'Pembayaran Invoice',
        };
    }

    public static function fromModel(Model $model): self
    {
        foreach (self::cases() as $case) {
            if ($model instanceof ($case->modelClass())) {
                return $case;
            }
        }

        throw new InvalidArgumentException('Model ' . $model::class . ' tidak terdaftar sebagai subjek activity log.');
    }

    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases()
        );
    }
}
