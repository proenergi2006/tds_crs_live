<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEQUENCE_TYPE = 'sj';

    private const ISSUED_PO_STATUSES = ['issued', 'completed'];

    private const UNIQUE_INDEX = 'delivery_orders_delivery_note_number_unique';

    private const REQUIRED_TABLES = [
        'delivery_orders',
        'delivery_plan_items',
        'delivery_plans',
        'po_customers',
        'quotations',
        'cabangs',
        'po_transporter_lines',
        'po_transporters',
        'document_sequences',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $this->assertUpPreconditions();

            Schema::table('delivery_orders', function (Blueprint $table) {
                $table->string('delivery_note_number')->nullable();
                $table->unique('delivery_note_number', self::UNIQUE_INDEX);
            });

            $this->backfillDeliveryNoteNumbers();
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->assertDownPreconditions();

            DB::table('document_sequences')
                ->where('document_type', self::SEQUENCE_TYPE)
                ->where('last_number', 0)
                ->delete();

            Schema::table('delivery_orders', function (Blueprint $table) {
                $table->dropUnique(self::UNIQUE_INDEX);
                $table->dropColumn('delivery_note_number');
            });
        });
    }

    private function backfillDeliveryNoteNumbers(): void
    {
        $orders = $this->ordersNeedingDeliveryNoteNumber();

        $this->assertOrdersCanBeNumbered($orders);

        foreach ($orders as $order) {
            $branchCode = trim((string) $order->branch_code);
            $year = Carbon::parse($order->issued_at)->format('Y');
            $sequence = $this->reserveSequence($branchCode, $year);

            DB::table('delivery_orders')
                ->where('id', $order->id)
                ->update(['delivery_note_number' => sprintf('%s-%04d/%s', $branchCode, $sequence, $year)]);
        }
    }

    private function ordersNeedingDeliveryNoteNumber(): Collection
    {
        return DB::table('delivery_orders as d')
            ->leftJoin('po_transporter_lines as l', 'l.id', '=', 'd.po_transporter_line_id')
            ->leftJoin('po_transporters as t', 't.id', '=', 'l.po_transporter_id')
            ->leftJoin('delivery_plan_items as i', 'i.id', '=', 'd.delivery_plan_item_id')
            ->leftJoin('delivery_plans as p', 'p.id', '=', 'i.delivery_plan_id')
            ->leftJoin('po_customers as c', 'c.id', '=', 'p.po_customer_id')
            ->leftJoin('quotations as q', 'q.id', '=', 'c.quotation_id')
            ->leftJoin('cabangs as b', 'b.id_cabang', '=', 'q.branch_id')
            ->where(fn ($query) => $query
                ->whereNotNull('d.dispatched_at')
                ->orWhereIn('t.status', self::ISSUED_PO_STATUSES))
            ->orderBy('t.issued_at')
            ->orderBy('d.id')
            ->get(['d.id', 'd.number', 't.issued_at', 'b.inisial_cabang as branch_code']);
    }

    private function assertOrdersCanBeNumbered(Collection $orders): void
    {
        $withoutBranchCode = $orders->filter(fn (object $order) => trim((string) $order->branch_code) === '');

        if ($withoutBranchCode->isNotEmpty()) {
            throw new RuntimeException(
                'Cannot backfill delivery_orders.delivery_note_number; cabangs.inisial_cabang is empty for the quotation branch of: '
                . $withoutBranchCode->pluck('number')->implode(', ') . '.'
            );
        }

        $withoutIssueDate = $orders->filter(fn (object $order) => $order->issued_at === null);

        if ($withoutIssueDate->isNotEmpty()) {
            throw new RuntimeException(
                'Cannot backfill delivery_orders.delivery_note_number; po_transporters.issued_at is empty for: '
                . $withoutIssueDate->pluck('number')->implode(', ') . '.'
            );
        }
    }

    private function reserveSequence(string $branchCode, string $year): int
    {
        $key = ['document_type' => self::SEQUENCE_TYPE, 'scope_key' => $branchCode, 'period_key' => $year];

        DB::table('document_sequences')->insertOrIgnore(
            $key + ['last_number' => 0, 'created_at' => now(), 'updated_at' => now()]
        );

        $next = (int) DB::table('document_sequences')->where($key)->lockForUpdate()->value('last_number') + 1;

        DB::table('document_sequences')->where($key)->update(['last_number' => $next, 'updated_at' => now()]);

        return $next;
    }

    private function assertUpPreconditions(): void
    {
        $this->assertTablesExist();

        if (Schema::hasColumn('delivery_orders', 'delivery_note_number')) {
            throw new RuntimeException('Column delivery_orders.delivery_note_number already exists.');
        }
    }

    private function assertDownPreconditions(): void
    {
        $this->assertTablesExist();

        if (! Schema::hasColumn('delivery_orders', 'delivery_note_number')) {
            throw new RuntimeException('Column delivery_orders.delivery_note_number does not exist.');
        }

        $numbered = DB::table('delivery_orders')->whereNotNull('delivery_note_number')->count();

        if ($numbered > 0) {
            throw new RuntimeException(
                "Cannot drop delivery_orders.delivery_note_number; {$numbered} rows have a delivery note number."
            );
        }
    }

    private function assertTablesExist(): void
    {
        foreach (self::REQUIRED_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }
    }
};
