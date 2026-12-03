<?php

declare(strict_types=1);

use Kaly\Core\App;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

/** @var App $app */
$app = require dirname(__DIR__) . '/bootstrap.php';

$app->run();
