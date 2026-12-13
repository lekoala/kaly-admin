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
use Demo\I18n\Nav;
use Demo\I18n\PreferredLocale;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\ModuleConfig;
use Kaly\Di\Definitions;

/**
 * The application enables the admin here: Kaly never loads modules from vendor/.
 * Admin::mount() always installs identity restoration, CSRF and the guard.
 * Admin actions use Kaly's convention routing; no route table is declared.
 */
return static function (ModuleConfig $module, Definitions $di): void {
    // Demo-only override, so the acceptance suite can prove a non-default
    // mount (R02). Every URL is generated from the controller/action pair.
    $prefix = $_ENV['DEMO_ADMIN_PREFIX'] ?? Admin::NAMESPACE;

    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'Kaly Admin demo',
            nav: [
                new NavItem('dashboard', Nav::Dashboard, [IndexController::class, 'index'], icon: 'layout-dashboard'),
                new NavItem(
                    'customers',
                    Nav::Customers,
                    [CustomersController::class, 'index'],
                    icon: 'users',
                    group: Nav::Records,
                ),
                new NavItem(
                    'products',
                    Nav::Products,
                    [ProductsController::class, 'index'],
                    icon: 'package',
                    group: Nav::Records,
                ),
                new NavItem(
                    'invoices',
                    Nav::Invoices,
                    [InvoicesController::class, 'index'],
                    icon: 'file-invoice',
                    group: Nav::Records,
                ),
                new NavItem(
                    'tasks',
                    Nav::Tasks,
                    [TasksController::class, 'index'],
                    icon: 'activity',
                    group: Nav::Operations,
                ),
                new NavItem(
                    'settings',
                    Nav::Settings,
                    [SettingsController::class, 'index'],
                    icon: 'settings',
                    permission: Permission::SettingsUpdate,
                    group: Nav::Operations,
                ),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard(Permission::AdminAccess, loginRoute: 'login:form'),
        identity: [ResolveUser::class, PreferredLocale::class],
        path: $prefix,
    );
};
