<?php

namespace Modules\Acme\Hello;

use App\Platform\Modules\Module;
use App\Platform\Ui\ClientNav;
use App\Platform\Ui\NavRegistry;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class HelloModule extends Module
{
    public function boot(): void
    {
        app(NavRegistry::class)->registerModule('acme-hello', 'Hello', '/admin/x/acme/hello', 'Sparkles', permission: 'acme.hello.view');
        app(ClientNav::class)->register('Hello', '/x/acme/hello');

        $this->adminRoutes(function () {
            Route::get('/', fn () => Inertia::render('module/acme/hello/admin/Index', ['message' => 'Hello, staff']))
                ->middleware('can:acme.hello.view');
        });

        $this->clientRoutes(function () {
            Route::get('/', fn () => Inertia::render('module/acme/hello/client/Index', ['message' => 'Hello, client']));
        });
    }

    public function permissions(): array
    {
        return [['name' => 'acme.hello.view', 'label' => 'View Hello']];
    }
}
