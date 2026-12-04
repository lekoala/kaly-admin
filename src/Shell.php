<?php

declare(strict_types=1);

namespace Kaly\Admin;

use InvalidArgumentException;

/**
 * What the shared admin layout needs from the application: a brand label,
 * the explicit menu and, optionally, a logout destination.
 *
 * Built once by the application composition root; never derived from scanning.
 * Navigation keys are stable section identities, not route names, and must be
 * unique (acceptance R01).
 */
final readonly class Shell
{
    /**
     * @var list<NavItem>
     */
    public array $nav;

    /**
     * @param list<NavItem> $nav
     * @param string|array<mixed>|null $logoutRoute Named route or controller/action destination
     */
    public function __construct(
        public string $brand,
        array $nav,
        public string|array|null $logoutRoute = null,
    ) {
        $seen = [];
        foreach ($nav as $item) {
            if ($item->key === '') {
                throw new InvalidArgumentException('Admin navigation keys must not be empty');
            }
            if (array_key_exists($item->key, $seen)) {
                throw new InvalidArgumentException("Duplicate admin navigation key '{$item->key}'");
            }
            $seen[$item->key] = true;
        }
        $this->nav = array_values($nav);
    }
}
