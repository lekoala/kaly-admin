<?php

declare(strict_types=1);

use Admin\Controller\CustomersController;
use Admin\Controller\IndexController;
use Admin\Controller\InvoicesController;
use Admin\Controller\ProductsController;
use Admin\Controller\SettingsController;
use Admin\Controller\TasksController;
use Demo\Auth\Permission;
use Demo\Auth\ResolveUser;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\Module;
use Kaly\Di\Definitions;

/**
 * The application enables the admin here: Kaly never loads modules from vendor/.
 * Admin::mount() always installs identity restoration, CSRF and the guard.
 * Admin actions use Kaly's convention routing; no route table is declared.
 */
return static function (Module $module, Definitions $di): void {
    // Demo-only override, so the acceptance suite can prove a non-default
    // mount (R02). Every URL is generated from the controller/action pair.
    $prefix = $_ENV['DEMO_ADMIN_PREFIX'] ?? Admin::NAMESPACE;

    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'Kaly Admin demo',
            nav: [
                new NavItem('dashboard', 'Dashboard', [IndexController::class, 'index'], icon: 'layout-dashboard'),
                new NavItem(
                    'customers',
                    'Customers',
                    [CustomersController::class, 'index'],
                    icon: 'users',
                    group: 'Records',
                ),
                new NavItem(
                    'products',
                    'Products',
                    [ProductsController::class, 'index'],
                    icon: 'package',
                    group: 'Records',
                ),
                new NavItem(
                    'invoices',
                    'Invoices',
                    [InvoicesController::class, 'index'],
                    icon: 'file-invoice',
                    group: 'Records',
                ),
                new NavItem('tasks', 'Tasks', [TasksController::class, 'index'], icon: 'activity', group: 'Operations'),
                new NavItem(
                    'settings',
                    'Settings',
                    [SettingsController::class, 'index'],
                    icon: 'settings',
                    permission: Permission::SETTINGS_UPDATE,
                    group: 'Operations',
                ),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard(Permission::ADMIN_ACCESS, loginRoute: 'login:form'),
        identity: [ResolveUser::class],
        path: $prefix,
    );
};
