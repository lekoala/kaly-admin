<?php

declare(strict_types=1);

namespace Admin\Controller;

use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The admin home page: an ordinary Kaly controller using the shared shell.
 * Convention routing mounts it at the admin module root.
 */
final class IndexController extends AbstractController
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
