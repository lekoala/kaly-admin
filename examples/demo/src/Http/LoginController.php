<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUsers;
use Kaly\Auth\SessionAuthentication;
use Kaly\Core\AbstractController;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Demo-only sign-in: pick a fixture principal. No passwords, never reusable.
 */
final class LoginController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly DemoUsers $users,
        private readonly SessionAuthentication $sessionAuth,
    ) {
        parent::__construct($request);
    }

    public function form(): View
    {
        return View::of('login', ['users' => $this->users->all()]);
    }

    public function submit(): View
    {
        $body = $this->request->getParsedBody();
        $id = is_array($body) && is_string($body['user'] ?? null) ? $body['user'] : '';
        $user = $this->users->find($id);

        if ($user === null) {
            return View::of('login', ['users' => $this->users->all(), 'error' => 'Unknown demo user.'], status: 422);
        }

        $ctx = $this->ctx();
        $this->sessionAuth->login($ctx->session(), $ctx->auth(), $user->id, $user, $user->permissions);

        $this->redirectToRoute('admin:dashboard');
    }

    public function logout(): never
    {
        $ctx = $this->ctx();
        $this->sessionAuth->logout($ctx->session(), $ctx->auth());

        $this->redirectToRoute('login:form');
    }
}
