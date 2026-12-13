<?php

declare(strict_types=1);

use Admin\Controller\ItemsController;
use Consumer\Auth\Authenticate;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\ModuleConfig;
use Kaly\Di\Definitions;

/**
 * A minimal consumer mounts the package with its own identity and one remote
 * list. No demo namespace or demo fixture is imported. Convention routing
 * serves the list and its data endpoint; no route table is declared.
 */
return static function (ModuleConfig $module, Definitions $di): void {
    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'External Consumer',
            nav: [new NavItem('items', 'Items', [ItemsController::class, 'index'])],
        ),
        guard: new AdminGuard('admin.access'),
        identity: [Authenticate::class],
        path: 'admin',
    );
};
