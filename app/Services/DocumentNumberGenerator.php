<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\DocumentSequence;
use App\Support\RomanMonth;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class DocumentNumberGenerator
{
    public function next(
        DocumentType $type,
        string $branchCode,
        CarbonInterface $date,
        array $tokens = [],
        ?string $scopeKey = null
    ): string {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('DocumentNumberGenerator::next() must run inside a database transaction.');
        }

        $branchCode = $this->normalizeBranchCode($branchCode);
        $definition = $this->definition($type);
        $periodKey = $this->periodKey($definition, $date);
        $number = $this->reserveNumber($type, $scopeKey ?? $branchCode, $periodKey);

        return $this->render($definition['pattern'], $this->replacements($branchCode, $date, $tokens), $number);
    }

    public function preview(
        DocumentType $type,
        string $branchCode,
        ?CarbonInterface $date,
        array $tokens = []
    ): string {
        $branchCode = $this->normalizeBranchCode($branchCode);
        $definition = $this->definition($type);

        return $this->render($definition['pattern'], $this->replacements($branchCode, $date, $tokens), null);
    }

    private function definition(DocumentType $type): array
    {
        $definition = config("document_numbers.types.{$type->value}");

        if (! is_array($definition) || empty($definition['pattern'])) {
            throw new LogicException("Document number pattern is not configured for type {$type->value}.");
        }

        return $definition;
    }

    private function periodKey(array $definition, CarbonInterface $date): string
    {
        $reset = $definition['reset'] ?? null;

        if ($reset === 'yearly') {
            return $date->format('Y');
        }

        throw new LogicException('Unsupported document number reset rule: ' . (string) $reset . '.');
    }

    private function normalizeBranchCode(string $branchCode): string
    {
        $branchCode = trim($branchCode);

        if ($branchCode === '') {
            throw new InvalidArgumentException('Branch code is required to build a document number.');
        }

        return $branchCode;
    }

    private function reserveNumber(DocumentType $type, string $scopeKey, string $periodKey): int
    {
        DocumentSequence::query()->insertOrIgnore([
            'document_type' => $type->value,
            'scope_key' => $scopeKey,
            'period_key' => $periodKey,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DocumentSequence::query()
            ->where('document_type', $type->value)
            ->where('scope_key', $scopeKey)
            ->where('period_key', $periodKey)
            ->lockForUpdate()
            ->firstOrFail();

        $next = $sequence->last_number + 1;
        $sequence->update(['last_number' => $next]);

        return $next;
    }

    private function replacements(string $branchCode, ?CarbonInterface $date, array $tokens): array
    {
        $replacements = [
            '{BRANCH_CODE}' => $branchCode,
            '{ROMAN_MONTH}' => $date === null ? 'XX' : RomanMonth::of($date->month),
            '{YYYY}' => $date === null ? 'XXXX' : $date->format('Y'),
        ];

        foreach ($tokens as $name => $value) {
            $replacements['{' . $name . '}'] = $value;
        }

        return $replacements;
    }

    private function render(string $pattern, array $replacements, ?int $number): string
    {
        $this->assertTokensProvided($pattern, $replacements);

        return preg_replace_callback(
            '/\{SEQ:(\d+)\}/',
            fn (array $match): string => $number === null
                ? str_repeat('X', (int) $match[1])
                : str_pad((string) $number, (int) $match[1], '0', STR_PAD_LEFT),
            strtr($pattern, $replacements)
        );
    }

    private function assertTokensProvided(string $pattern, array $replacements): void
    {
        preg_match_all('/\{[A-Z_]+\}/', $pattern, $matches);
        $missing = array_diff($matches[0], array_keys($replacements));

        if ($missing !== []) {
            throw new LogicException('Missing document number tokens: ' . implode(', ', $missing) . '.');
        }
    }
}
