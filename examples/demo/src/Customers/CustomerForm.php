<?php

declare(strict_types=1);

namespace Demo\Customers;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;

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
                $this->fields->text('name', 'Name', required: true, maxLength: 120, autocomplete: 'name'),
                $this->fields->email('email', 'Email', required: true, attributes: ['maxlength' => '190']),
                $this->fields->choice(
                    'status',
                    'Status',
                    ['active' => 'Active', 'archived' => 'Archived'],
                    required: true,
                    emptyLabel: null,
                ),
                $this->fields->hidden('_csrf'),
            ],
            actions: [new SubmitAction('save', 'Save')],
        )->withState($state);
    }
}
