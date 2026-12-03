<?php

declare(strict_types=1);

namespace Demo\Products;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;

/**
 * One presentation definition for both create and edit. The action and the
 * initial values differ; the fields, labels and validation hints do not.
 */
final readonly class ProductForm
{
    public function __construct(
        private FormFactory $forms,
        private Fields $fields,
    ) {}

    public function build(
        string $action,
        #[\SensitiveParameter]
        string $csrfToken,
        ?Product $product,
        ?FormState $state = null,
    ): Form {
        $state ??= FormState::from(values: [
            'sku' => $product?->sku ?? '',
            'name' => $product?->name ?? '',
            'priceCents' => $product?->priceCents ?? 0,
            '_csrf' => $csrfToken,
        ]);

        return $this->forms->create(
            name: 'product',
            action: $action,
            children: [
                $this->fields->text('sku', 'SKU', required: true, maxLength: 40),
                $this->fields->text('name', 'Name', required: true, maxLength: 120),
                $this->fields->numeric('priceCents', 'Price (cents)', required: true, min: 0, max: 10_000_000),
                $this->fields->hidden('_csrf'),
            ],
            actions: [new SubmitAction('save', 'Save product')],
        )->withState($state);
    }
}
