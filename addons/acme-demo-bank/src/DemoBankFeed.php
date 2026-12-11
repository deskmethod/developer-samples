<?php

namespace Modules\Acme\DemoBank;

use App\Platform\Contracts\BankTransactionFeed;
use Carbon\CarbonImmutable;

class DemoBankFeed implements BankTransactionFeed
{
    public function accounts(array $credentials): array
    {
        return ['organization' => 'demo', 'name' => 'Acme Demo', 'accounts' => [
            ['id' => 'main', 'name' => 'Main account', 'iban' => 'FR7630006000011234567890189', 'currency' => 'EUR', 'balance' => 125000],
        ]];
    }

    public function movements(array $credentials, string $account, CarbonImmutable $from, CarbonImmutable $until, int $page, array $ownIbans): array
    {
        $at = CarbonImmutable::parse('2026-12-01T10:00:00Z');

        return ['has_more' => false, 'movements' => [[
            'external_id' => 'demo-1', 'amount' => 4900, 'currency' => 'EUR', 'direction' => 'credit', 'kind' => 'transfer',
            'status' => 'completed', 'label' => 'Jane Doe', 'reference' => 'INV-0001', 'booked_at' => $at, 'bank_updated_at' => $at,
        ]]];
    }
}
