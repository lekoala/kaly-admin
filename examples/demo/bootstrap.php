<?php

declare(strict_types=1);

use Demo\Auth\DemoUsers;
use Demo\Customers\CustomerRepository;
use Demo\Dashboard\Overview;
use Demo\Database;
use Demo\I18n\PreferredLocale;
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
use Kaly\I18n\Translator;
use Kaly\I18n\TranslatorInterface;
use Kaly\Tpl\DefaultValueFormatter;
use Kaly\Tpl\ViewEngine;
use Kaly\View\Adapter\KalyTplRenderer;
use Kaly\View\RendererInterface;

/**
 * Composition root of the demo application, shared by the web entry point and
 * the test suite. Everything reusable lives in the package (src/, templates/,
 * assets/); everything here is application-owned (identity, pages, fixtures).
 */
$app = App::default(__DIR__);

// English first (the default), then French. Without a choice stored at
// sign-in (PreferredLocale), the browser's Accept-Language picks one.
$app->locales(PreferredLocale::LOCALES);

// Contribute the package assets without replacing the app/module namespaces
// (Kaly additive asset sources).
$app->addAssetSource(Admin::NAMESPACE, Admin::assetsDir());

$app->configure(static function (Definitions $di): void {
    $viewEngine = new ViewEngine(__DIR__ . '/templates');
    // Application pages use @app-admin explicitly, so @admin stays package-owned.
    $viewEngine->addPath('app-admin', __DIR__ . '/templates/admin');
    $di->instance(ViewEngine::class, $viewEngine);
    $di->bind(RendererInterface::class, KalyTplRenderer::class);
    // Numbers, money and dates rendered on the server follow the request locale.
    // A closure parameter is a DI factory, hence the closure returning one.
    $di->parameter(
        KalyTplRenderer::class,
        'formatterFor',
        static fn(): Closure => static fn(string $locale): DefaultValueFormatter => new DefaultValueFormatter($locale),
    );

    // Application catalogs (lang/messages.*.php, plus French text for Kaly's
    // validation and input violations). The package adds its own `admin` domain.
    $di->callback(TranslatorInterface::class, static function (TranslatorInterface $translator): void {
        if ($translator instanceof Translator) {
            $translator->addPath(__DIR__ . '/lang');
        }
    });

    // Demo-only identity store: fixed principals, no passwords.
    $di->instance(DemoUsers::class, DemoUsers::fixtures());

    // Demo-only fixtures. A file keeps edits visible across requests; tests
    // override DEMO_DB_PATH with a throw-away file.
    $database = $_ENV['DEMO_DB_PATH'] ?? __DIR__ . '/temp/demo.sqlite';
    $pdo = Database::connect($database);
    $di->instance(CustomerRepository::class, new CustomerRepository($pdo));
    $di->instance(ProductRepository::class, new ProductRepository($pdo));
    $di->instance(TaskRepository::class, new TaskRepository($pdo));
    $di->instance(SettingsRepository::class, new SettingsRepository($pdo));

    // Form presentation is an environment decision: Actual CSS is a theme,
    // never a dependency of a form definition. kaly-forms ships the profile.
    $di->instance(FormFactory::class, new FormFactory(profile: ActualProfile::create()));
    $di->instance(Fields::class, new Fields());

    // External-style fixture. DEMO_INVOICES_FAIL simulates the upstream
    // failing so the safe error path can be tested.
    $invoices = FakeInvoiceSource::fixtures(($_ENV['DEMO_INVOICES_FAIL'] ?? '0') === '1');
    $di->instance(FakeInvoiceSource::class, $invoices);
    $di->instance(Overview::class, new Overview($pdo, $invoices));
});

$app->middleware()->incoming(FileServer::class, priority: -100);
// Development asset server (/_assets/...). Production publishes assets with
// Kaly\Asset\AssetPublisher instead.
$app->middleware()->incoming(AssetServer::class, when: $app->isDebug(...));

return $app;
