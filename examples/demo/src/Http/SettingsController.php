<?php

declare(strict_types=1);

namespace Demo\Http;

use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A second custom page, to prove navigation and the active state with more
 * than one entry. The form arrives with kaly-forms in P3.
 */
final class SettingsController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        return View::of('admin/settings', ['shell' => $this->shell]);
    }
}
