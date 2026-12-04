<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

/**
 * One authorized page of rows plus the total of matching rows.
 *
 * The resource builds the rows it is allowed to expose; the admin layer never
 * reads a domain object by reflection.
 */
final readonly class ListPage
{
    /**
     * @param list<array<string,mixed>> $rows Projected rows, ready for HTML or JSON
     */
    public function __construct(
        public array $rows,
        public int $total,
        public ListQuery $query,
    ) {}

    public function hasMore(): bool
    {
        return ($this->query->page * $this->query->pageSize) < $this->total;
    }

    public function pageCount(): int
    {
        return max(1, (int) ceil($this->total / $this->query->pageSize));
    }

    /**
     * The data-grid response contract (`{rows, total}`), with a little metadata
     * for the enhanced controls.
     *
     * @param array<string,mixed> $meta
     * @return array<string,mixed>
     */
    public function toArray(array $meta = []): array
    {
        return [
            'rows' => $this->rows,
            'total' => $this->total,
            'hasMore' => $this->hasMore(),
            'meta' => $meta
                + [
                    'page' => $this->query->page,
                    'pageSize' => $this->query->pageSize,
                ],
        ];
    }

    /**
     * The declarative data-grid state block: the query that produced this page
     * and the page itself. Rendering it avoids the enhanced grid's duplicate
     * first request and keeps the server-rendered fallback in sync.
     *
     * @param array<string,mixed> $meta Same metadata as the JSON endpoint
     * @return array{initialQuery:array<string,mixed>,initialResult:array<string,mixed>}
     */
    public function toInitialState(array $meta = []): array
    {
        return [
            'initialQuery' => $this->query->toArray(),
            'initialResult' => $this->toArray($meta),
        ];
    }
}
