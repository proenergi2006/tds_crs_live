<?php

namespace App\Support;

final class CompanyBankAccounts
{
    public static function all(): array
    {
        return collect(config('company_bank_accounts'))
            ->flatMap(fn (array $accounts, string $brand) => array_map(fn (array $account) => [
                'code'           => $account['code'],
                'label'          => "{$account['bank']} {$account['account_number']} a.n. {$account['account_name']}",
                'brand'          => $brand,
                'bank'           => $account['bank'],
                'account_number' => $account['account_number'],
                'account_name'   => $account['account_name'],
            ], $accounts))
            ->values()
            ->all();
    }

    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    public static function find(string $code): ?array
    {
        return collect(self::all())->firstWhere('code', $code);
    }

    public static function reference(string $code): ?array
    {
        $account = self::find($code);

        return $account === null ? null : ['code' => $account['code'], 'label' => $account['label']];
    }
}
