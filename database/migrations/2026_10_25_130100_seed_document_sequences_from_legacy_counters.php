<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERIOD = '2026';

    public function up(): void
    {
        $this->assertBranchCodesUnique();

        $this->seedRows('qt', $this->quotationCounters());
        $this->seedRows('po', $this->supplierPoCounters());
        $this->seedRows('gr', $this->receiveItemCounters());
    }

    public function down(): void
    {
        $this->assertNoAdvancedCounters('qt', $this->quotationCounters());
        $this->assertNoAdvancedCounters('po', $this->supplierPoCounters());
        $this->assertNoAdvancedCounters('gr', $this->receiveItemCounters());

        DB::table('document_sequences')
            ->whereIn('document_type', ['qt', 'po', 'gr'])
            ->where('period_key', self::PERIOD)
            ->delete();
    }

    private function assertBranchCodesUnique(): void
    {
        $duplicates = DB::select(
            "SELECT trim(inisial_cabang) AS code, COUNT(*) AS total FROM cabangs "
            . "WHERE NULLIF(trim(inisial_cabang), '') IS NOT NULL "
            . "GROUP BY trim(inisial_cabang) HAVING COUNT(*) > 1"
        );

        if ($duplicates !== []) {
            $codes = implode(', ', array_map(fn ($row) => "{$row->code} ({$row->total}x)", $duplicates));

            throw new RuntimeException("Cannot seed document_sequences; duplicate cabangs.inisial_cabang: {$codes}");
        }
    }

    private function assertNoAdvancedCounters(string $documentType, array $seededByScopeKey): void
    {
        $advanced = [];

        $rows = DB::table('document_sequences')
            ->where('document_type', $documentType)
            ->where('period_key', self::PERIOD)
            ->get(['scope_key', 'last_number']);

        foreach ($rows as $row) {
            if ($row->last_number > ($seededByScopeKey[$row->scope_key] ?? 0)) {
                $advanced[] = "{$documentType}/{$row->scope_key}={$row->last_number}";
            }
        }

        if ($advanced !== []) {
            throw new RuntimeException('Cannot delete seeded document_sequences; counters already advanced: ' . implode(', ', $advanced));
        }
    }

    private function seedRows(string $documentType, array $lastNumberByScopeKey): void
    {
        $now = now();

        foreach ($lastNumberByScopeKey as $scopeKey => $lastNumber) {
            $exists = DB::table('document_sequences')
                ->where('document_type', $documentType)
                ->where('scope_key', (string) $scopeKey)
                ->where('period_key', self::PERIOD)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('document_sequences')->insert([
                'document_type' => $documentType,
                'scope_key' => (string) $scopeKey,
                'period_key' => self::PERIOD,
                'last_number' => $lastNumber,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function quotationCounters(): array
    {
        $rows = DB::select(
            "SELECT trim(inisial_cabang) AS code, urut_penawaran AS total FROM cabangs "
            . "WHERE NULLIF(trim(inisial_cabang), '') IS NOT NULL AND urut_penawaran > 0"
        );

        return $this->toMap($rows);
    }

    private function supplierPoCounters(): array
    {
        $rows = DB::select(
            "SELECT id_vendor::text AS code, MAX(substring(trim(nomor_po) FROM '^[0-9]+')::integer) AS total FROM vendor_pos "
            . "WHERE trim(nomor_po) ~ '^[0-9]+.*/26$' "
            . "GROUP BY id_vendor"
        );

        return $this->toMap($rows);
    }

    private function receiveItemCounters(): array
    {
        $rows = DB::select(
            "SELECT trim(c.inisial_cabang) AS code, MAX(r.id) AS total FROM receive_items r "
            . "JOIN vendor_pos v ON v.id_po = r.po_id "
            . "JOIN terminals t ON t.id_terminal = v.id_terminal "
            . "JOIN cabangs c ON c.id_cabang = t.id_cabang "
            . "WHERE EXTRACT(YEAR FROM r.received_at) = 2026 "
            . "AND NULLIF(trim(c.inisial_cabang), '') IS NOT NULL "
            . "GROUP BY trim(c.inisial_cabang)"
        );

        return $this->toMap($rows);
    }

    private function toMap(array $rows): array
    {
        $map = [];

        foreach ($rows as $row) {
            $map[$row->code] = (int) $row->total;
        }

        return $map;
    }
};
