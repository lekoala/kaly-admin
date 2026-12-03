<?php

declare(strict_types=1);

use Demo\Auth\Permission;
use Demo\Auth\ResolveUser;
use Demo\Http\DashboardController;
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
    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'Kaly Admin demo',
            nav: [
                new NavItem('Dashboard', 'admin:dashboard'),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard(Permission::ADMIN_ACCESS, loginRoute: 'login:form'),
        identity: [ResolveUser::class],
    )->routes(static function (Routes $routes): void {
        $routes->get('/', [DashboardController::class, 'index'])->name('dashboard');
    });
};
