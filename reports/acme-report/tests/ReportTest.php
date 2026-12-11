<?php

use App\Domain\Billing\Models\Order;
use App\Domain\Insights\Reports\ReportRegistry;
use Modules\Acme\Report\OrdersByStatusReport;

beforeEach(function () {
    $this->installModule();
});

test('the report is in the catalogue', function () {
    expect(app(ReportRegistry::class)->has('acme-orders-by-status'))->toBeTrue();
});

test('orders are counted per status and currency', function () {
    $account = $this->account();
    foreach ([['active', 1200], ['active', 800], ['pending', 500]] as [$status, $total]) {
        Order::query()->forceCreate(['account_id' => $account->id, 'status' => $status, 'currency' => 'EUR', 'total_amount' => $total]);
    }

    $result = app(OrdersByStatusReport::class)->run(['from' => now()->subDay()->toDateString(), 'to' => now()->toDateString()]);

    expect($result->rows)->toBe([
        ['status' => 'active', 'currency' => 'EUR', 'orders' => 2, 'total' => 2000],
        ['status' => 'pending', 'currency' => 'EUR', 'orders' => 1, 'total' => 500],
    ]);
});

test('staff open the report and download it as CSV', function () {
    $staff = $this->staff();

    $this->actingAsStaff($staff)->get('/admin/reports/acme-orders-by-status')->assertOk();
    $this->actingAsStaff($staff)->get('/admin/reports/acme-orders-by-status/export')
        ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});
