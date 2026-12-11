<?php

namespace Modules\Acme\DemoBank;

use App\Platform\Contracts\DefinesBankFeed;
use App\Platform\Modules\Module;

class DemoBankModule extends Module implements DefinesBankFeed
{
    public static function bankFeed(): array
    {
        return ['key' => 'acme-demo', 'name' => 'Acme Demo Bank', 'driver' => DemoBankFeed::class];
    }
}
