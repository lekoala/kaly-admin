<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Http\ConflictException;
use Demo\I18n\Feedback;
use Demo\Products\DuplicateSkuException;
use Demo\Products\Product;
use Demo\Products\ProductForm;
use Demo\Products\ProductInput;
use Demo\Products\ProductRepository;
use Kaly\Admin\AdminController;
use Kaly\Admin\AdminServices;
use Kaly\Admin\Form\FormContext;
use Kaly\Core\Feedback\Message;
use Kaly\Forms\FormError;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\Http\Input\InputResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Product detail, shared create/edit form and explicit deactivation. Product
 * list transports stay in ProductsController; this controller owns the record
 * operations and their permission checks.
 */
final class ProductController extends AdminController
{
    public function __construct(
        ServerRequestInterface $request,
        AdminServices $admin,
        private readonly ProductRepository $products,
        private readonly ProductForm $form,
    ) {
        parent::__construct($request, $admin);
    }

    public function show(string $id): View
    {
        return $this->view('admin/product', ['product' => $this->find($id), 'messages' => $this->messages()]);
    }

    public function create(): View
    {
        $this->requirePermission(Permission::ProductsCreate);

        return $this->formView(null, $this->formContext([self::class, 'create']));
    }

    public function createPost(): View
    {
        $this->requirePermission(Permission::ProductsCreate);
        $context = $this->formContext([self::class, 'create']);
        $result = $this->input(ProductInput::class);

        if (!$result->isValid()) {
            return $this->formView(null, $context->withSubmission($result));
        }

        $input = $result->require();
        try {
            $product = $this->products->create($this->tenant(), $input->sku, $input->name, $input->priceCents);
        } catch (DuplicateSkuException) {
            return $this->formView(null, $this->duplicateSku($context, $result));
        }

        $this->flash(Message::success(Feedback::ProductCreated));
        $this->redirectFor([self::class, 'show'], [$product->id]);
    }

    public function edit(string $id): View
    {
        $this->requirePermission(Permission::ProductsUpdate);

        return $this->formView($this->find($id), $this->formContext([self::class, 'edit'], [$id]));
    }

    public function editPost(string $id): View
    {
        $this->requirePermission(Permission::ProductsUpdate);
        $product = $this->find($id);
        $context = $this->formContext([self::class, 'edit'], [$id]);
        $result = $this->input(ProductInput::class);

        if (!$result->isValid()) {
            return $this->formView($product, $context->withSubmission($result));
        }

        $input = $result->require();
        try {
            $updated = $this->products->update($id, $this->tenant(), $input->sku, $input->name, $input->priceCents);
        } catch (DuplicateSkuException) {
            return $this->formView($product, $this->duplicateSku($context, $result));
        }
        if (!$updated) {
            throw new NotFoundException();
        }

        $this->flash(Message::success(Feedback::ProductSaved));
        $this->redirectFor([self::class, 'show'], [$id]);
    }

    public function deactivate(string $id): View
    {
        $this->requirePermission(Permission::ProductsDeactivate);

        return $this->view('admin/product-deactivate', [
            'product' => $this->find($id),
            'messages' => $this->messages(),
        ]);
    }

    public function deactivatePost(string $id): never
    {
        $this->requirePermission(Permission::ProductsDeactivate);
        $product = $this->find($id);

        if ($product->status === 'inactive') {
            throw new ConflictException($this->i18n()->translate('products.already_inactive'));
        }
        if (!$this->products->deactivate($id, $this->tenant())) {
            throw new ConflictException($this->i18n()->translate('products.deactivate_failed'));
        }

        $this->flash(Message::success(Feedback::ProductDeactivated));
        $this->redirectFor([self::class, 'show'], [$id]);
    }

    private function formView(?Product $product, FormContext $context): View
    {
        return $this->view(
            'admin/product-form',
            ['product' => $product, 'form' => $this->form->create($context, $product)],
            $context->status,
        );
    }

    /**
     * The repository, not the input DTO, knows that a SKU is taken.
     *
     * @param InputResult<ProductInput> $result
     */
    private function duplicateSku(FormContext $context, InputResult $result): FormContext
    {
        return $context->withSubmission(
            $result,
            new FormError($context->i18n->translate('products.duplicate_sku'), field: 'sku', code: 'duplicate_sku'),
        );
    }

    private function find(string $id): Product
    {
        if (preg_match('/^[A-Za-z0-9-]+$/', $id) !== 1) {
            throw new NotFoundException();
        }
        $product = $this->products->find($id, $this->tenant());
        if ($product === null) {
            throw new NotFoundException();
        }

        return $product;
    }

    private function tenant(): string
    {
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }
}
