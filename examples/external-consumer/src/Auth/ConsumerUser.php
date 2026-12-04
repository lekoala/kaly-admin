<?php

declare(strict_types=1);

namespace Consumer\Auth;

use Stringable;

/**
 * A minimal application principal. This is not a demo class and carries no
 * tenant or domain assumptions.
 */
final readonly class ConsumerUser implements Stringable
{
    public function __construct(
        public string $id = 'consumer',
        public string $name = 'Consumer User',
    ) {}

    public function __toString(): string
    {
        return $this->name;
    }
}
