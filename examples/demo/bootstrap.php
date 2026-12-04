<?php

declare(strict_types=1);

use Demo\Auth\DemoUsers;
use Demo\Customers\CustomerRepository;
use Demo\Dashboard\Overview;
use Demo\Database;
use Demo\Invoices\FakeInvoiceSource;
use Demo\Products\ProductRepository;
use Demo\Settings\SettingsRepository;
use Demo\Tasks\TaskRepository;
use Kaly\Admin\Admin;
use Kaly\Asset\Middleware\AssetServer;
use Kaly\Core\App;
use Kaly\Di\Definitions;
use Kaly\Forms\Fields;
use Kaly\Forms\FormFactory;
use Kaly\Forms\Theme\ActualProfile;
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

// Contribute the package assets without replacing the app/module namespaces
// (Kaly 0.18 additive asset sources).
$app->addAssetSource(Admin::NAMESPACE, Admin::assetsDir());

$app->configure(static function (Definitions $di): void {
    $di->set(ViewEngine::class, new ViewEngine(__DIR__ . '/templates'));
    $di->bind(RendererInterface::class, KalyTplRenderer::class);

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
    // never a dependency of a form definition. kaly-forms ships the profile.
    $di->set(FormFactory::class, new FormFactory(profile: ActualProfile::create()));
    $di->set(Fields::class, new Fields());

    // External-style fixture. DEMO_INVOICES_FAIL simulates the upstream
    // failing so the safe error path can be tested.
    $invoices = FakeInvoiceSource::fixtures(($_ENV['DEMO_INVOICES_FAIL'] ?? '0') === '1');
    $di->set(FakeInvoiceSource::class, $invoices);
    $di->set(Overview::class, new Overview($pdo, $invoices));
});

$app->middleware()->incoming(FileServer::class, priority: -100);
// Development asset server (/_assets/...). Production publishes assets with
// Kaly\Asset\AssetPublisher instead.
$app->middleware()->incoming(AssetServer::class, when: $app->isDebug(...));

return $app;
