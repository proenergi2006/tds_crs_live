<?php

namespace App\Enums;

enum StockMovementType: string
{
    case GoodsReceipt = 'goods_receipt';
    case GoodsReceiptReversal = 'goods_receipt_reversal';
    case Allocation = 'allocation';
    case AllocationRelease = 'allocation_release';
    case GoodsIssue = 'goods_issue';
    case GoodsIssueReversal = 'goods_issue_reversal';
    case Delivery = 'delivery';
    case Shrinkage = 'shrinkage';
    case Rejection = 'rejection';
    case ReturnToStock = 'return_to_stock';
    case Rework = 'rework';
    case ReclassifyOut = 'reclassify_out';
    case ReclassifyIn = 'reclassify_in';
    case WriteOff = 'write_off';

    public function label(): string
    {
        return match ($this) {
            self::GoodsReceipt => 'Penerimaan Barang',
            self::GoodsReceiptReversal => 'Pembatalan Penerimaan',
            self::Allocation => 'Alokasi',
            self::AllocationRelease => 'Pelepasan Alokasi',
            self::GoodsIssue => 'Pengeluaran Barang',
            self::GoodsIssueReversal => 'Pembatalan Pengeluaran Barang',
            self::Delivery => 'Pengiriman',
            self::Shrinkage => 'Susut',
            self::Rejection => 'Penolakan',
            self::ReturnToStock => 'Kembali ke Stok',
            self::Rework => 'Pengolahan Ulang',
            self::ReclassifyOut => 'Reklasifikasi Keluar',
            self::ReclassifyIn => 'Reklasifikasi Masuk',
            self::WriteOff => 'Penghapusan Stok',
        };
    }
}
