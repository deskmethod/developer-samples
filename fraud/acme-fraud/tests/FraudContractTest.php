<?php

use App\Platform\Testing\DriverContractSubject;
use App\Platform\Testing\FraudContractSuite;
use Illuminate\Support\Facades\Http;

FraudContractSuite::register(new class implements DriverContractSubject
{
    public function moduleId(): string
    {
        return 'acme/fraud';
    }

    public function fake(string $scenario): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.acme-fraud.test/score' => match ($scenario) {
            'reject' => Http::response(['id' => 'chk-2', 'score' => 92.5, 'reasons' => ['Anonymous proxy.']]),
            'failure' => Http::response(['message' => 'Unavailable'], 503),
            default => Http::response(['id' => 'chk-1', 'score' => 4.2, 'reasons' => []]),
        }]);
    }

    public function credentials(): array
    {
        return ['api_key' => 'contract-api-key'];
    }

    public function notApplicable(): array
    {
        return [];
    }

    public function secrets(): array
    {
        return ['contract-api-key'];
    }
});
