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
        app(NavRegistry::class)->registerModule('acme-hello', 'Hello', '/admin/hello', 'Sparkles', permission: 'acme.hello.view');
        app(ClientNav::class)->register('Hello', '/hello');

        Route::middleware(['web', 'auth:staff', 'can:acme.hello.view'])->prefix('admin')->group(function () {
            Route::get('hello', fn () => Inertia::render('module/acme/hello/admin/Index', ['message' => 'Hello, staff']));
        });

        Route::middleware(['web', 'auth:web'])->group(function () {
            Route::get('hello', fn () => Inertia::render('module/acme/hello/client/Index', ['message' => 'Hello, client']));
        });
    }

    public function permissions(): array
    {
        return [['name' => 'acme.hello.view', 'label' => 'View Hello']];
    }
}
