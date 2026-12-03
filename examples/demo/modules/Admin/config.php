<?php

declare(strict_types=1);

use Demo\Auth\Permission;
use Demo\Auth\ResolveUser;
use Demo\Http\CustomerController;
use Demo\Http\CustomersController;
use Demo\Http\DashboardController;
use Demo\Http\InvoicesController;
use Demo\Http\ProductController;
use Demo\Http\ProductsController;
use Demo\Http\SettingsController;
use Demo\Http\TasksController;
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
                new NavItem('Customers', 'admin:customers'),
                new NavItem('Products', 'admin:products'),
                new NavItem('Invoices', 'admin:invoices'),
                new NavItem('Tasks', 'admin:tasks'),
                new NavItem('Settings', 'admin:settings', permission: Permission::SETTINGS_UPDATE),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard(Permission::ADMIN_ACCESS, loginRoute: 'login:form'),
        identity: [ResolveUser::class],
        path: $prefix,
    )->routes(static function (Routes $routes): void {
        $routes->get('/', [DashboardController::class, 'index'])->name('dashboard');
        $routes->get('/customers', [CustomersController::class, 'index'])->name('customers');
        $routes->get('/customers/data', [CustomersController::class, 'data'])->name('customers:data');
        $routes->get('/customers/grid', [CustomersController::class, 'grid'])->name('customers:grid');
        $routes->get('/customers/{id}', [CustomerController::class, 'show'])->name('customers:show')->where(
            'id',
            '[A-Za-z0-9-]+',
        );
        $routes->get('/customers/{id}/edit', [CustomerController::class, 'edit'])->name('customers:edit')->where(
            'id',
            '[A-Za-z0-9-]+',
        );
        $routes
            ->post('/customers/{id}', [CustomerController::class, 'update'])
            ->name('customers:update')
            ->where('id', '[A-Za-z0-9-]+');
        $routes->get('/customers/{id}/archive', [CustomerController::class, 'confirmArchive'])->name(
            'customers:archive:confirm',
        )->where('id', '[A-Za-z0-9-]+');
        $routes
            ->post('/customers/{id}/archive', [CustomerController::class, 'archive'])
            ->name('customers:archive')
            ->where('id', '[A-Za-z0-9-]+');
        $routes->get('/products', [ProductsController::class, 'index'])->name('products');
        $routes->get('/products/data', [ProductsController::class, 'data'])->name('products:data');
        $routes->get('/products/grid', [ProductsController::class, 'grid'])->name('products:grid');
        $routes->get('/products/new', [ProductController::class, 'createForm'])->name('products:new');
        $routes->post('/products', [ProductController::class, 'create'])->name('products:create');
        $routes->get('/products/{id}', [ProductController::class, 'show'])->name('products:show')->where(
            'id',
            '[A-Za-z0-9-]+',
        );
        $routes->get('/products/{id}/edit', [ProductController::class, 'edit'])->name('products:edit')->where(
            'id',
            '[A-Za-z0-9-]+',
        );
        $routes
            ->post('/products/{id}', [ProductController::class, 'update'])
            ->name('products:update')
            ->where('id', '[A-Za-z0-9-]+');
        $routes->get('/products/{id}/deactivate', [ProductController::class, 'confirmDeactivate'])->name(
            'products:deactivate:confirm',
        )->where('id', '[A-Za-z0-9-]+');
        $routes
            ->post('/products/{id}/deactivate', [ProductController::class, 'deactivate'])
            ->name('products:deactivate')
            ->where('id', '[A-Za-z0-9-]+');
        $routes->get('/invoices', [InvoicesController::class, 'index'])->name('invoices');
        $routes->get('/invoices/data', [InvoicesController::class, 'data'])->name('invoices:data');
        $routes->get('/tasks', [TasksController::class, 'index'])->name('tasks');
        $routes->get('/tasks/{id}/retry', [TasksController::class, 'confirmRetry'])->name('tasks:retry:confirm')->where(
            'id',
            '[A-Za-z0-9-]+',
        );
        $routes
            ->post('/tasks/{id}/retry', [TasksController::class, 'retry'])
            ->name('tasks:retry')
            ->where('id', '[A-Za-z0-9-]+');
        $routes->get('/settings', [SettingsController::class, 'index'])->name('settings');
        $routes->post('/settings', [SettingsController::class, 'save'])->name('settings:save');
    });
};
