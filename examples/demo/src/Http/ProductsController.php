<?php

declare(strict_types=1);

namespace Demo\Http;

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
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Product list transports. The layout is the standard list responder; product
 * permissions, filters and row actions stay explicit application code.
 */
final class ProductsController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly ProductRepository $products,
        private readonly ListResponder $lists,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        [$query, $page] = $this->page();
        $definition = $this->definition();

        return $this->lists->view($definition, $query, $page, $this->meta($definition));
    }

    public function data(): JsonResult
    {
        [, $page] = $this->page();
        $definition = $this->definition();

        return $this->lists->data($definition, $page, $this->meta($definition));
    }

    private function definition(): ListDefinition
    {
        $actions = [
            new ListAction(
                name: 'view',
                label: 'View',
                href: fn(array $row): string => $this->ctx()->url('admin:products:show', [
                    'id' => (string) ($row['id'] ?? ''),
                ]),
            ),
        ];

        if ($this->ctx()->auth()->allows(Permission::PRODUCTS_UPDATE)) {
            $actions[] = new ListAction(
                name: 'edit',
                label: 'Edit',
                href: fn(array $row): string => $this->ctx()->url('admin:products:edit', [
                    'id' => (string) ($row['id'] ?? ''),
                ]),
            );
        }

        if ($this->ctx()->auth()->allows(Permission::PRODUCTS_DEACTIVATE)) {
            $actions[] = new ListAction(
                name: 'deactivate',
                label: 'Deactivate',
                href: fn(array $row): string => $this->ctx()->url('admin:products:deactivate', [
                    'id' => (string) ($row['id'] ?? ''),
                ]),
                intent: 'danger',
                visible: static fn(array $row): bool => ($row['status'] ?? null) === 'active',
            );
        }

        $headerActions = [];
        if ($this->ctx()->auth()->allows(Permission::PRODUCTS_CREATE)) {
            $headerActions[] = [
                'label' => 'New product',
                'href' => $this->ctx()->url('admin:products:new'),
                'intent' => 'primary',
            ];
        }

        return new ListDefinition(
            nav: 'admin:products',
            title: 'Products',
            description: 'Tenant-scoped catalogue with the same list transport as customers.',
            route: 'admin:products',
            endpoint: 'admin:products:data',
            columns: [
                new ListColumn('id', 'ID'),
                new ListColumn('sku', 'SKU'),
                new ListColumn('name', 'Name'),
                new ListColumn('price', 'Price'),
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
                new ListColumn('updatedAt', 'Updated', cellTemplate: '@admin/_list-time'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'active', 'text' => 'Active'],
                    ['value' => 'inactive', 'text' => 'Inactive'],
                ],
            ],
            rowActions: $actions,
            headerActions: $headerActions,
            emptyText: 'No products match this query.',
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
}
