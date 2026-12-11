<?php

namespace Modules\Acme\Report;

use App\Domain\Billing\Models\Order;
use App\Domain\Insights\Reports\AbstractReport;
use App\Domain\Insights\Reports\ReportResult;

class OrdersByStatusReport extends AbstractReport
{
    public function slug(): string
    {
        return 'acme-orders-by-status';
    }

    public function title(): string
    {
        return 'Orders by status';
    }

    public function description(): string
    {
        return 'Number and value of the orders placed over the period, per status and currency.';
    }

    public function category(): string
    {
        return 'billing';
    }

    public function run(array $params): ReportResult
    {
        [$from, $to] = $this->range($params); // `from` and `to` parameters, last 30 days by default

        $rows = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('status, currency, count(*) as orders, sum(total_amount) as total')
            ->groupBy('status', 'currency')
            ->orderBy('status')
            ->toBase()->get()
            ->map(fn (object $row): array => [
                'status' => $row->status, 'currency' => $row->currency, 'orders' => (int) $row->orders, 'total' => (int) $row->total,
            ])
            ->all();

        return new ReportResult(
            columns: [
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'currency', 'label' => 'Currency'],
                ['key' => 'orders', 'label' => 'Orders', 'type' => 'number', 'align' => 'right'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'money', 'align' => 'right', 'currency_key' => 'currency'],
            ],
            rows: $rows,
        );
    }
}
