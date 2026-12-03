<?php

declare(strict_types=1);

namespace Demo\Auth;

use Kaly\Auth\SessionAuthentication;
use Kaly\Core\HttpContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Restores the session identity on each request (kaly docs/auth.md recipe).
 * It identifies; it protects nothing.
 */
final readonly class ResolveUser implements MiddlewareInterface
{
    public function __construct(
        private DemoUsers $users,
        private SessionAuthentication $sessionAuth,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ctx = HttpContext::from($request);
        $id = $this->sessionAuth->identifier($ctx->session());

        if ($id !== null) {
            $user = $this->users->find($id);
            if ($user !== null) {
                $ctx->auth()->authenticate($user, $user->permissions);
            }
        }

        return $handler->handle($request);
    }
}
