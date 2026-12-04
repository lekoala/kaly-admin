<?php

declare(strict_types=1);

namespace Demo\I18n;

use Kaly\Core\HttpContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Applies the language chosen on the sign-in page. Without a stored choice,
 * Kaly's own Accept-Language negotiation stands.
 */
final readonly class PreferredLocale implements MiddlewareInterface
{
    public const string SESSION_KEY = 'demo.locale';

    /** Also passed to App::locales() in bootstrap.php. */
    public const array LOCALES = ['en', 'fr'];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ctx = HttpContext::from($request);
        $locale = $ctx->session()->get(self::SESSION_KEY);
        if (is_string($locale) && in_array($locale, self::LOCALES, true)) {
            $ctx->useLocale($locale);
        }

        return $handler->handle($request);
    }
}
