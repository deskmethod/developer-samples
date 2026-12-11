<?php

namespace Modules\Acme\Report;

use App\Domain\Insights\Reports\ReportRegistry;
use App\Platform\Modules\Module;

class AcmeReportModule extends Module
{
    public function boot(): void
    {
        app(ReportRegistry::class)->register(OrdersByStatusReport::class);
    }
}
