<?php

declare(strict_types=1);

namespace Kaly\Admin;

use Kaly\Di\Definitions;
use Kaly\View\RendererInterface;
use Kaly\View\TemplatePathRegistryInterface;

/**
 * Package entry points for an application composing the admin layer.
 *
 * Kaly never discovers packages installed in vendor/ (kaly docs/modules.md),
 * so the application enables the admin explicitly from one of its own modules
 * (typically `modules/Admin/config.php`) and, for assets, from its composition
 * root. Nothing here decides routes, identity or authorization.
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
     * Register the package templates under `@admin` on the application renderer.
     *
     * The application module that calls this must not have its own
     * `templates/` folder: kaly-tpl keeps one directory per namespace and the
     * last registration wins (no per-file override cascade).
     */
    public static function registerTemplates(Definitions $di): void
    {
        $di->callback(RendererInterface::class, static function (RendererInterface $renderer): void {
            if ($renderer instanceof TemplatePathRegistryInterface) {
                $renderer->setPath(self::NAMESPACE, self::templatesDir());
            }
        });
    }
}
