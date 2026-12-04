<?php

declare(strict_types=1);

namespace Kaly\Admin;

/**
 * One explicit navigation entry: a stable section key and a Kaly destination.
 *
 * `route` is either a named route (string) or a controller/action destination
 * ([Controller::class, 'action']). `key` is independent from the route: it
 * stays active across list, detail, edit and action pages.
 *
 * `permission` is only used to hide the link; every handler still authorizes
 * its own request.
 */
final readonly class NavItem
{
    /**
     * @param string|array<mixed> $route Named route or controller/action destination
     * @param array<string|int,mixed> $params Route placeholders or action arguments
     */
    public function __construct(
        public string $key,
        public string $label,
        public string|array $route,
        public array $params = [],
        public ?string $icon = null,
        public ?string $permission = null,
    ) {}
}
