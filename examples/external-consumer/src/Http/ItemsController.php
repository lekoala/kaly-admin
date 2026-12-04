<?php

declare(strict_types=1);

namespace Consumer\Http;

use Consumer\Items\InMemoryItems;
use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListDefinition;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListResponder;
use Kaly\Core\AbstractController;
use Kaly\Http\JsonResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * AJAX-only remote list: the HTML action deliberately does not read the source.
 * The /data action owns loading, filtering and pagination.
 */
final class ItemsController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly InMemoryItems $items,
        private readonly ListResponder $lists,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $definition = $this->definition();

        return $this->lists->view(
            $definition,
            $this->query(),
            null,
            $this->lists->meta(null, $definition->filterOptions),
        );
    }

    public function data(): JsonResult
    {
        $definition = $this->definition();

        return $this->lists->data(
            $definition,
            $this->items->list($this->query()),
            $this->lists->meta(null, $definition->filterOptions),
        );
    }

    private function definition(): ListDefinition
    {
        return new ListDefinition(
            nav: 'admin:items',
            title: 'Items',
            description: 'AJAX-only remote list in a minimal external consumer.',
            route: 'admin:items',
            endpoint: 'admin:items:data',
            columns: [
                new ListColumn('id', 'ID'),
                new ListColumn('name', 'Name'),
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
                new ListColumn('updatedAt', 'Updated', cellTemplate: '@admin/_list-time'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'active', 'text' => 'Active'],
                    ['value' => 'inactive', 'text' => 'Inactive'],
                ],
            ],
            initialState: false,
            emptyText: 'No items match this query.',
        );
    }

    private function query(): ListQuery
    {
        return ListQuery::fromQuery($this->request->getQueryParams(), InMemoryItems::listSpec());
    }
}
