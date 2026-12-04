<?php

declare(strict_types=1);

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
    test('Q01: list query defaults, page size cap and canonical round-trip', static function (): void {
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

    test('Q01: sort toggles, multi-sort, in/between/empty filters are parsed', static function (): void {
        $query = ListQuery::fromQuery([
            'sort' => [
                ['field' => 'status', 'direction' => 'asc'],
                ['field' => 'name'],
            ],
        ], listSpec());
        expect(array_map(static fn($sort): string => $sort->field, $query->sort))->toBe(['status', 'name']);
        expect($query->sort[1]->direction)->toBe('asc');

        $toggled = $query->withSort('name');
        expect($toggled->sort[0]->field)->toBe('name');
        expect($toggled->sort)->toHaveCount(1);
        $toggledAgain = $toggled->withSort('name');
        expect($toggledAgain->sort[0]->direction)->toBe('desc');
        expect($toggledAgain->withPage(4)->page)->toBe(4);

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

    test('Q02: malformed list queries are rejected with a 400', static function (): void {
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
];
