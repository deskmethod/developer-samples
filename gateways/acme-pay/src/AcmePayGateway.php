<?php

namespace Modules\Acme\Pay;

use App\Domain\Billing\Models\GatewayConnection;
use App\Platform\Contracts\HandlesPaymentReturns;
use App\Platform\Gateways\GatewayConfigField;
use App\Platform\Gateways\GatewayFlow;
use App\Platform\Gateways\PaymentAttempt;
use App\Platform\Gateways\PaymentRail;
use App\Platform\Gateways\PaymentSession;
use App\Platform\Gateways\Support\AbstractGateway;
use App\Platform\Gateways\WebhookResult;
use App\Platform\Http\RemoteHttp;
use Illuminate\Http\Client\PendingRequest;

class AcmePayGateway extends AbstractGateway implements HandlesPaymentReturns
{
    public static function definition(): array
    {
        return [
            'fields' => [
                new GatewayConfigField('api_key', 'password', 'API key', required: true),
                new GatewayConfigField('sandbox', 'checkbox', 'Test mode', default: true),
            ],
            'rails' => [PaymentRail::Card],
            'flow' => GatewayFlow::Redirect,
        ];
    }

    public function initiate(PaymentSession $session): PaymentAttempt
    {
        $key = (string) ($session->options['idempotency_key'] ?? '');
        $payment = $this->api($session->connection)->withHeaders(['Idempotency-Key' => $key])->post('payments', [
            'amount' => $session->amount()->amount,
            'currency' => $session->amount()->currency,
            'return_url' => $session->returnUrl,
            'metadata' => ['operation_key' => $key],
        ])->throw()->json();

        return new PaymentAttempt(reference: $payment['id'], status: 'pending', redirectUrl: $payment['checkout_url']);
    }

    public function confirmReturn(GatewayConnection $connection, string $reference): WebhookResult
    {
        $payment = $this->api($connection)->get("payments/{$reference}")->throw()->json();
        $status = match ($payment['status']) { 'paid' => 'completed', 'failed', 'canceled' => 'failed', default => 'pending' };

        return new WebhookResult($payment['id'], $status, amount: $payment['amount'], currency: $payment['currency']);
    }

    /** Rate limit, circuit breaker and module call log per gateway connection. */
    private function api(GatewayConnection $connection): PendingRequest
    {
        return app(RemoteHttp::class)->request('acme-pay:'.$connection->id)
            ->baseUrl($connection->sandbox ? 'https://sandbox.acme.test/v1' : 'https://api.acme.test/v1')
            ->withToken((string) $connection->credential('api_key'));
    }
}
