<?php

namespace App\Enums;

enum DocumentType: string
{
    case Quotation = 'qt';
    case SalesOrder = 'so';
    case StockAllocation = 'sa';
    case PoTransporter = 'pot';
    case DeliveryOrder = 'do';
    case DeliveryNote = 'sj';
    case PoSupplier = 'po';
    case GoodsReceipt = 'gr';
    case Invoice = 'inv';

    public function label(): string
    {
        return match ($this) {
            self::Quotation => 'Penawaran',
            self::SalesOrder => 'Sales Order',
            self::StockAllocation => 'Stock Allocation',
            self::PoTransporter => 'PO Transporter',
            self::DeliveryOrder => 'Delivery Order',
            self::DeliveryNote => 'Surat Jalan',
            self::PoSupplier => 'PO Supplier',
            self::GoodsReceipt => 'Goods Receipt',
            self::Invoice => 'Invoice',
        };
    }
}
