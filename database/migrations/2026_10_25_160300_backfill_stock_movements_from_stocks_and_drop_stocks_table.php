<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REFERENCE_TYPE = 'goods_receipt_item';

    private const MOVEMENT_TYPE = 'goods_receipt';

    private const STATE_ON_HAND = 'on_hand';

    public function up(): void
    {
        $this->assertUpPreconditions();

        $now = now();

        foreach (DB::table('stocks')->orderBy('id')->get() as $stock) {
            $item = $this->resolveReceiptItem($stock);

            DB::table('stock_movements')->insert([
                'product_id' => $stock->produk_id,
                'supplier_id' => $item->supplier_id,
                'movement_type' => self::MOVEMENT_TYPE,
                'from_state' => null,
                'to_state' => self::STATE_ON_HAND,
                'volume' => $stock->volume,
                'reference_type' => self::REFERENCE_TYPE,
                'reference_id' => $item->id,
                'moved_at' => $item->received_at,
                'notes' => null,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->assertBackfillMatchesStocks();

        Schema::drop('stocks');
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_produk_id');
            $table->unsignedBigInteger('receive_item_id');
            $table->unsignedBigInteger('produk_id');
            $table->decimal('volume', 22, 4);
            $table->decimal('harga_tebus', 22, 4);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('po_produk_id')->references('id')->on('po_supplier_items')->cascadeOnDelete();
            $table->foreign('receive_item_id')->references('id')->on('goods_receipts')->cascadeOnDelete();
            $table->foreign('produk_id')->references('id_produk')->on('produks')->restrictOnDelete();
        });

        DB::statement(
            'INSERT INTO stocks (po_produk_id, receive_item_id, produk_id, volume, harga_tebus, created_at, updated_at) '
            . 'SELECT i.po_supplier_item_id, i.goods_receipt_id, m.product_id, m.volume, i.unit_price, m.created_at, m.updated_at '
            . 'FROM stock_movements m JOIN goods_receipt_items i ON i.id = m.reference_id '
            . 'WHERE m.reference_type = ? AND m.movement_type = ? ORDER BY m.id',
            [self::REFERENCE_TYPE, self::MOVEMENT_TYPE]
        );

        DB::table('stock_movements')
            ->where('reference_type', self::REFERENCE_TYPE)
            ->where('movement_type', self::MOVEMENT_TYPE)
            ->delete();
    }

    private function assertUpPreconditions(): void
    {
        foreach (['stocks', 'stock_movements', 'goods_receipts', 'goods_receipt_items', 'po_suppliers', 'po_supplier_items', 'produks'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        $deleted = DB::selectOne('SELECT COUNT(*) AS total FROM stocks WHERE deleted_at IS NOT NULL');

        if ($deleted->total > 0) {
            throw new RuntimeException("Cannot backfill stock_movements; {$deleted->total} stocks rows are soft-deleted.");
        }

        $incoming = DB::selectOne("SELECT COUNT(*) AS total FROM pg_constraint WHERE contype = 'f' AND confrelid = to_regclass('stocks')");

        if ($incoming->total > 0) {
            throw new RuntimeException("Cannot drop stocks; {$incoming->total} foreign keys still reference it.");
        }

        $existing = DB::table('stock_movements')
            ->where('movement_type', self::MOVEMENT_TYPE)
            ->where('reference_type', self::REFERENCE_TYPE)
            ->count();

        if ($existing > 0) {
            throw new RuntimeException("Cannot backfill stock_movements; {$existing} goods_receipt movements already exist.");
        }
    }

    private function assertDownPreconditions(): void
    {
        if (Schema::hasTable('stocks')) {
            throw new RuntimeException('Table stocks already exists.');
        }

        foreach (['stock_movements', 'goods_receipts', 'goods_receipt_items', 'po_supplier_items'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        $others = DB::table('stock_movements')
            ->where(function ($query) {
                $query->where('movement_type', '<>', self::MOVEMENT_TYPE)
                    ->orWhere('reference_type', '<>', self::REFERENCE_TYPE)
                    ->orWhere('to_state', '<>', self::STATE_ON_HAND)
                    ->orWhereNotNull('from_state');
            })
            ->count();

        if ($others > 0) {
            throw new RuntimeException("Cannot restore stocks; stock_movements holds {$others} movements that are not lots from goods receipts.");
        }

        $unmatched = DB::selectOne(
            'SELECT COUNT(*) AS total FROM stock_movements m WHERE NOT EXISTS (SELECT 1 FROM goods_receipt_items i WHERE i.id = m.reference_id)'
        );

        if ($unmatched->total > 0) {
            throw new RuntimeException("Cannot restore stocks; {$unmatched->total} movements reference a missing goods receipt item.");
        }
    }

    private function resolveReceiptItem(object $stock): object
    {
        $items = DB::table('goods_receipt_items as i')
            ->join('goods_receipts as g', 'g.id', '=', 'i.goods_receipt_id')
            ->join('po_suppliers as p', 'p.id', '=', 'g.po_supplier_id')
            ->where('i.goods_receipt_id', $stock->receive_item_id)
            ->where('i.po_supplier_item_id', $stock->po_produk_id)
            ->get(['i.id', 'i.product_id', 'p.supplier_id', 'g.received_at']);

        if ($items->count() !== 1) {
            $rawMatches = DB::table('goods_receipt_items')
                ->where('goods_receipt_id', $stock->receive_item_id)
                ->where('po_supplier_item_id', $stock->po_produk_id)
                ->count();

            if ($rawMatches === 0) {
                throw new RuntimeException("Cannot backfill stock_movements; stocks.id {$stock->id} matches no goods receipt item.");
            }

            if ($rawMatches === 1) {
                throw new RuntimeException("Cannot backfill stock_movements; stocks.id {$stock->id} matches a goods receipt item but its goods receipt or PO supplier row is missing.");
            }

            throw new RuntimeException("Cannot backfill stock_movements; stocks.id {$stock->id} matches {$rawMatches} goods receipt items.");
        }

        $item = $items->first();

        if ((int) $item->product_id !== (int) $stock->produk_id) {
            throw new RuntimeException("Cannot backfill stock_movements; stocks.id {$stock->id} product differs from goods receipt item {$item->id}.");
        }

        return $item;
    }

    private function assertBackfillMatchesStocks(): void
    {
        $stocks = DB::selectOne('SELECT COUNT(*) AS total, COALESCE(SUM(volume), 0) AS volume FROM stocks');
        $movements = DB::selectOne(
            'SELECT COUNT(*) AS total, COALESCE(SUM(volume), 0) AS volume FROM stock_movements WHERE movement_type = ? AND reference_type = ?',
            [self::MOVEMENT_TYPE, self::REFERENCE_TYPE]
        );

        $sameVolume = DB::selectOne(
            'SELECT (SELECT COALESCE(SUM(volume), 0) FROM stocks) = '
            . '(SELECT COALESCE(SUM(volume), 0) FROM stock_movements WHERE movement_type = ? AND reference_type = ?) AS same',
            [self::MOVEMENT_TYPE, self::REFERENCE_TYPE]
        )->same;

        if ((int) $stocks->total !== (int) $movements->total || ! $sameVolume) {
            throw new RuntimeException(
                "Backfill mismatch; stocks {$stocks->total} rows / {$stocks->volume}, stock_movements {$movements->total} rows / {$movements->volume}."
            );
        }
    }
};
