<?php

use App\Platform\Fraud\FraudCheckLine;
use App\Platform\Fraud\FraudCheckRequest;
use App\Platform\Fraud\FraudVerdict;
use Illuminate\Support\Facades\Http;
use Modules\Acme\Fraud\AcmeFraudChecker;

function acmeOrder(): FraudCheckRequest
{
    return new FraudCheckRequest(
        reference: 'test-1', accountId: 1, userId: null, email: 'buyer@example.com', firstName: null, lastName: null,
        companyName: null, phone: null, addressLine1: null, city: null, postalCode: null, state: null, country: 'FR',
        ipAddress: '192.0.2.10', userAgent: null, acceptLanguage: null, currency: 'EUR', subtotal: 1000, tax: 200, total: 1200,
        lines: [new FraudCheckLine('product', 'VPS M', 1000)], promoCode: null, previousOrders: 0,
    );
}

beforeEach(function () {
    $this->installModule();
    Http::preventStrayRequests();
});

test('a medium score asks for a review', function () {
    Http::fake(['api.acme-fraud.test/score' => Http::response(['id' => 'chk-3', 'score' => 45, 'reasons' => ['New e-mail domain.']])]);

    $verdict = (new AcmeFraudChecker)->check(acmeOrder());

    expect($verdict->decision)->toBe(FraudVerdict::REVIEW)
        ->and($verdict->score)->toBe(45.0)
        ->and($verdict->reference)->toBe('chk-3');
    Http::assertSent(fn ($request) => $request['amount'] === 1200 && $request['transaction_id'] === 'test-1');
});

test('a score out of range is clamped', function () {
    Http::fake(['api.acme-fraud.test/score' => Http::response(['id' => 'chk-4', 'score' => 140])]);

    expect((new AcmeFraudChecker)->check(acmeOrder())->score)->toBe(100.0);
});
