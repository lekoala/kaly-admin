<?php

declare(strict_types=1);

namespace Kaly\Admin;

/**
 * One explicit navigation entry: a label and a named Kaly route.
 *
 * `permission` is only used to hide the link; every handler still authorizes
 * its own request.
 */
final readonly class NavItem
{
    /**
     * @param array<string,string|int> $params Route parameters for URL generation
     */
    public function __construct(
        public string $label,
        public string $route,
        public array $params = [],
        public ?string $icon = null,
        public ?string $permission = null,
    ) {}
}
