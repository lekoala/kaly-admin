<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Dashboard\Overview;
use Kaly\Admin\AdminController;
use Kaly\Admin\AdminServices;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The admin home page: an ordinary Kaly controller using the shared shell.
 * Convention routing mounts it at the admin module root. Every figure is
 * scoped to the principal's tenant.
 */
final class IndexController extends AdminController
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
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }
        $tenant = $principal->tenant;

        return $this->view('admin/dashboard', [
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
