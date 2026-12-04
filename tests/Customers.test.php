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
    test('P2: an editor sees the tenant-scoped list with the active navigation entry', static function (
        DemoApp $demo,
    ): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin/customers')->response();

        expectResponse($response, 'customers')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('<title>Customers · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin/customers" aria-current="page"');
        expect($html)->toContain('data-total="5"');
        expect(htmlRowIds($html))->toBe(['c-1001', 'c-1003', 'c-1004', 'c-1002', 'c-1005']);
        expect($html)->notToContain('c-2001');
        expect($html)->notToContain('c-2004');
        expect($html)->toContain('Eve &lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;');
        expect($html)->notToContain('<script>alert');
        expect($html)->notToContain('<script');
    }),

    test('Q04: HTML and JSON return the same IDs, order and total for one query', static function (
        DemoApp $demo,
    ): void {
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

        expect($html)->toContain('data-total="4"');
        expect($html)->toContain('data-page-size="2"');
        expect(htmlRowIds($html))->toBe(['c-1005', 'c-1004']);
        expect($jsonIds)->toBe(['c-1005', 'c-1004']);
        expect(jsonInt($json, 'total'))->toBe(4);
        expect(jsonInt(jsonMeta($json), 'unfilteredTotal'))->toBe(5);
        expect(jsonInt(jsonMeta($json), 'pageSize'))->toBe(2);
    }),

    test('Q06: cross-tenant rows and totals never leak', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $alice = jsonBody($demo->body('/admin/customers/data'));
        expect(jsonInt($alice, 'total'))->toBe(5);
        expect($demo->body('/admin/customers?search=Ada'))->toContain('data-total="1"');
        expect($demo->body('/admin/customers?search=Ada'))->notToContain('c-2004');

        $json = jsonBody($demo->body('/admin/customers/data?search=Ada'));
        expect(htmlRowIds($demo->body('/admin/customers?search=Ada')))->toBe(['c-1001']);
        expect(jsonInt($json, 'total'))->toBe(1);

        $demo->signInAs('bob');
        $bob = jsonBody($demo->body('/admin/customers/data'));
        expect(jsonInt($bob, 'total'))->toBe(4);
        expect(jsonRowId(jsonRows(jsonBody($demo->body('/admin/customers/data?search=Ada')))[0]))->toBe('c-2004');
        expect($demo->body('/admin/customers'))->notToContain('c-1001');
    }),

    test('Q02: unknown, invalid and oversized list queries are rejected or bounded', static function (
        DemoApp $demo,
    ): void {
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
        expect((string) $capped->getBody())->toContain('data-page-size="100"');
    }),

    test('Q03: injection-like search values stay parameterized', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $html = $demo->body('/admin/customers?search=' . rawurlencode("' OR 1=1 --"));
        expect($html)->toContain('data-total="0"');
        expect($html)->toContain('No customers match this query.');

        expect($demo->body('/admin/customers?search=' . rawurlencode('%')))->toContain('data-total="0"');
        expect($demo->body(
            '/admin/customers?filters[name][operator]=contains&filters[name][value]=' . rawurlencode('%'),
        ))
            ->toContain('data-total="0"');

        // The table is still intact after the hostile value.
        expect($demo->body('/admin/customers'))->toContain('data-total="5"');
    }),

    test('Q05: empty and out-of-range pages are valid, empty responses', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $empty = $demo->client->get('/admin/customers?search=nobody-by-that-name')->response();
        expectResponse($empty, 'empty search')->toHaveStatus(200);
        expect((string) $empty->getBody())->toContain('data-total="0"')->toContain('No customers match this query.');

        $beyond = $demo->client->get('/admin/customers?page=999')->response();
        expectResponse($beyond, 'out-of-range page')->toHaveStatus(200);
        $html = (string) $beyond->getBody();
        expect($html)->toContain('data-total="5"');
        expect(htmlRowIds($html))->toBe([]);
        expect($html)->toContain('Page 999');

        $json = jsonBody($demo->body('/admin/customers/data?page=999'));
        expect(jsonRows($json))->toBe([]);
        expect(jsonInt($json, 'total'))->toBe(5);
    }),

    test('R03/R04: list and data endpoints obey the admin guard and tenant scope', static function (
        DemoApp $demo,
    ): void {
        expectResponse($demo->client->get('/admin/customers')->response(), 'anonymous html')->toHaveStatus(303);
        expectResponse($demo->client->get('/admin/customers/data')->response(), 'anonymous json')->toHaveStatus(303);

        $demo->signInAs('victor');
        expectResponse($demo->client->get('/admin/customers')->response(), 'no access html')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin/customers/data')->response(), 'no access json')->toHaveStatus(403);

        $demo->signInAs('rita');
        expectResponse($demo->client->get('/admin/customers')->response(), 'reader html')->toHaveStatus(200);
        expectResponse($demo->client->get('/admin/customers/data')->response(), 'reader json')->toHaveStatus(200);
    }),

    test('U01: the plain list needs no JavaScript; the enhanced page is opt-in', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $plain = $demo->body('/admin/customers');
        expect($plain)->toContain('class="table"');
        expect($plain)->notToContain('<script');
        expect($plain)->notToContain('data-grid');

        $grid = $demo->client->get('/admin/customers/grid')->response();
        expectResponse($grid, 'enhanced')->toHaveStatus(200);
        $html = (string) $grid->getBody();
        expect($html)->toContain('<data-grid');
        expect($html)->toContain('src="/admin/customers/data"');
        expect($html)->toContain('/admin/vendor/data-grid/3.12.0/data-grid.min.js');
        expect($html)->toContain('/admin/vendor/data-grid/3.12.0/theme-actual.css');
        expect($html)->toContain('Eve &lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;');
        expect(htmlRowIds($html))->notToBe([]);
    }),

    test('U01: the enhanced grid starts from the same query and page as its JSON endpoint', static function (
        DemoApp $demo,
    ): void {
        $demo->signInAs('alice');

        $query = 'page=2&pageSize=2&sort[0][field]=name&sort[0][direction]=desc&filters[status][value]=active';
        $html = $demo->body('/admin/customers/grid?' . $query);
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
        $ids = array_map(static fn(array $row): string => (string) $row['id'], jsonRows($initialResult));
        expect(htmlRowIds($html))->toBe($ids);
    }),
];
