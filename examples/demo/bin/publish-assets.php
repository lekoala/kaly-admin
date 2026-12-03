<?php

declare(strict_types=1);

use Kaly\Asset\AssetPublisher;
use Kaly\Core\App;

/**
 * Copy the package and application assets to public/assets/<version>/ for a
 * production-like run (APP_DEBUG=false). No Node involved.
 */
require dirname(__DIR__, 3) . '/vendor/autoload.php';

/** @var App $app */
$app = require dirname(__DIR__) . '/bootstrap.php';
$app->boot();

$publisher = $app->container()->get(AssetPublisher::class);
assert($publisher instanceof AssetPublisher);
$version = $publisher->publish();

fwrite(STDOUT, "Published assets version {$version}\n");
