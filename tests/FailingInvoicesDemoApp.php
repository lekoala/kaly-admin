<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests;

/**
 * The demo with an invoice source that always fails. A distinct resource type, so kaly-tests acquires it
 * lazily and shuts it down after the test.
 */
final readonly class FailingInvoicesDemoApp
{
    public function __construct(
        public DemoApp $demo,
    ) {}

    public static function boot(): self
    {
        return new self(DemoApp::bootWith(['DEMO_INVOICES_FAIL' => '1']));
    }
}
