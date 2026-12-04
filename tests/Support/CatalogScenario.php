<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests\Support;

/**
 * One executable scenario declared by the test catalog.
 *
 * The catalog owns the canonical title and description. A PHP test only
 * references the identifier, so renaming the title never renames the test.
 */
final readonly class CatalogScenario
{
    public function __construct(
        public string $id,
        public string $title,
        public string $group,
        public string $description,
    ) {}
}
