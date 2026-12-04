<?php

declare(strict_types=1);

namespace Kaly\Admin;

use BackedEnum;
use Kaly\I18n\TranslationKey;

/**
 * One explicit navigation entry: a stable section key and a Kaly destination.
 *
 * `route` is either a named route (string) or a controller/action destination
 * ([Controller::class, 'action']). `key` is independent from the route: it
 * stays active across list, detail, edit and action pages.
 *
 * `permission` is only used to hide the link; every handler still authorizes
 * its own request.
 *
 * `icon` names a symbol of the package sprite (Tabler outline subset listed in
 * tools/icons/icons.txt). `group` is an optional sidebar heading: consecutive
 * entries sharing a group are listed under it.
 */
final readonly class NavItem
{
    /**
     * @param string|array<mixed> $route Named route or controller/action destination
     * @param array<string|int,mixed> $params Route placeholders or action arguments
     */
    public function __construct(
        public string $key,
        public string|TranslationKey $label,
        public string|array $route,
        public array $params = [],
        public ?string $icon = null,
        public string|BackedEnum|null $permission = null,
        public string|TranslationKey|null $group = null,
    ) {}
}
