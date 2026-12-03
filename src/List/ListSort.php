<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

/**
 * One requested sort column.
 */
final readonly class ListSort
{
    public function __construct(
        public string $field,
        public string $direction = 'asc',
    ) {}
}
