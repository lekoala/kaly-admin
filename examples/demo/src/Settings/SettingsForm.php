<?php

declare(strict_types=1);

namespace Demo\Settings;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\I18n\LocalizedTranslator;

/**
 * The settings page uses the same form tooling as any other app page.
 */
final readonly class SettingsForm
{
    public function __construct(
        private FormFactory $forms,
        private Fields $fields,
    ) {}

    /**
     * @param array<string,string> $values
     */
    public function create(
        LocalizedTranslator $i18n,
        string $action,
        #[\SensitiveParameter]
        string $csrfToken,
        array $values,
        ?FormState $state = null,
    ): Form {
        $state ??= FormState::from(values: [
            'siteName' => $values['siteName'] ?? '',
            'supportEmail' => $values['supportEmail'] ?? '',
            'itemsPerPage' => $values['itemsPerPage'] ?? '10',
            '_csrf' => $csrfToken,
        ]);

        return $this->forms->create(
            name: 'settings',
            action: $action,
            children: [
                $this->fields->text('siteName', $i18n->translate('settings.site_name'), required: true, maxLength: 80),
                $this->fields->email(
                    'supportEmail',
                    $i18n->translate('settings.support_email'),
                    required: true,
                    attributes: [
                        'maxlength' => '190',
                    ],
                ),
                $this->fields->numeric(
                    'itemsPerPage',
                    $i18n->translate('settings.items_per_page'),
                    required: true,
                    min: 1,
                    max: 100,
                ),
                $this->fields->hidden('_csrf'),
            ],
            actions: [new SubmitAction('save', $i18n->translate('settings.save'))],
        )->withState($state);
    }
}
