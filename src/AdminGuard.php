<?php

declare(strict_types=1);

namespace Kaly\Admin;

use BackedEnum;
use Kaly\Core\HttpContext;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\RedirectException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Deny-by-default door of the admin scope, on top of Kaly's Authentication.
 *
 * The application still owns identity (a middleware restoring the principal
 * before this one) and names the permission. Anonymous requests go to the
 * login destination (303) when one is given, otherwise get a 403;
 * authenticated requests without the permission get a 403. Each handler still
 * authorizes its own operation and scopes its records.
 */
final readonly class AdminGuard implements MiddlewareInterface
{
    /**
     * @param string|array<mixed>|null $loginRoute Named route or controller/action destination
     */
    public function __construct(
        private string|BackedEnum $permission,
        private string|array|null $loginRoute = null,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ctx = HttpContext::from($request);
        $auth = $ctx->auth();

        if (!$auth->isAuthenticated()) {
            if ($this->loginRoute !== null) {
                $url = is_array($this->loginRoute) ? $ctx->urlFor($this->loginRoute) : $ctx->url($this->loginRoute);
                throw new RedirectException($url, RedirectException::OTHER_REDIRECT);
            }

            throw new ForbiddenException();
        }

        if (!$auth->allows($this->permission)) {
            throw new ForbiddenException();
        }

        return $handler->handle($request);
    }
}
