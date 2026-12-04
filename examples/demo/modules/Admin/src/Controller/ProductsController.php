<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Products\ProductRepository;
use Kaly\Admin\List\ListAction;
use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListDefinition;
use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListResponder;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\JsonResult;
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\TranslatorInterface;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Product list and data-grid endpoint. Product detail, forms and actions stay
 * in ProductController; both use convention routing and the same permission
 * checks.
 */
final class ProductsController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly ProductRepository $products,
        private readonly ListResponder $lists,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        [$query, $page] = $this->page();
        $definition = $this->definition();

        return $this->lists->view($this->ctx(), $definition, $query, $page, $this->meta($definition));
    }

    public function data(): JsonResult
    {
        [, $page] = $this->page();
        $definition = $this->definition();

        return $this->lists->data($definition, $page, $this->meta($definition));
    }

    private function definition(): ListDefinition
    {
        $t = $this->i18n();
        $actions = [
            new ListAction(
                name: 'view',
                label: $t->translate('common.view'),
                href: fn(array $row): string => $this->ctx()->urlFor([
                    ProductController::class,
                    'show',
                ], [
                    (string) ($row['id'] ?? ''),
                ]),
                default: true,
            ),
        ];

        if ($this->ctx()->auth()->allows(Permission::ProductsUpdate)) {
            $actions[] = new ListAction(
                name: 'edit',
                label: $t->translate('common.edit'),
                href: fn(array $row): string => $this->ctx()->urlFor([ProductController::class, 'edit'], [
                    (string) ($row['id'] ?? ''),
                ]),
            );
        }

        if ($this->ctx()->auth()->allows(Permission::ProductsDeactivate)) {
            $actions[] = new ListAction(
                name: 'deactivate',
                label: $t->translate('products.deactivate'),
                href: fn(array $row): string => $this->ctx()->urlFor([ProductController::class, 'deactivate'], [
                    (string) ($row['id'] ?? ''),
                ]),
                intent: 'danger',
                visible: static fn(array $row): bool => ($row['status'] ?? null) === 'active',
            );
        }

        $headerActions = [];
        if ($this->ctx()->auth()->allows(Permission::ProductsCreate)) {
            $headerActions[] = [
                'label' => $t->translate('products.new'),
                'href' => $this->ctx()->urlFor([ProductController::class, 'create']),
                'intent' => 'primary',
                'icon' => 'plus',
            ];
        }

        return new ListDefinition(
            nav: 'products',
            title: $t->translate('products.title'),
            description: $t->translate('products.lede'),
            endpoint: [self::class, 'data'],
            columns: [
                new ListColumn('id', $t->translate('common.id')),
                new ListColumn('sku', $t->translate('products.sku')),
                new ListColumn('name', $t->translate('common.name')),
                new ListColumn('price', $t->translate('products.price'), align: 'end'),
                new ListColumn(
                    'status',
                    $t->translate('common.status'),
                    filter: 'select',
                    cellTemplate: '@admin/_list-status',
                ),
                new ListColumn('updatedAt', $t->translate('common.updated'), format: 'datetime'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'active', 'text' => $t->translate('status.active')],
                    ['value' => 'inactive', 'text' => $t->translate('status.inactive')],
                ],
            ],
            rowActions: $actions,
            headerActions: $headerActions,
            emptyText: $t->translate('products.empty'),
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function meta(ListDefinition $definition): array
    {
        return $this->lists->meta($this->products->countAll($this->tenant()), $definition->filterOptions);
    }

    /**
     * @return array{0:ListQuery,1:ListPage}
     */
    private function page(): array
    {
        $query = ListQuery::fromQuery($this->request->getQueryParams(), ProductRepository::listSpec());
        $page = $this->products->list($this->tenant(), $query);

        return [$query, $page];
    }

    private function tenant(): string
    {
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }

    private function i18n(): LocalizedTranslator
    {
        return new LocalizedTranslator($this->translator, $this->ctx()->locale());
    }
}
