<?php

declare(strict_types=1);

namespace Demo\Tasks;

/**
 * One background task row. Only the fields the admin needs are exposed.
 */
final readonly class Task
{
    public function __construct(
        public string $id,
        public string $tenant,
        public string $name,
        public string $status,
        public int $attempts,
        public ?string $lastError,
        public string $updatedAt,
    ) {}
}
