<?php

declare(strict_types=1);

namespace Demo\Auth;

/**
 * Application-owned permission names. kaly-admin never defines its own.
 */
final class Permission
{
    public const string ADMIN_ACCESS = 'admin.access';
    public const string CUSTOMERS_UPDATE = 'customers.update';
    public const string PRODUCTS_CREATE = 'products.create';
    public const string PRODUCTS_UPDATE = 'products.update';
    public const string PRODUCTS_DEACTIVATE = 'products.deactivate';
    public const string TASKS_RETRY = 'tasks.retry';
    public const string SETTINGS_UPDATE = 'settings.update';
}
