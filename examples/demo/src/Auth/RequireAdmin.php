<?php

declare(strict_types=1);

namespace Demo\Auth;

use Kaly\Core\HttpContext;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\RedirectException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Application guard for the whole admin scope: anonymous users go to the
 * login page, authenticated users without admin access get a 403.
 *
 * This only opens the door: each admin handler still authorizes its own
 * operation and scopes its records.
 */
final readonly class RequireAdmin implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ctx = HttpContext::from($request);
        $auth = $ctx->auth();

        if (!$auth->isAuthenticated()) {
            throw new RedirectException($ctx->url('login:form'), RedirectException::OTHER_REDIRECT);
        }

        if (!$auth->allows(Permission::ADMIN_ACCESS)) {
            throw new ForbiddenException();
        }

        return $handler->handle($request);
    }
}
