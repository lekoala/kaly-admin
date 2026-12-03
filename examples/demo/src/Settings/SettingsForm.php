<?php

declare(strict_types=1);

namespace Demo\Settings;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;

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
                $this->fields->text('siteName', 'Site name', required: true, maxLength: 80),
                $this->fields->email('supportEmail', 'Support email', required: true, attributes: [
                    'maxlength' => '190',
                ]),
                $this->fields->numeric('itemsPerPage', 'Items per page', required: true, min: 1, max: 100),
                $this->fields->hidden('_csrf'),
            ],
            actions: [new SubmitAction('save', 'Save settings')],
        )->withState($state);
    }
}
