<?php

declare(strict_types=1);

namespace Demo\Customers;

use Kaly\Http\Input\RequestInput;
use Kaly\Http\Input\ValidatableInput;
use Kaly\Validation\Validator;

/**
 * The complete input surface of the customer form. The promoted constructor
 * is the allow-list: extra fields submitted by a client are never bound.
 */
final readonly class CustomerInput implements RequestInput, ValidatableInput
{
    public function __construct(
        public string $name,
        public string $email,
        public string $status,
    ) {}

    public function validate(Validator $validator): void
    {
        $validator
            ->notBlank('name', $this->name)
            ->length('name', $this->name, max: 120)
            ->email('email', $this->email)
            ->length('email', $this->email, max: 190)
            ->oneOf('status', $this->status, ['active', 'archived']);
    }
}
