<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Dashboard\Overview;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The admin home page: an ordinary Kaly controller using the shared shell.
 * Convention routing mounts it at the admin module root. Every figure is
 * scoped to the principal's tenant.
 */
final class IndexController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly Overview $overview,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }
        $tenant = $principal->tenant;

        return View::of('admin/dashboard', [
            'shell' => $this->shell,
            'user' => $principal,
            'customers' => $this->overview->statusCounts('customers', $tenant),
            'products' => $this->overview->statusCounts('products', $tenant),
            'tasks' => $this->overview->statusCounts('tasks', $tenant),
            'invoices' => $this->overview->invoiceSummary($tenant),
            'activity' => $this->overview->recentActivity($tenant),
            'canCreateProduct' => $this->ctx()->auth()->allows(Permission::PRODUCTS_CREATE),
        ]);
    }
}
