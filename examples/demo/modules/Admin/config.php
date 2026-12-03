<?php

declare(strict_types=1);

use Demo\Auth\RequireAdmin;
use Demo\Auth\ResolveUser;
use Demo\Http\DashboardController;
use Kaly\Admin\Admin;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\Middleware\CsrfMiddleware;
use Kaly\Core\Module;
use Kaly\Di\Definitions;
use Kaly\Router\Routes;

/**
 * The application enables the admin here: Kaly never loads modules from vendor/.
 *
 * Every route of this module carries identity restoration, CSRF and the
 * application guard (deny by default). This folder must not contain a
 * `templates/` directory: `@admin` belongs to the package.
 */
return static function (Module $module, Definitions $di): void {
    Admin::registerTemplates($di);

    $di->set(
        Shell::class,
        new Shell(
            brand: 'Kaly Admin demo',
            nav: [
                new NavItem('Dashboard', 'admin:dashboard'),
            ],
            logoutRoute: 'login:logout',
        ),
    );

    $module
        ->mount('admin')
        ->withoutConventionRouting()
        ->middleware(ResolveUser::class, CsrfMiddleware::class, RequireAdmin::class)
        ->routes(static function (Routes $routes): void {
            $routes->get('/', [DashboardController::class, 'index'])->name('dashboard');
        });
};
