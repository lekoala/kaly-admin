<?php

declare(strict_types=1);

namespace Demo\Http;

use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A custom admin page: an ordinary Kaly controller using the shared shell.
 */
final class DashboardController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        return View::of('admin/dashboard', ['shell' => $this->shell]);
    }
}
