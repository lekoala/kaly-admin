<?php

declare(strict_types=1);

use Demo\Auth\Permission;
use Demo\Auth\ResolveUser;
use Demo\Http\DashboardController;
use Demo\Http\SettingsController;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\Module;
use Kaly\Di\Definitions;
use Kaly\Router\Routes;

/**
 * The application enables the admin here: Kaly never loads modules from vendor/.
 * Admin::mount() always installs identity restoration, CSRF and the guard.
 */
return static function (Module $module, Definitions $di): void {
    // Demo-only override, so the acceptance suite can prove a non-default
    // mount (R02). Route names stay module-qualified; every URL is generated.
    $prefix = $_ENV['DEMO_ADMIN_PREFIX'] ?? Admin::NAMESPACE;

    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'Kaly Admin demo',
            nav: [
                new NavItem('Dashboard', 'admin:dashboard'),
                new NavItem('Settings', 'admin:settings'),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard(Permission::ADMIN_ACCESS, loginRoute: 'login:form'),
        identity: [ResolveUser::class],
        path: $prefix,
    )->routes(static function (Routes $routes): void {
        $routes->get('/', [DashboardController::class, 'index'])->name('dashboard');
        $routes->get('/settings', [SettingsController::class, 'index'])->name('settings');
    });
};
