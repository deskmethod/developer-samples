<?php

namespace Modules\Acme\Hotp;

use App\Platform\Auth\TwoFactor\TwoFactorProviderRegistry;
use App\Platform\Modules\Module;

/**
 * Adds OATH HOTP hardware tokens as a second factor for staff and customers.
 * Switch the method on in Configuration → Two-factor authentication.
 */
class HotpModule extends Module
{
    public function boot(): void
    {
        app(TwoFactorProviderRegistry::class)->register(new HotpTwoFactorProvider);
    }
}
