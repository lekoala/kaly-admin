<?php

declare(strict_types=1);

namespace Demo\I18n;

use Kaly\I18n\TranslationKey;

/**
 * Flash messages. A typed key travels through the session untranslated and is
 * resolved in the locale of the page that shows it.
 */
enum Feedback: string implements TranslationKey
{
    case CustomerSaved = 'feedback.customer_saved';
    case CustomerArchived = 'feedback.customer_archived';
    case ProductCreated = 'feedback.product_created';
    case ProductSaved = 'feedback.product_saved';
    case ProductDeactivated = 'feedback.product_deactivated';
    case TaskQueued = 'feedback.task_queued';
    case SettingsSaved = 'feedback.settings_saved';

    public function id(): string
    {
        return $this->value;
    }

    public function domain(): ?string
    {
        return null;
    }
}
