<?php

namespace Modules\Acme\LegacyImport;

use App\Platform\Import\ImporterRegistry;
use App\Platform\Modules\Module;

class LegacyImportModule extends Module
{
    public function boot(): void
    {
        app(ImporterRegistry::class)->register(app(LegacyImporter::class));
    }
}
