<?php

declare(strict_types=1);

namespace Demo\Customers;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\I18n\LocalizedTranslator;

/**
 * Presentation only: the fields, labels and initial state of the customer
 * form. CustomerInput stays the request schema.
 */
final readonly class CustomerForm
{
    public function __construct(
        private FormFactory $forms,
        private Fields $fields,
    ) {}

    public function create(
        LocalizedTranslator $i18n,
        string $action,
        #[\SensitiveParameter]
        string $csrfToken,
        Customer $customer,
        ?FormState $state = null,
    ): Form {
        $state ??= FormState::from(values: [
            'name' => $customer->name,
            'email' => $customer->email,
            'status' => $customer->status,
            '_csrf' => $csrfToken,
        ]);

        return $this->forms->create(
            name: 'customer',
            action: $action,
            children: [
                $this->fields->text(
                    'name',
                    $i18n->translate('common.name'),
                    required: true,
                    maxLength: 120,
                    autocomplete: 'name',
                ),
                $this->fields->email('email', $i18n->translate('common.email'), required: true, attributes: [
                    'maxlength' => '190',
                ]),
                $this->fields->choice(
                    'status',
                    $i18n->translate('common.status'),
                    ['active' => $i18n->translate('status.active'), 'archived' => $i18n->translate('status.archived')],
                    required: true,
                    emptyLabel: null,
                ),
                $this->fields->hidden('_csrf'),
            ],
            actions: [new SubmitAction('save', $i18n->translate('common.save'))],
        )->withState($state);
    }
}
