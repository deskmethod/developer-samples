<?php

namespace Modules\Acme\Fraud;

use App\Platform\Contracts\DefinesFraudChecker;
use App\Platform\Fraud\FraudCheckerDefinition;
use App\Platform\Modules\Module;

class AcmeFraudModule extends Module implements DefinesFraudChecker
{
    public static function fraudChecker(): FraudCheckerDefinition
    {
        return new FraudCheckerDefinition('acme/fraud', AcmeFraudChecker::class, 'Acme Fraud', 'Risk score of each client order by Acme Fraud.');
    }
}
