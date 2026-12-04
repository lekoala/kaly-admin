<?php

declare(strict_types=1);

namespace Demo\I18n;

use Kaly\I18n\TranslationKey;

/**
 * Navigation labels. The shell is configured once at boot, before any request
 * has a locale, so it holds typed keys that the layout resolves per render.
 */
enum Nav: string implements TranslationKey
{
    case Dashboard = 'nav.dashboard';
    case Customers = 'nav.customers';
    case Products = 'nav.products';
    case Invoices = 'nav.invoices';
    case Tasks = 'nav.tasks';
    case Settings = 'nav.settings';
    case Records = 'nav.records';
    case Operations = 'nav.operations';

    public function id(): string
    {
        return $this->value;
    }

    public function domain(): ?string
    {
        return null;
    }
}
