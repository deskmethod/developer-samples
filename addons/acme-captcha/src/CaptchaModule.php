<?php

namespace Modules\Acme\Captcha;

use App\Platform\Modules\Module;
use App\Platform\Security\Captcha\CaptchaDriverRegistry;

/**
 * Adds Acme Captcha to the providers of Configuration → Security, where
 * staff enter its site key and secret key and pick the protected forms.
 */
class CaptchaModule extends Module
{
    public function boot(): void
    {
        app(CaptchaDriverRegistry::class)->register(new AcmeCaptchaDriver);
    }
}
