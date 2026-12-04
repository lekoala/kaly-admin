<?php

declare(strict_types=1);

use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;
use Kaly\Http\Exception\BadRequestException;

use function Kaly\Tests\expect;
use function Kaly\Tests\test;

function listSpec(): ListSpec
{
    return new ListSpec(
        sortable: ['id', 'name', 'status', 'email'],
        filters: [
            'status' => ['eq', 'neq', 'in', 'empty'],
            'name' => ['contains', 'startsWith'],
        ],
        defaultSort: 'id',
        defaultPageSize: 10,
        maxPageSize: 25,
    );
}

return [
    test('Q01.defaults', static function (): void {
        $query = ListQuery::fromQuery([], listSpec());

        expect($query->page)->toBe(1);
        expect($query->pageSize)->toBe(10);
        expect($query->search)->toBe('');
        expect($query->sort[0]->field)->toBe('id');
        expect($query->sort[0]->direction)->toBe('asc');
        expect($query->filters)->toBe([]);
        expect($query->offset())->toBe(0);

        $capped = ListQuery::fromQuery(['page' => '3', 'pageSize' => '999'], listSpec());
        expect($capped->pageSize)->toBe(25);
        expect($capped->offset())->toBe(50);

        $canonical = ListQuery::fromQuery([
            'page' => '2',
            'pageSize' => '5',
            'search' => 'ada',
            'sort' => [['field' => 'name', 'direction' => 'desc']],
            'filters' => ['status' => ['operator' => 'eq', 'value' => 'active']],
        ], listSpec());
        expect($canonical->toArray())->toBe([
            'page' => 2,
            'pageSize' => 5,
            'sort' => [['field' => 'name', 'direction' => 'desc']],
            'search' => 'ada',
            'filters' => ['status' => ['operator' => 'eq', 'value' => 'active']],
        ]);
    }),

    test('Q01.filters', static function (): void {
        $query = ListQuery::fromQuery([
            'sort' => [
                ['field' => 'status', 'direction' => 'asc'],
                ['field' => 'name'],
            ],
        ], listSpec());
        expect(array_map(static fn($sort): string => $sort->field, $query->sort))->toBe(['status', 'name']);
        expect($query->sort[1]->direction)->toBe('asc');

        $filters = ListQuery::fromQuery([
            'filters' => [
                'status' => ['operator' => 'in', 'value' => ['active', 'archived']],
                'name' => ['operator' => 'contains', 'value' => 'ada'],
            ],
        ], listSpec());
        expect($filters->filters['status']->value)->toBe(['active', 'archived']);
        expect($filters->filters['name']->value)->toBe('ada');

        $empty = ListQuery::fromQuery(['filters' => ['status' => ['operator' => 'empty']]], listSpec());
        expect($empty->filters['status']->operator)->toBe('empty');
        expect($empty->filters['status']->value)->toBe('');
    }),

    test('Q02.parser', static function (): void {
        $cases = [
            'unknown key' => ['unknown' => '1'],
            'unknown sort field' => ['sort' => [['field' => 'password']]],
            'unknown sort key' => ['sort' => [['field' => 'id', 'extra' => '1']]],
            'bad direction' => ['sort' => [['field' => 'id', 'direction' => 'sideways']]],
            'duplicate sort' => ['sort' => [['field' => 'id'], ['field' => 'id']]],
            'too many sorts' => [
                'sort' => [['field' => 'id'], ['field' => 'name'], ['field' => 'status'], ['field' => 'email']],
            ],
            'unknown filter' => ['filters' => ['tenant' => ['operator' => 'eq', 'value' => 'b']]],
            'unsupported operator' => ['filters' => ['status' => ['operator' => 'contains', 'value' => 'a']]],
            'unknown filter key' => ['filters' => ['status' => ['operator' => 'eq', 'value' => 'a', 'sql' => 'x']]],
            'missing in value' => ['filters' => ['status' => ['operator' => 'in']]],
            'bad page' => ['page' => '0'],
            'bad page size' => ['pageSize' => 'x'],
            'long search' => ['search' => str_repeat('a', 201)],
            'sort not a list' => ['sort' => 'name'],
            'filters not a map' => ['filters' => 'status'],
        ];

        foreach ($cases as $label => $raw) {
            expect(static fn() => ListQuery::fromQuery($raw, listSpec()))->toThrow(BadRequestException::class);
        }
    }),
    test('P07', static function (): void {
        $column = new ListColumn('updatedAt', 'Updated', format: 'datetime', align: 'end');
        expect($column->format)->toBe('datetime');
        expect(static fn() => new ListColumn('price', 'Price', format: 'currency'))
            ->toThrow(InvalidArgumentException::class);
        expect(static fn() => new ListColumn('price', 'Price', align: 'right'))
            ->toThrow(InvalidArgumentException::class);
    }),
];
