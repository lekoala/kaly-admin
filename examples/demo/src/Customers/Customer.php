<?php

declare(strict_types=1);

namespace Demo\Customers;

/**
 * One customer row, already scoped to the signed-in tenant by the repository.
 */
final readonly class Customer
{
    public function __construct(
        public string $id,
        public string $tenant,
        public string $name,
        public string $email,
        public string $status,
        public string $updatedAt,
        public ?string $archivedAt = null,
    ) {}

    /**
     * What the admin layer is allowed to render. The tenant stays internal.
     *
     * @return array<string,string|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'updatedAt' => $this->updatedAt,
            'archivedAt' => $this->archivedAt,
        ];
    }
}
