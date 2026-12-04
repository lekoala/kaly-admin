<?php

declare(strict_types=1);

namespace Demo\Auth;

use Stringable;

/**
 * Demo principal. The tenant is what admin queries must be scoped by.
 */
final readonly class DemoUser implements Stringable
{
    /**
     * @param list<Permission> $permissions
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $tenant,
        public array $permissions,
    ) {}

    public function __toString(): string
    {
        return $this->name;
    }
}
