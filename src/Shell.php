<?php

declare(strict_types=1);

namespace Kaly\Admin;

use InvalidArgumentException;

/**
 * What the shared admin layout needs from the application: a brand label,
 * the explicit menu and, optionally, the named route of a POST logout.
 *
 * Built once by the application composition root; never derived from scanning.
 * Duplicate menu routes fail at composition time (acceptance R01).
 */
final readonly class Shell
{
    /**
     * @var list<NavItem>
     */
    public array $nav;

    /**
     * @param list<NavItem> $nav
     */
    public function __construct(
        public string $brand,
        array $nav,
        public ?string $logoutRoute = null,
    ) {
        $seen = [];
        foreach ($nav as $item) {
            $key = $item->route . '?' . http_build_query($item->params);
            if (array_key_exists($key, $seen)) {
                throw new InvalidArgumentException("Duplicate admin navigation entry '{$item->route}'");
            }
            $seen[$key] = true;
        }
        $this->nav = array_values($nav);
    }
}
