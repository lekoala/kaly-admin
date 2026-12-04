<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Demo\Customers\CustomerRepository;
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
 * One explicit read model and one standard list. The same query and row
 * actions drive the server-rendered fallback and the data-grid endpoint.
 */
final class CustomersController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly CustomerRepository $customers,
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
        return new ListDefinition(
            nav: 'admin:customers',
            title: 'Customers',
            description: 'Tenant-scoped customer list. The same query feeds the server-rendered table and the JSON endpoint.',
            route: 'admin:customers',
            endpoint: 'admin:customers:data',
            columns: [
                new ListColumn('id', 'ID'),
                new ListColumn('name', 'Name'),
                new ListColumn('email', 'Email'),
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
                new ListColumn('updatedAt', 'Updated', cellTemplate: '@admin/_list-time'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'active', 'text' => 'Active'],
                    ['value' => 'archived', 'text' => 'Archived'],
                ],
            ],
            rowActions: [
                new ListAction(
                    name: 'view',
                    label: 'View',
                    href: fn(array $row): string => $this->ctx()->url('admin:customers:show', [
                        'id' => (string) ($row['id'] ?? ''),
                    ]),
                ),
            ],
            emptyText: 'No customers match this query.',
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function meta(ListDefinition $definition): array
    {
        return $this->lists->meta($this->customers->countAll($this->tenant()), $definition->filterOptions);
    }

    /**
     * @return array{0:ListQuery,1:ListPage}
     */
    private function page(): array
    {
        $query = ListQuery::fromQuery($this->request->getQueryParams(), CustomerRepository::listSpec());
        $page = $this->customers->list($this->tenant(), $query);

        return [$query, $page];
    }

    private function tenant(): string
    {
        $principal = $this->ctx()->auth()->principal();

        // The guard has already authenticated; this keeps a misconfigured
        // identity from silently listing another tenant's rows.
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }
}
