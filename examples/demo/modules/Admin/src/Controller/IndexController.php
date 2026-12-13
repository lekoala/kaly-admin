<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\Permission;
use Demo\Dashboard\Overview;
use Demo\Http\DemoAdminController;
use Kaly\Admin\AdminServices;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The admin home page: an ordinary Kaly controller using the shared shell.
 * Convention routing mounts it at the admin module root. Every figure is
 * scoped to the principal's tenant.
 */
final class IndexController extends DemoAdminController
{
    public function __construct(
        ServerRequestInterface $request,
        AdminServices $admin,
        private readonly Overview $overview,
    ) {
        parent::__construct($request, $admin);
    }

    public function index(): View
    {
        $principal = $this->user();
        $tenant = $principal->tenant;

        return $this->view('@app-admin/dashboard', [
            'user' => $principal,
            'customers' => $this->overview->statusCounts('customers', $tenant),
            'products' => $this->overview->statusCounts('products', $tenant),
            'tasks' => $this->overview->statusCounts('tasks', $tenant),
            'invoices' => $this->overview->invoiceSummary($tenant),
            'activity' => $this->overview->recentActivity($tenant),
            'canCreateProduct' => $this->ctx()->auth()->allows(Permission::ProductsCreate),
        ]);
    }
}
