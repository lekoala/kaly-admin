<?php

declare(strict_types=1);

namespace Demo\Settings;

use Kaly\Http\Input\RequestInput;
use Kaly\Http\Input\ValidatableInput;
use Kaly\Validation\Validator;

/**
 * The allow-list of the settings form.
 */
final readonly class SettingsInput implements RequestInput, ValidatableInput
{
    public function __construct(
        public string $siteName,
        public string $supportEmail,
        public int $itemsPerPage,
    ) {}

    public function validate(Validator $validator): void
    {
        $validator
            ->notBlank('siteName', $this->siteName)
            ->length('siteName', $this->siteName, max: 80)
            ->email('supportEmail', $this->supportEmail)
            ->length('supportEmail', $this->supportEmail, max: 190)
            ->between('itemsPerPage', $this->itemsPerPage, min: 1, max: 100);
    }
}
