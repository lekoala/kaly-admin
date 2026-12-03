<?php

declare(strict_types=1);

namespace Demo\Products;

use Kaly\Http\Input\RequestInput;
use Kaly\Http\Input\ValidatableInput;
use Kaly\Validation\Validator;

/**
 * The allow-list shared by the create and edit forms.
 */
final readonly class ProductInput implements RequestInput, ValidatableInput
{
    public function __construct(
        public string $sku,
        public string $name,
        public int $priceCents,
    ) {}

    public function validate(Validator $validator): void
    {
        $validator
            ->notBlank('sku', $this->sku)
            ->length('sku', $this->sku, max: 40)
            ->matches('sku', $this->sku, '/^[A-Za-z0-9][A-Za-z0-9_-]*$/')
            ->notBlank('name', $this->name)
            ->length('name', $this->name, max: 120)
            ->between('priceCents', $this->priceCents, min: 0, max: 10_000_000);
    }
}
