<?php

declare(strict_types=1);

use Demo\Auth\DemoUsers;
use Demo\Customers\CustomerRepository;
use Demo\Database;
use Demo\Forms\ActualTheme;
use Demo\Invoices\FakeInvoiceSource;
use Demo\Products\ProductRepository;
use Demo\Settings\SettingsRepository;
use Demo\Tasks\TaskRepository;
use Kaly\Admin\Admin;
use Kaly\Asset\AssetSources;
use Kaly\Asset\Middleware\AssetServer;
use Kaly\Core\App;
use Kaly\Di\Definitions;
use Kaly\Forms\Fields;
use Kaly\Forms\FormFactory;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderProfile;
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

    // Demo-only fixtures. A file keeps edits visible across requests; tests
    // override DEMO_DB_PATH with a throw-away file.
    $database = $_ENV['DEMO_DB_PATH'] ?? __DIR__ . '/temp/demo.sqlite';
    $pdo = Database::connect($database);
    $di->set(CustomerRepository::class, new CustomerRepository($pdo));
    $di->set(ProductRepository::class, new ProductRepository($pdo));
    $di->set(TaskRepository::class, new TaskRepository($pdo));
    $di->set(SettingsRepository::class, new SettingsRepository($pdo));

    // Form presentation is an environment decision: Actual CSS is a theme,
    // never a dependency of a form definition.
    $di->set(
        FormFactory::class,
        new FormFactory(profile: new RenderProfile(new ActualTheme(), NodeRendererRegistry::defaults())),
    );
    $di->set(Fields::class, new Fields());

    // External-style fixture. DEMO_INVOICES_FAIL simulates the upstream
    // failing so the safe error path can be tested.
    $di->set(FakeInvoiceSource::class, FakeInvoiceSource::fixtures(($_ENV['DEMO_INVOICES_FAIL'] ?? '0') === '1'));
});

$app->middleware()->incoming(FileServer::class, priority: -100);
// Development asset server (/_assets/...). Production publishes assets with
// Kaly\Asset\AssetPublisher instead.
$app->middleware()->incoming(AssetServer::class, when: $app->isDebug(...));

return $app;
