<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;
use Kaly\Tests\Resource\ResourceDefinitions;

return ResourceDefinitions::create()->factory(
    DemoApp::class,
    DemoApp::boot(...),
    static function (DemoApp $demo): void {
        $demo->shutdown();
    },
);
