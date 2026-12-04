<?php

declare(strict_types=1);

namespace Consumer\Items;

use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;

/**
 * Small application-owned source. It reuses the package query/page contracts
 * but knows nothing about the demo database or resources.
 */
final readonly class InMemoryItems
{
    /**
     * @param list<array{id:string,name:string,status:string,updatedAt:string}> $items
     */
    public function __construct(
        private array $items,
    ) {}

    public static function fixtures(): self
    {
        return new self([
            ['id' => 'item-1', 'name' => 'First item', 'status' => 'active', 'updatedAt' => '2026-12-01T10:00:00Z'],
            ['id' => 'item-2', 'name' => 'Second item', 'status' => 'inactive', 'updatedAt' => '2026-12-02T10:00:00Z'],
            ['id' => 'item-3', 'name' => 'Third item', 'status' => 'active', 'updatedAt' => '2026-12-03T10:00:00Z'],
        ]);
    }

    public static function listSpec(): ListSpec
    {
        return new ListSpec(
            sortable: ['id', 'name', 'status', 'updatedAt'],
            filters: ['status' => ['eq', 'neq'], 'name' => ['contains']],
            defaultSort: 'name',
            defaultPageSize: 2,
            maxPageSize: 20,
        );
    }

    public function list(ListQuery $query): ListPage
    {
        $rows = $this->items;
        if ($query->search !== '') {
            $needle = strtolower($query->search);
            $rows = array_values(array_filter(
                $rows,
                static fn(array $item): bool => str_contains(strtolower($item['name']), $needle),
            ));
        }
        foreach ($query->filters as $field => $filter) {
            $value = $filter->value;
            if (!is_string($value)) {
                continue;
            }
            $rows = array_values(array_filter($rows, static fn(array $item): bool => match ($filter->operator) {
                'eq' => $item[$field] === $value,
                'neq' => $item[$field] !== $value,
                'contains' => str_contains(strtolower($item[$field]), strtolower($value)),
                default => true,
            }));
        }
        usort($rows, static function (array $left, array $right) use ($query): int {
            foreach ($query->sort as $sort) {
                $comparison = $left[$sort->field] <=> $right[$sort->field];
                if ($comparison !== 0) {
                    return $sort->direction === 'desc' ? -$comparison : $comparison;
                }
            }

            return $left['id'] <=> $right['id'];
        });

        return new ListPage(
            array_slice($rows, $query->offset(), $query->pageSize),
            count($rows),
            $query,
        );
    }
}
