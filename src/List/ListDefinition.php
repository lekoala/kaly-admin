<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

/**
 * Application-owned description of one standard list page. Columns, filters,
 * actions, routes and text are explicit; the responder never discovers them.
 */
final readonly class ListDefinition
{
    /**
     * @param list<ListColumn> $columns
     * @param array<string,list<array{value:string,text:string}>> $filterOptions
     * @param list<ListAction> $rowActions
     * @param list<array{label:string,href:string,intent?:string}> $headerActions
     */
    public function __construct(
        public string $nav,
        public string $title,
        public string $description,
        public string $route,
        public array $columns,
        public ?string $endpoint = null,
        public array $filterOptions = [],
        public array $rowActions = [],
        public array $headerActions = [],
        public string $template = '@admin/list',
        public bool $remote = true,
        public bool $searchable = true,
        public bool $filterable = true,
        public bool $initialState = true,
        public string $emptyText = 'No rows match this query.',
    ) {}
}
