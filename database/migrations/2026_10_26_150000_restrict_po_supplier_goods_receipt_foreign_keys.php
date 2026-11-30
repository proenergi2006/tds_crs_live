<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FOREIGN_KEYS = [
        'goods_receipts' => ['goods_receipts_po_supplier_id_foreign', 'po_supplier_id', 'po_suppliers'],
        'goods_receipt_items' => ['goods_receipt_items_po_supplier_item_id_foreign', 'po_supplier_item_id', 'po_supplier_items'],
        'po_supplier_items' => ['po_supplier_items_po_supplier_id_foreign', 'po_supplier_id', 'po_suppliers'],
    ];

    public function up(): void
    {
        $this->replaceForeignKeys('RESTRICT');
    }

    public function down(): void
    {
        $this->replaceForeignKeys('CASCADE');
    }

    private function replaceForeignKeys(string $onDelete): void
    {
        foreach (self::FOREIGN_KEYS as $table => [$name, $column, $referenced]) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$name}");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} FOREIGN KEY ({$column}) REFERENCES {$referenced}(id) ON DELETE {$onDelete}");
        }
    }
};
