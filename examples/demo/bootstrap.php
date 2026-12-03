<?php

declare(strict_types=1);

use Demo\Auth\DemoUsers;
use Kaly\Admin\Admin;
use Kaly\Asset\AssetSources;
use Kaly\Asset\Middleware\AssetServer;
use Kaly\Core\App;
use Kaly\Di\Definitions;
use Kaly\Http\Middleware\FileServer;
use Kaly\Tpl\ViewEngine;
use Kaly\View\Adapter\KalyTplRenderer;
use Kaly\View\RendererInterface;

/**
 * Composition root of the demo application, shared by the web entry point and
 * the test suite. Everything reusable lives in the package (src/, templates/,
 * assets/); everything here is application-owned (identity, pages, fixtures).
 */
$app = App::default(__DIR__);

$app->configure(static function (Definitions $di): void {
    $di->set(ViewEngine::class, new ViewEngine(__DIR__ . '/templates'));
    $di->bind(RendererInterface::class, KalyTplRenderer::class);

    // Kaly only collects asset sources from the app `assets/` folder and from
    // `modules/*/assets`. A vendor package cannot add itself, so the
    // application composes the whole list explicitly (see SPIKE-REPORT.md).
    $di->rebind(AssetSources::class, new AssetSources([
        'app' => __DIR__ . '/assets',
        Admin::NAMESPACE => Admin::assetsDir(),
    ]));

    // Demo-only identity store: fixed principals, no passwords.
    $di->set(DemoUsers::class, DemoUsers::fixtures());
});

$app->middleware()->incoming(FileServer::class, priority: -100);
// Development asset server (/_assets/...). Production publishes assets with
// Kaly\Asset\AssetPublisher instead.
$app->middleware()->incoming(AssetServer::class, when: $app->isDebug(...));

return $app;
