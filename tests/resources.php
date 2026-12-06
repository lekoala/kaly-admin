<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;
use Kaly\Admin\Tests\FailingInvoicesDemoApp;
use Kaly\Admin\Tests\StaffDemoApp;
use Kaly\Tests\Resource\ResourceDefinitions;
use Kaly\Tests\Web\WebClient;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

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
    )
    ->factory(WebClient::class, static function (DemoApp $demo): WebClient {
        /** @var ServerRequestFactoryInterface $requests */
        $requests = $demo->app->container()->get(ServerRequestFactoryInterface::class);
        /** @var StreamFactoryInterface $streams */
        $streams = $demo->app->container()->get(StreamFactoryInterface::class);

        return new WebClient($demo->app, $requests, $streams);
    });
