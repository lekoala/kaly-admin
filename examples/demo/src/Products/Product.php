<?php

declare(strict_types=1);

namespace Demo\Products;

/**
 * One product row, already scoped to the signed-in tenant by the repository.
 */
final readonly class Product
{
    public function __construct(
        public string $id,
        public string $tenant,
        public string $sku,
        public string $name,
        public int $priceCents,
        public string $status,
        public string $updatedAt,
        public ?string $deactivatedAt = null,
    ) {}

    /**
     * Tenant stays internal; only these fields reach HTML or JSON. `price` is
     * the display value (used by data-grid too), `priceCents` the machine value.
     *
     * @return array<string,string|int|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'price' => number_format($this->priceCents / 100, 2, '.', ' ') . ' EUR',
            'priceCents' => $this->priceCents,
            'status' => $this->status,
            'updatedAt' => $this->updatedAt,
            'deactivatedAt' => $this->deactivatedAt,
        ];
    }
}
