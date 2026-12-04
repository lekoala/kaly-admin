<?php

declare(strict_types=1);

namespace Demo\Auth;

/**
 * Application-owned permissions. kaly-admin never defines its own; Kaly's
 * authentication accepts a backed enum wherever it accepts a permission name.
 */
enum Permission: string
{
    case AdminAccess = 'admin.access';
    case CustomersUpdate = 'customers.update';
    case ProductsCreate = 'products.create';
    case ProductsUpdate = 'products.update';
    case ProductsDeactivate = 'products.deactivate';
    case TasksRetry = 'tasks.retry';
    case SettingsUpdate = 'settings.update';
}
