<?php

declare(strict_types=1);

use Consumer\Items\InMemoryItems;
use Kaly\Admin\Admin;
use Kaly\Asset\Middleware\AssetServer;
use Kaly\Core\App;
use Kaly\Di\Definitions;

$_ENV['APP_DEBUG'] ??= 'true';
$_ENV['APP_TIMEZONE'] ??= 'UTC';
$_ENV['APP_LOCALES'] ??= 'en';

$app = App::default(__DIR__);
$app->addAssetSource(Admin::NAMESPACE, Admin::assetsDir());

$app->configure(static function (Definitions $di): void {
    $di->instance(InMemoryItems::class, InMemoryItems::fixtures());
});

$app->middleware()->incoming(AssetServer::class, when: $app->isDebug(...));

return $app;
