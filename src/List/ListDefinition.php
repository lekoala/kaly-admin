<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

use Kaly\Core\HttpContext;

/**
 * Application-owned description of one standard list page. Columns, filters,
 * actions and text are explicit; the responder never discovers them.
 */
final readonly class ListDefinition
{
    /**
     * @param string $nav Stable navigation key, independent from route names
     * @param list<ListColumn> $columns
     * @param string|array<mixed>|null $endpoint Named route or controller/action destination
     * @param array<string,list<array{value:string,text:string}>> $filterOptions
     * @param list<ListAction> $rowActions
     * @param list<array{label:string,href:string,intent?:string,icon?:string}> $headerActions
     */
    public function __construct(
        public string $nav,
        public string $title,
        public string $description,
        public array $columns,
        public string|array|null $endpoint = null,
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

    /**
     * The data-grid endpoint as a URL for this request, or null for a local list.
     */
    public function endpointUrl(HttpContext $ctx): ?string
    {
        if ($this->endpoint === null) {
            return null;
        }

        return is_array($this->endpoint) ? $ctx->urlFor($this->endpoint) : $ctx->url($this->endpoint);
    }
}
