<?php

declare(strict_types=1);

namespace Demo\Customers;

use Kaly\Admin\Form\AdminForms;
use Kaly\Admin\Form\FormContext;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;

/**
 * Presentation only: the fields, labels and initial values of the customer
 * form. CustomerInput stays the request schema.
 */
final readonly class CustomerForm
{
    public function __construct(
        private AdminForms $forms,
        private Fields $fields,
    ) {}

    public function create(FormContext $context, Customer $customer): Form
    {
        $t = $context->i18n;

        return $this->forms->post(
            $context,
            'customer',
            [
                $this->fields->text(
                    'name',
                    $t->translate('common.name'),
                    required: true,
                    maxLength: 120,
                    autocomplete: 'name',
                ),
                $this->fields->email('email', $t->translate('common.email'), required: true, attributes: [
                    'maxlength' => '190',
                ]),
                $this->fields->choice(
                    'status',
                    $t->translate('common.status'),
                    ['active' => $t->translate('status.active'), 'archived' => $t->translate('status.archived')],
                    required: true,
                    emptyLabel: null,
                ),
            ],
            ['name' => $customer->name, 'email' => $customer->email, 'status' => $customer->status],
        );
    }
}
