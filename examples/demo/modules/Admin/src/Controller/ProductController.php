<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Forms\FormErrors;
use Demo\Http\ConflictException;
use Demo\I18n\Feedback;
use Demo\Products\DuplicateSkuException;
use Demo\Products\Product;
use Demo\Products\ProductForm;
use Demo\Products\ProductInput;
use Demo\Products\ProductRepository;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Core\Feedback\Flash;
use Kaly\Core\Feedback\Message;
use Kaly\Forms\FormError;
use Kaly\Forms\FormState;
use Kaly\Http\Csrf\Csrf;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\Http\Exception\RedirectException;
use Kaly\Http\Input\InputMapperInterface;
use Kaly\Http\Input\InputResult;
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\TranslatorInterface;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Product detail, shared create/edit form and explicit deactivation. Product
 * list transports stay in ProductsController; this controller owns the record
 * operations and their permission checks.
 */
final class ProductController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly ProductRepository $products,
        private readonly ProductForm $form,
        private readonly InputMapperInterface $inputs,
        private readonly FormErrors $formErrors,
        private readonly Csrf $csrf,
        private readonly Flash $flash,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct($request);
    }

    public function show(string $id): View
    {
        return View::of('admin/product', [
            'shell' => $this->shell,
            'product' => $this->find($id),
            'messages' => $this->flash->consume($this->ctx()->session()),
        ]);
    }

    public function create(): View
    {
        $this->requirePermission(Permission::ProductsCreate);

        return View::of('admin/product-form', [
            'shell' => $this->shell,
            'product' => null,
            'form' => $this->form->build($this->i18n(), $this->createUrl(), $this->csrfToken(), null),
        ]);
    }

    public function createPost(): View
    {
        $this->requirePermission(Permission::ProductsCreate);
        $result = $this->inputs->mapResult($this->request, ProductInput::class);
        $token = $this->csrfToken();

        if (!$result->isValid()) {
            return $this->formError($result, null, $token, 422);
        }

        $input = $result->require();
        try {
            $product = $this->products->create($this->tenant(), $input->sku, $input->name, $input->priceCents);
        } catch (DuplicateSkuException) {
            return $this->duplicateSku($result, null, $token);
        }

        $this->flash->add($this->ctx()->session(), Message::success(Feedback::ProductCreated));
        throw new RedirectException(
            $this->ctx()->urlFor([self::class, 'show'], [$product->id]),
            RedirectException::OTHER_REDIRECT,
        );
    }

    public function edit(string $id): View
    {
        $this->requirePermission(Permission::ProductsUpdate);
        $product = $this->find($id);

        return View::of('admin/product-form', [
            'shell' => $this->shell,
            'product' => $product,
            'form' => $this->form->build($this->i18n(), $this->editUrl($id), $this->csrfToken(), $product),
        ]);
    }

    public function editPost(string $id): View
    {
        $this->requirePermission(Permission::ProductsUpdate);
        $product = $this->find($id);
        $result = $this->inputs->mapResult($this->request, ProductInput::class);
        $token = $this->csrfToken();

        if (!$result->isValid()) {
            return $this->formError($result, $product, $token, 422);
        }

        $input = $result->require();
        try {
            $updated = $this->products->update($id, $this->tenant(), $input->sku, $input->name, $input->priceCents);
        } catch (DuplicateSkuException) {
            return $this->duplicateSku($result, $product, $token);
        }
        if (!$updated) {
            throw new NotFoundException();
        }

        $this->flash->add($this->ctx()->session(), Message::success(Feedback::ProductSaved));
        throw new RedirectException(
            $this->ctx()->urlFor([self::class, 'show'], [$id]),
            RedirectException::OTHER_REDIRECT,
        );
    }

    public function deactivate(string $id): View
    {
        $this->requirePermission(Permission::ProductsDeactivate);

        return View::of('admin/product-deactivate', [
            'shell' => $this->shell,
            'product' => $this->find($id),
            'messages' => $this->flash->consume($this->ctx()->session()),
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

        $this->flash->add($this->ctx()->session(), Message::success(Feedback::ProductDeactivated));
        throw new RedirectException(
            $this->ctx()->urlFor([self::class, 'show'], [$id]),
            RedirectException::OTHER_REDIRECT,
        );
    }

    private function formError(
        InputResult $result,
        ?Product $product,
        #[\SensitiveParameter]
        string $token,
        int $status,
    ): View {
        $state = FormState::from(
            values: [...$this->submittedValues($result, $product), '_csrf' => $token],
            errors: $this->formErrors->fromValidation($result->validation(), $this->ctx()->locale()),
        );

        return $this->renderForm($product, $state, $status);
    }

    private function duplicateSku(InputResult $result, ?Product $product, #[\SensitiveParameter] string $token): View
    {
        $state = FormState::from(values: [...$this->submittedValues($result, $product), '_csrf' => $token], errors: [
            ...$this->formErrors->fromValidation($result->validation(), $this->ctx()->locale()),
            new FormError(
                message: $this->i18n()->translate('products.duplicate_sku'),
                field: 'sku',
                code: 'duplicate_sku',
            ),
        ]);

        return $this->renderForm($product, $state, 422);
    }

    private function renderForm(?Product $product, FormState $state, int $status): View
    {
        $action = $product === null ? $this->createUrl() : $this->editUrl($product->id);

        return View::of(
            'admin/product-form',
            [
                'shell' => $this->shell,
                'product' => $product,
                'form' => $this->form->build($this->i18n(), $action, $this->csrfToken(), $product, $state),
            ],
            $status,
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

    private function requirePermission(Permission $permission): void
    {
        if (!$this->ctx()->auth()->allows($permission)) {
            throw new ForbiddenException();
        }
    }

    private function tenant(): string
    {
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }

    private function createUrl(): string
    {
        return $this->ctx()->urlFor([self::class, 'create']);
    }

    private function editUrl(string $id): string
    {
        return $this->ctx()->urlFor([self::class, 'edit'], [$id]);
    }

    private function csrfToken(): string
    {
        return $this->csrf->token($this->ctx()->session());
    }

    /**
     * @return array{sku:string|int,name:string|int,priceCents:string|int}
     */
    private function submittedValues(InputResult $result, ?Product $product): array
    {
        $values = $result->values();
        $submitted = static function (string $key, string|int $default) use ($values): string|int {
            $value = $values[$key] ?? null;

            return is_string($value) || is_int($value) ? $value : $default;
        };

        return [
            'sku' => $submitted('sku', $product?->sku ?? ''),
            'name' => $submitted('name', $product?->name ?? ''),
            'priceCents' => $submitted('priceCents', $product?->priceCents ?? 0),
        ];
    }

    private function i18n(): LocalizedTranslator
    {
        return new LocalizedTranslator($this->translator, $this->ctx()->locale());
    }
}
