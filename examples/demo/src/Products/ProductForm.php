<?php

declare(strict_types=1);

namespace Demo\Products;

use Kaly\Admin\Form\AdminForms;
use Kaly\Admin\Form\FormContext;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;

/**
 * One presentation definition for both create and edit. The destination and
 * the initial values differ; the fields, labels and validation hints do not.
 */
final readonly class ProductForm
{
    public function __construct(
        private AdminForms $forms,
        private Fields $fields,
    ) {}

    public function create(FormContext $context, ?Product $product = null): Form
    {
        $t = $context->i18n;

        return $this->forms->post(
            $context,
            'product',
            [
                $this->fields->text('sku', $t->translate('products.sku'), required: true, maxLength: 40),
                $this->fields->text('name', $t->translate('common.name'), required: true, maxLength: 120),
                $this->fields->numeric(
                    'priceCents',
                    $t->translate('products.price_cents'),
                    required: true,
                    min: 0,
                    max: 10_000_000,
                ),
            ],
            [
                'sku' => $product?->sku ?? '',
                'name' => $product?->name ?? '',
                'priceCents' => $product?->priceCents ?? 0,
            ],
            submit: $t->translate('products.save'),
        );
    }
}
