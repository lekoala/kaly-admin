<?php

declare(strict_types=1);

namespace Consumer\Auth;

use Kaly\Core\HttpContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Validation-only identity middleware: every request is the same consumer
 * principal. A real application replaces this with its own authentication.
 */
final readonly class Authenticate implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        HttpContext::from($request)->auth()->authenticate(new ConsumerUser(), ['admin.access']);

        return $handler->handle($request);
    }
}
