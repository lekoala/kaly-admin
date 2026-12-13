<?php

declare(strict_types=1);

namespace Kaly\Admin;

use Kaly\Core\Middleware\CsrfMiddleware;
use Kaly\Core\ModuleConfig;
use Kaly\Di\Definitions;
use Kaly\I18n\Translator;
use Kaly\I18n\TranslatorInterface;
use Kaly\Tpl\ViewEngine;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Package entry points for an application composing the admin layer.
 *
 * Kaly never discovers packages installed in vendor/ (kaly docs/modules.md),
 * so the application enables the admin explicitly from one of its own modules
 * (typically `modules/Admin/config.php`) and, for assets, from its composition
 * root. Nothing here decides identity or the application's permissions.
 */
final class Admin
{
    /**
     * Asset namespace (`@admin/...`) and conventional mount segment.
     *
     * Application modules keep their own template namespace; package templates
     * use `@kaly-admin` instead of monopolizing the application's `@admin`.
     */
    public const string NAMESPACE = 'admin';

    /** Template namespace of the package layouts and partials. */
    private const string TEMPLATE_NAMESPACE = 'kaly-admin';

    public static function templatesDir(): string
    {
        return dirname(__DIR__) . '/templates';
    }

    /**
     * Prebuilt frontend files shipped with the package (no Node at runtime).
     */
    public static function assetsDir(): string
    {
        return dirname(__DIR__) . '/assets';
    }

    /**
     * Catalogs of the package's own interface text, domain `admin`
     * (`admin.en.php`, `admin.fr.php`). mount() registers them with Kaly's
     * native translator; an application with another engine loads them itself.
     */
    public static function langDir(): string
    {
        return dirname(__DIR__) . '/lang';
    }

    /**
     * Turn an application module into the admin scope.
     *
     * Always installs, in this order: the application's identity middlewares,
     * CSRF and the guard. There is no way to mount the admin without them
     * (deny by default). Routing stays the application's choice: the module
     * keeps Kaly's convention routing, and an application that wants only
     * explicit routes calls `$module->withoutConventionRouting()` itself.
     *
     * The module may contain ordinary templates. Their unnamespaced names are
     * resolved in the module's own namespace by Kaly; package templates stay
     * under `@kaly-admin` and are referenced explicitly.
     *
     * @param list<class-string<MiddlewareInterface>> $identity Middlewares restoring the principal
     */
    public static function mount(
        ModuleConfig $module,
        Definitions $di,
        Shell $shell,
        AdminGuard $guard,
        array $identity = [],
        string $path = self::NAMESPACE,
    ): ModuleConfig {
        $di->callback(ViewEngine::class, static function (ViewEngine $engine): void {
            $engine->appendPath(self::TEMPLATE_NAMESPACE, self::templatesDir());
        });
        $di->callback(TranslatorInterface::class, static function (TranslatorInterface $translator): void {
            if ($translator instanceof Translator) {
                // First, so application catalogs registered later win key by key.
                $translator->setPaths([self::langDir(), ...$translator->getPaths()]);
            }
        });
        $di->instance(Shell::class, $shell);
        $di->instance(AdminGuard::class, $guard);

        return $module->mount($path)->middleware(...$identity, ...[CsrfMiddleware::class, AdminGuard::class]);
    }
}
