<?php

declare(strict_types=1);

namespace Kaly\Admin;

use Kaly\Core\Middleware\CsrfMiddleware;
use Kaly\Core\ModuleConfig;
use Kaly\Di\Definitions;
use Kaly\I18n\Translator;
use Kaly\I18n\TranslatorInterface;
use Kaly\View\RendererInterface;
use Kaly\View\TemplatePathRegistryInterface;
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
     * Template namespace (`@admin/...`) and asset namespace (`@admin/...`).
     *
     * It matches the id Kaly derives from an application module folder named
     * `Admin`, so routes named `admin:*` and templates `@admin/*` line up.
     */
    public const string NAMESPACE = 'admin';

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
     * The module folder must not contain a `templates/` directory: Kaly would
     * register it under the same `@admin` namespace that belongs to the
     * package. Application pages use their own explicit namespace instead.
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
        $di->callback(RendererInterface::class, static function (RendererInterface $renderer): void {
            if ($renderer instanceof TemplatePathRegistryInterface) {
                $renderer->setPath(self::NAMESPACE, self::templatesDir());
            }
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
