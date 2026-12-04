<?php

declare(strict_types=1);

use Consumer\Auth\Authenticate;
use Consumer\Http\ItemsController;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\Module;
use Kaly\Di\Definitions;
use Kaly\Router\Routes;

/**
 * A minimal consumer mounts the package with its own identity and one remote
 * list. No demo namespace or demo fixture is imported.
 */
return static function (Module $module, Definitions $di): void {
    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'External Consumer',
            nav: [new NavItem('Items', 'admin:items')],
        ),
        guard: new AdminGuard('admin.access'),
        identity: [Authenticate::class],
        path: 'admin',
    )->routes(static function (Routes $routes): void {
        $routes->get('/', [ItemsController::class, 'index'])->name('items');
        $routes->get('/data', [ItemsController::class, 'data'])->name('items:data');
    });
};
