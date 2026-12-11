<?php

namespace Modules\Acme\Fraud;

use App\Platform\Contracts\FraudChecker;
use App\Platform\Fraud\FraudCheckRequest;
use App\Platform\Fraud\FraudVerdict;
use App\Platform\Http\RemoteHttp;
use App\Platform\Modules\Settings\ModuleSettings;
use RuntimeException;

class AcmeFraudChecker implements FraudChecker
{
    public function identifier(): string
    {
        return 'acme/fraud';
    }

    public function check(FraudCheckRequest $request): FraudVerdict
    {
        // The scope prefix `fraud` (the module folder name) files the call in the module call log.
        $response = app(RemoteHttp::class)->request('fraud:score')
            ->baseUrl('https://api.acme-fraud.test')
            ->withToken(ModuleSettings::of('acme/fraud')->string('api_key'))
            ->connectTimeout(3)->timeout(5) // the client is waiting
            ->post('score', [
                'transaction_id' => $request->reference, 'email' => $request->email, 'ip' => $request->ipAddress,
                'country' => $request->country, 'amount' => $request->total, 'currency' => $request->currency,
            ]);
        if ($response->failed() || ! is_numeric($response->json('score'))) {
            throw new RuntimeException('Acme Fraud answered HTTP '.$response->status().'.');
        }
        $score = max(0, min(100, (float) $response->json('score'))); // 0 safe … 100 fraud
        $reasons = array_values(array_filter((array) $response->json('reasons'), 'is_string'));
        $id = (string) $response->json('id');

        return match (true) {
            $score >= 80 => FraudVerdict::reject($score, $reasons, reference: $id),
            $score >= 30 => FraudVerdict::review($score, $reasons, reference: $id),
            default => FraudVerdict::approve($score, $reasons, reference: $id),
        };
    }
}
