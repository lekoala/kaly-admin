<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

/**
 * @param array<string,mixed> $query
 */
function customerUrl(string $path, array $query): string
{
    return $path . '?' . http_build_query($query);
}

return [
    test('P02.customers', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin/customers')->response();

        expectResponse($response, 'customers')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('<title>Customers · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin/customers" aria-current="page"');
        expect(htmlInitialTotal($html))->toBe(5);
        expect(htmlInitialRowIds($html))->toBe(['c-1001', 'c-1003', 'c-1004', 'c-1002', 'c-1005']);
        expect($html)->notToContain('c-2001');
        expect($html)->notToContain('c-2004');
        expect($html)->toContain('\u003Cscript\u003Ealert');
        expect($html)->notToContain('<script>alert');
        expect($html)->toContain('data-grid.min.js');

        $first = jsonRows(jsonBody($demo->body('/admin/customers/data?pageSize=100')))[0] ?? [];
        $viewAction = is_array($first['$actions'][0] ?? null) ? $first['$actions'][0] : [];
        expect($viewAction['default'] ?? null)->toBeTrue();
    }),

    test('Q04', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $query = [
            'page' => 1,
            'pageSize' => 2,
            'sort' => [['field' => 'name', 'direction' => 'desc']],
            'filters' => ['status' => ['operator' => 'eq', 'value' => 'active']],
        ];

        $htmlResponse = $demo->client->get(customerUrl('/admin/customers', $query))->response();
        expectResponse($htmlResponse, 'html list')->toHaveStatus(200);
        $html = (string) $htmlResponse->getBody();

        $json = jsonBody($demo->body(customerUrl('/admin/customers/data', $query)));
        $jsonIds = array_map(jsonRowId(...), jsonRows($json));

        expect(htmlInitialTotal($html))->toBe(4);
        expect(htmlInitialRowIds($html))->toBe(['c-1005', 'c-1004']);
        expect(htmlInitialResult($html))->toBe($json);
        expect(htmlRowIds($html))->toBe([]);
        expect($jsonIds)->toBe(['c-1005', 'c-1004']);
        expect(jsonInt($json, 'total'))->toBe(4);
        expect(jsonInt(jsonMeta($json), 'unfilteredTotal'))->toBe(5);
        expect(jsonInt(jsonMeta($json), 'pageSize'))->toBe(2);
    }),

    test('R06', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $alice = jsonBody($demo->body('/admin/customers/data'));
        expect(jsonInt($alice, 'total'))->toBe(5);

        $search = $demo->body('/admin/customers?search=Ada');
        expect(htmlInitialTotal($search))->toBe(1);
        expect(htmlInitialRowIds($search))->toBe(['c-1001']);
        expect($search)->notToContain('c-2004');

        $json = jsonBody($demo->body('/admin/customers/data?search=Ada'));
        expect(jsonInt($json, 'total'))->toBe(1);

        $demo->signInAs('bob');
        $bob = jsonBody($demo->body('/admin/customers/data'));
        expect(jsonInt($bob, 'total'))->toBe(4);
        expect(jsonRowId(jsonRows(jsonBody($demo->body('/admin/customers/data?search=Ada')))[0]))->toBe('c-2004');
        expect($demo->body('/admin/customers'))->notToContain('c-1001');
    }),

    test('Q02.http', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse($demo->client->get('/admin/customers?unknown=1')->response(), 'unknown key')->toHaveStatus(400);
        expectResponse(
            $demo->client->get('/admin/customers?sort[0][field]=name;DROP%20TABLE%20customers')->response(),
            'unknown sort',
        )->toHaveStatus(400);
        expectResponse(
            $demo->client->get('/admin/customers?filters[tenant][operator]=eq&filters[tenant][value]=b')->response(),
            'unknown filter',
        )->toHaveStatus(400);
        expectResponse(
            $demo->client->get(
                '/admin/customers?filters[status][operator]=contains&filters[status][value]=act',
            )->response(),
            'unsupported operator',
        )->toHaveStatus(400);
        expectResponse($demo->client->get('/admin/customers?page=0')->response(), 'page zero')->toHaveStatus(400);
        expectResponse($demo->client->get('/admin/customers?pageSize=0')->response(), 'page size zero')->toHaveStatus(
            400,
        );
        expectResponse(
            $demo->client->get('/admin/customers?search=' . str_repeat('a', 201))->response(),
            'oversized search',
        )->toHaveStatus(400);

        $capped = $demo->client->get('/admin/customers?pageSize=9999')->response();
        expectResponse($capped, 'capped page size')->toHaveStatus(200);
        expect(htmlInitialQuery((string) $capped->getBody())['pageSize'])->toBe(100);
    }),

    test('Q03', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $injection = $demo->body('/admin/customers?search=' . rawurlencode("' OR 1=1 --"));
        expect(htmlInitialTotal($injection))->toBe(0);
        expect($injection)->toContain('No customers match this query.');

        expect(htmlInitialTotal($demo->body('/admin/customers?search=' . rawurlencode('%'))))->toBe(0);
        expect(htmlInitialTotal($demo->body(
            '/admin/customers?filters[name][operator]=contains&filters[name][value]=' . rawurlencode('%'),
        )))
            ->toBe(0);

        // The table is still intact after the hostile value.
        expect(htmlInitialTotal($demo->body('/admin/customers')))->toBe(5);
    }),

    test('Q05', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $empty = $demo->client->get('/admin/customers?search=nobody-by-that-name')->response();
        expectResponse($empty, 'empty search')->toHaveStatus(200);
        $emptyBody = (string) $empty->getBody();
        expect(htmlInitialTotal($emptyBody))->toBe(0);
        expect($emptyBody)->toContain('No customers match this query.');

        $beyond = $demo->client->get('/admin/customers?page=999')->response();
        expectResponse($beyond, 'out-of-range page')->toHaveStatus(200);
        $beyondBody = (string) $beyond->getBody();
        expect(htmlInitialTotal($beyondBody))->toBe(5);
        expect(htmlInitialRows($beyondBody))->toBe([]);

        $json = jsonBody($demo->body('/admin/customers/data?page=999'));
        expect(jsonRows($json))->toBe([]);
        expect(jsonInt($json, 'total'))->toBe(5);
    }),

    test('R03.list-data', static function (DemoApp $demo): void {
        expectResponse($demo->client->get('/admin/customers')->response(), 'anonymous html')->toHaveStatus(303);
        expectResponse($demo->client->get('/admin/customers/data')->response(), 'anonymous json')->toHaveStatus(303);

        $demo->signInAs('victor');
        expectResponse($demo->client->get('/admin/customers')->response(), 'no access html')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin/customers/data')->response(), 'no access json')->toHaveStatus(403);

        $demo->signInAs('rita');
        expectResponse($demo->client->get('/admin/customers')->response(), 'reader html')->toHaveStatus(200);
        expectResponse($demo->client->get('/admin/customers/data')->response(), 'reader json')->toHaveStatus(200);
    }),

    test('U01.script', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $html = $demo->body('/admin/customers');
        expect($html)->toContain('<table class="table"');
        expect($html)->toContain('<data-grid');
        expect($html)->toContain('src="/admin/customers/data"');
        expect($html)->toContain('/admin/vendor/data-grid/3.12.0/data-grid.min.js');
        expect($html)->toContain('/admin/vendor/data-grid/3.12.0/theme-actual.css');
        expect($html)->toContain('<noscript>');
        expect($html)->toContain('This administration interface requires JavaScript.');
        expect($html)->notToContain('name="sort[0][field]"');
        expect($html)->toContain('\u003Cscript\u003Ealert');
        expect(htmlRowIds($html))->toBe([]);
        expectResponse($demo->client->get('/admin/customers/grid')->response(), 'removed grid route')->toHaveStatus(
            404,
        );
    }),

    test('U01.grid', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $query = 'page=2&pageSize=2&sort[0][field]=name&sort[0][direction]=desc&filters[status][value]=active';
        $html = $demo->body('/admin/customers?' . $query);
        $state = htmlStateBlock($html);

        $initialQuery = $state['initialQuery'] ?? null;
        $initialResult = $state['initialResult'] ?? null;
        expect($initialQuery)->toBeArray();
        expect($initialResult)->toBeArray();
        /** @var array<string,mixed> $initialQuery */
        /** @var array<string,mixed> $initialResult */
        expect($initialQuery['page'])->toBe(2);
        expect($initialQuery['pageSize'])->toBe(2);
        expect($initialQuery['filters'])->toBe(['status' => ['operator' => 'eq', 'value' => 'active']]);

        $data = jsonBody($demo->body('/admin/customers/data?' . $query));
        expect($initialResult)->toBe($data);
        expect(htmlInitialRowIds($html))->toBe(['c-1003', 'c-1001']);
        expect(htmlRowIds($html))->toBe([]);
    }),
];
