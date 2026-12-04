<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;
use Kaly\Admin\Tests\FailingInvoicesDemoApp;
use Kaly\Admin\Tests\StaffDemoApp;
use Kaly\Tests\Resource\ResourceDefinitions;

// One booted demo per test, with its own throw-away database. The variants are
// distinct types: a test asks for the configuration it needs in its signature.
return ResourceDefinitions::create()
    ->factory(DemoApp::class, DemoApp::boot(...), static function (DemoApp $demo): void {
        $demo->shutdown();
    })
    ->factory(StaffDemoApp::class, StaffDemoApp::boot(...), static function (StaffDemoApp $staff): void {
        $staff->demo->shutdown();
    })
    ->factory(
        FailingInvoicesDemoApp::class,
        FailingInvoicesDemoApp::boot(...),
        static function (FailingInvoicesDemoApp $failing): void {
            $failing->demo->shutdown();
        },
    );
