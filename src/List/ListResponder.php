<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

use Kaly\Admin\Shell;
use Kaly\Core\HttpContext;
use Kaly\Http\JsonResult;
use Kaly\View\View;

/**
 * The single HTML/JSON boundary for standard lists. The application still
 * loads rows, enforces permissions and supplies every column/action; this
 * class only makes the two transports and the data-grid wiring agree.
 */
final readonly class ListResponder
{
    public function __construct(
        private Shell $shell,
    ) {}

    /**
     * @param array<string,mixed> $meta
     * @param list<array{type:string,message:string}> $messages
     */
    public function view(
        HttpContext $ctx,
        ListDefinition $definition,
        ListQuery $query,
        ?ListPage $page,
        array $meta = [],
        ?string $error = null,
        array $messages = [],
        int $status = 200,
    ): View {
        if ($page !== null) {
            $page = $this->decorate($definition, $page);
        }

        return View::of(
            $definition->template,
            [
                'shell' => $this->shell,
                'definition' => $definition,
                'endpoint' => $definition->endpointUrl($ctx),
                'query' => $query,
                'page' => $page,
                'meta' => $meta,
                'error' => $error,
                'messages' => $messages,
            ],
            $status,
        );
    }

    /**
     * @param array<string,mixed> $meta
     */
    public function data(ListDefinition $definition, ListPage $page, array $meta = []): JsonResult
    {
        return JsonResult::of($this->decorate($definition, $page)->toArray($meta), headers: [
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Local rows (no JSON endpoint). They still use the same table and actions;
     * data-grid consumes the rendered table as its local dataset.
     *
     * @param list<array<string,mixed>> $rows
     * @param array<string,mixed> $meta
     * @param list<array{type:string,message:string}> $messages
     */
    public function local(
        HttpContext $ctx,
        ListDefinition $definition,
        array $rows,
        array $meta = [],
        array $messages = [],
    ): View {
        $query = new ListQuery(1, 25, '', [], []);

        return $this->view(
            $ctx,
            $definition,
            $query,
            new ListPage($rows, count($rows), $query),
            $meta,
            messages: $messages,
        );
    }

    /**
     * @param array<string,list<array{value:string,text:string}>> $filters
     * @return array<string,mixed>
     */
    public function meta(?int $unfilteredTotal, array $filters = []): array
    {
        $meta = [];
        if ($unfilteredTotal !== null) {
            $meta['unfilteredTotal'] = $unfilteredTotal;
        }
        if ($filters !== []) {
            $meta['filters'] = $filters;
        }

        return $meta;
    }

    /**
     * Add only the actions that are visible for each row, in the shape
     * data-grid reads from `row.$actions`.
     */
    private function decorate(ListDefinition $definition, ListPage $page): ListPage
    {
        $rows = [];
        foreach ($page->rows as $row) {
            $actions = [];
            foreach ($definition->rowActions as $action) {
                if ($action->isVisible($row)) {
                    $actions[] = $action->toGridAction($row);
                }
            }
            if ($actions !== []) {
                $row['$actions'] = $actions;
            }
            $rows[] = $row;
        }

        return new ListPage($rows, $page->total, $page->query);
    }
}
