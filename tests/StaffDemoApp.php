<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests;

/**
 * The demo mounted at /staff instead of /admin. A distinct resource type, so kaly-tests acquires it
 * lazily and shuts it down after the test.
 */
final readonly class StaffDemoApp
{
    public function __construct(
        public DemoApp $demo,
    ) {}

    public static function boot(): self
    {
        return new self(DemoApp::bootWith(['DEMO_ADMIN_PREFIX' => 'staff']));
    }
}
