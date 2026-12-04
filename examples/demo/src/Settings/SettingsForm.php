<?php

declare(strict_types=1);

namespace Demo\Settings;

use Kaly\Admin\Form\AdminForms;
use Kaly\Admin\Form\FormContext;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;

/**
 * The settings page uses the same form tooling as any other app page.
 */
final readonly class SettingsForm
{
    public function __construct(
        private AdminForms $forms,
        private Fields $fields,
    ) {}

    /**
     * @param array<string,string> $settings
     */
    public function create(FormContext $context, array $settings): Form
    {
        $t = $context->i18n;

        return $this->forms->post(
            $context,
            'settings',
            [
                $this->fields->text('siteName', $t->translate('settings.site_name'), required: true, maxLength: 80),
                $this->fields->email(
                    'supportEmail',
                    $t->translate('settings.support_email'),
                    required: true,
                    attributes: [
                        'maxlength' => '190',
                    ],
                ),
                $this->fields->numeric(
                    'itemsPerPage',
                    $t->translate('settings.items_per_page'),
                    required: true,
                    min: 1,
                    max: 100,
                ),
            ],
            [
                'siteName' => $settings['siteName'] ?? '',
                'supportEmail' => $settings['supportEmail'] ?? '',
                'itemsPerPage' => $settings['itemsPerPage'] ?? '10',
            ],
            submit: $t->translate('settings.save'),
        );
    }
}
