<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;
use Kaly\Tests\Web\WebClient;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

/**
 * @return array<string,mixed>
 */
function findProductRow(DemoApp|WebClient $demo, string $id): array
{
    if ($demo instanceof WebClient) {
        $demo->visit('/admin/products/data?pageSize=100');
        $body = (string) $demo->response()->getBody();
    } else {
        $body = $demo->body('/admin/products/data?pageSize=100');
    }

    foreach (jsonRows(jsonBody($body)) as $row) {
        if (jsonRowId($row) === $id) {
            return $row;
        }
    }

    throw new RuntimeException("Product {$id} was not found in the visible list");
}

return [
    test('P05.list', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin/products')->response();

        expectResponse($response, 'products')->toHaveStatus(200);
        $html = (string) $response->getBody();
        expect($html)->toContain('<title>Products · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin/products" aria-current="page"');
        expect(htmlInitialTotal($html))->toBe(3);
        expect(htmlInitialRowIds($html))->toBe(['p-1001', 'p-1002', 'p-1003']);
        expect($html)->notToContain('p-2001');

        expect(htmlInitialTotal($demo->body('/admin/products?search=KALY')))->toBe(2);
        expect(htmlInitialTotal($demo->body('/admin/products?search=' . rawurlencode('%'))))->toBe(0);
        expect(htmlInitialTotal($demo->body(
            '/admin/products?filters[status][operator]=eq&filters[status][value]=inactive',
        )))
            ->toBe(1);
        expect(htmlInitialTotal($demo->body('/admin/products?filters[sku][operator]=contains&filters[sku][value]=MUG')))
            ->toBe(1);
        expect(htmlInitialTotal($demo->body('/admin/products?sort[0][field]=price&sort[0][direction]=desc')))->toBe(3);
        expect(htmlInitialRowIds($demo->body('/admin/products?sort[0][field]=price&sort[0][direction]=desc')))->toBe([
            'p-1002',
            'p-1001',
            'p-1003',
        ]);

        $sameQuery = '/admin/products?sort[0][field]=price&sort[0][direction]=desc&pageSize=2';
        $json = jsonBody($demo->body('/admin/products/data?sort[0][field]=price&sort[0][direction]=desc&pageSize=2'));
        expect(htmlInitialRowIds($demo->body($sameQuery)))->toBe(['p-1002', 'p-1001']);
        expect(array_map(jsonRowId(...), jsonRows($json)))->toBe(['p-1002', 'p-1001']);
        expect(jsonInt($json, 'total'))->toBe(3);
        expect(jsonInt(jsonMeta($json), 'pageSize'))->toBe(2);
        $active = findProductRow($demo, 'p-1001');
        $actionNames = array_map(
            static fn(array $action): string => (string) ($action['name'] ?? ''),
            is_array($active['$actions'] ?? null) ? $active['$actions'] : [],
        );
        expect($actionNames)->toBe(['view', 'edit', 'deactivate']);
        $viewAction = is_array($active['$actions'][0] ?? null) ? $active['$actions'][0] : [];
        expect($viewAction['default'] ?? null)->toBeTrue();
        $inactive = findProductRow($demo, 'p-1002');
        $inactiveActionNames = array_map(
            static fn(array $action): string => (string) ($action['name'] ?? ''),
            is_array($inactive['$actions'] ?? null) ? $inactive['$actions'] : [],
        );
        expect($inactiveActionNames)->toBe(['view', 'edit']);

        $gridQuery = '?page=2&pageSize=2&sort[0][field]=price&sort[0][direction]=desc';
        $grid = $demo->body('/admin/products' . $gridQuery);
        $state = htmlStateBlock($grid);
        $initialResult = $state['initialResult'] ?? null;
        expect($initialResult)->toBeArray();
        /** @var array<string,mixed> $initialResult */
        expect($initialResult)->toBe(jsonBody($demo->body('/admin/products/data' . $gridQuery)));
        expect(htmlInitialRowIds($grid))->toBe(['p-1003']);
        expect(htmlRowIds($grid))->toBe([]);

        $demo->signInAs('bob');
        $bob = $demo->body('/admin/products');
        expect(htmlInitialTotal($bob))->toBe(2);
        expect($bob)->notToContain('p-1001');
    }),

    test('F06.shared', static function (DemoApp $demo): void {
        $demo->signInWebAs('alice');
        $web = $demo->web;

        $web->visit('/admin/product/create');
        $create = $web->form('product');
        expect(array_keys($create->values()))->toBe(['sku', 'name', 'priceCents', '_csrf']);
        expect($create->value('sku'))->toBe('');

        $web->visit('/admin/product/edit/p-1001');
        $edit = $web->form('product');
        expect(array_keys($edit->values()))->toBe(['sku', 'name', 'priceCents', '_csrf']);
        expect($edit->value('sku'))->toBe('KALY-MUG');
        expect($edit->value('name'))->toBe('Kaly Mug');
        expect($edit->value('priceCents'))->toBe('1500');
        expect($web->document()->attribute('.admin-sidebar a[href="/admin/products"]', 'aria-current'))->toBe('page');
    }),

    test('A05.create', static function (DemoApp $demo): void {
        $demo->signInWebAs('alice');
        $web = $demo->web;

        $web->visit('/admin/product/create');
        $web->form('product')->submit([
            'sku' => 'P5-NEW',
            'name' => 'P5 Created',
            'priceCents' => '1234',
        ]);
        $created = $web->response();
        expectResponse($created, 'create')->toHaveStatus(303);
        $location = $created->getHeaderLine('Location');
        expect($location)->toContain('/admin/product/show/p-');

        $web->followRedirect();
        expect($web->document()->text('template[data-admin-toast]'))->toContain('Product created.');
        $detail = $web->document()->text('main');
        expect($detail)->toContain('P5 Created')->toContain('12.34');
        expect(jsonInt(findProductRow($web, basename($location)), 'priceCents'))->toBe(1234);

        $web->visit('/admin/product/create');
        $web->form('product')->submit([
            'sku' => 'KALY-MUG',
            'name' => 'Duplicate',
            'priceCents' => '100',
        ]);
        expectResponse($web->response(), 'duplicate sku')->toHaveStatus(422);
        expect($web->document()->count('.field-error'))->toBe(1);
        expect($web->form('product')->value('sku'))->toBe('KALY-MUG');
        expect($web->form('product')->value('name'))->toBe('Duplicate');

        // Constraint-violating input and mass-assignment attempts are HTTP
        // contracts, not operations a browser user can necessarily perform.
        // Keep them explicit below the semantic form API. The duplicate
        // submission has already re-rendered this create form.
        $token = $web->form('product')->attribute('_csrf', 'value');
        $web->request('POST', '/admin/product/create', [
            '_csrf' => $token,
            'sku' => 'BAD SKU',
            'name' => '',
            'priceCents' => '-1',
        ]);
        expectResponse($web->response(), 'invalid product')->toHaveStatus(422);
        expect($web->document()->count('.field-error'))->toBe(3);
        expect($web->form('product')->value('sku'))->toBe('BAD SKU');
        expect($web->form('product')->value('priceCents'))->toBe('-1');

        $token = $web->form('product')->attribute('_csrf', 'value');
        $web->request('POST', '/admin/product/create', [
            '_csrf' => $token,
            'sku' => 'P5-RAW',
            'name' => 'Raw Tenant Attempt',
            'priceCents' => '100',
            'tenant' => 'b',
        ]);
        expectResponse($web->response(), 'raw tenant injection')->toHaveStatus(303);

        $web->visit('/admin/products');
        expect(htmlInitialTotal((string) $web->response()->getBody()))->toBe(5);
        $demo->signInWebAs('bob');
        $web->visit('/admin/products');
        $bob = (string) $web->response()->getBody();
        expect(htmlInitialTotal($bob))->toBe(2);
        expect($bob)->notToContain('P5 Created');
        expect($bob)->notToContain('Raw Tenant Attempt');
    }),

    test('R08.permissions', static function (DemoApp $demo): void {
        $demo->signInWebAs('nina');
        $web = $demo->web;

        $web->visit('/admin/products');
        expectResponse($web->response(), 'creator list')->toHaveStatus(200);
        expect($web->document()->count('a[href="/admin/product/create"]'))->toBe(1);
        $creatorRow = findProductRow($web, 'p-1001');
        $creatorActions = array_map(
            static fn(array $action): string => (string) ($action['name'] ?? ''),
            is_array($creatorRow['$actions'] ?? null) ? $creatorRow['$actions'] : [],
        );
        expect($creatorActions)->toBe(['view']);
        foreach (['/admin/product/edit/p-1001', '/admin/product/deactivate/p-1001'] as $path) {
            $web->visit($path);
            expectResponse($web->response(), 'creator ' . $path)->toHaveStatus(403);
        }

        $web->visit('/admin/product/create');
        $web->form('product')->submit([
            'sku' => 'NINA-1',
            'name' => 'Nina Product',
            'priceCents' => '500',
        ]);
        expectResponse($web->response(), 'creator create')->toHaveStatus(303);
        $web->followRedirect();
        expect($web->document()->count('a[href*="/edit"]'))->toBe(0);
        expect($web->document()->count('a[href*="/deactivate"]'))->toBe(0);
    }),

    test('P05.escape', static function (DemoApp $demo): void {
        $demo->signInWebAs('alice');
        $web = $demo->web;
        $markup = '<script>alert("p5")</script>';

        $web->visit('/admin/product/create');
        $web->form('product')->submit([
            'sku' => 'P5-XSS',
            'name' => $markup,
            'priceCents' => '100',
        ]);
        $location = $web->response()->getHeaderLine('Location');
        expectResponse($web->response(), 'escaping create')->toHaveStatus(303);

        $id = basename($location);
        foreach ([$location, '/admin/product/edit/' . $id] as $path) {
            $web->visit($path);
            $html = (string) $web->response()->getBody();
            expect($html)->toContain('&lt;script&gt;alert(&quot;p5&quot;)&lt;/script&gt;');
            expect($html)->notToContain('<script>alert');
        }

        $web->visit('/admin/products');
        $list = (string) $web->response()->getBody();
        expect($list)->toContain('\u003Cscript\u003Ealert');
        expect($list)->notToContain('<script>alert');
    }),

    test('A06.edit', static function (DemoApp $demo): void {
        $demo->signInWebAs('alice');
        $web = $demo->web;

        $web->visit('/admin/product/edit/p-1001');
        $web->form('product')->submit([
            'sku' => 'KALY-TEE',
            'name' => 'Should Not Stick',
            'priceCents' => '1000',
        ]);
        expectResponse($web->response(), 'duplicate edit')->toHaveStatus(422);
        expect($web->form('product')->value('name'))->toBe('Should Not Stick');
        expect(findProductRow($web, 'p-1001')['name'])->toBe('Kaly Mug');

        $web->visit('/admin/product/edit/p-1001');
        $web->form('product')->submit([
            'sku' => 'KALY-MUG-2',
            'name' => 'Kaly Mug Updated',
            'priceCents' => '1800',
        ]);
        expectResponse($web->response(), 'update')->toHaveStatus(303)->toHaveLocation('/admin/product/show/p-1001');
        $web->followRedirect();
        expect($web->document()->text('template[data-admin-toast]'))->toContain('Product saved.');
        $detail = $web->document()->text('main');
        expect($detail)->toContain('Kaly Mug Updated')->toContain('18.00');
        expect(findProductRow($web, 'p-1001')['sku'])->toBe('KALY-MUG-2');
    }),

    test('A07.deactivate', static function (DemoApp $demo): void {
        $demo->signInWebAs('alice');
        $web = $demo->web;

        $web->visit('/admin/product/deactivate/p-1001');
        expectResponse($web->response(), 'confirm')->toHaveStatus(200);
        expect(findProductRow($web, 'p-1001')['status'])->toBe('active');

        $web->visit('/admin/product/deactivate/p-1001');
        $form = $web->formSelector('form[action="/admin/product/deactivate/p-1001"]');
        $token = $form->attribute('_csrf', 'value');
        $form->submit();
        expectResponse($web->response(), 'deactivate')->toHaveStatus(303)->toHaveLocation('/admin/product/show/p-1001');
        $web->followRedirect();
        expect($web->document()->text('template[data-admin-toast]'))->toContain('Product deactivated.');
        expect($web->document()->text('main'))->toContain('Inactive');
        $row = findProductRow($web, 'p-1001');
        expect($row['status'])->toBe('inactive');
        expect($row['deactivatedAt'])->notToBeNull();

        // Replaying the same POST is an HTTP-contract case: the re-rendered
        // page no longer offers that operation to a browser user.
        $web->request('POST', '/admin/product/deactivate/p-1001', ['_csrf' => $token]);
        expectResponse($web->response(), 'deactivate twice')->toHaveStatus(409);
    }),

    test('R09.security', static function (DemoApp $demo): void {
        $demo->signInWebAs('rita');
        $web = $demo->web;

        $web->visit('/admin/products');
        expectResponse($web->response(), 'reader list')->toHaveStatus(200);
        expect($web->document()->count('a[href="/admin/product/create"]'))->toBe(0);
        foreach (['/admin/product/create', '/admin/product/edit/p-1001', '/admin/product/deactivate/p-1001'] as $path) {
            $web->visit($path);
            expectResponse($web->response(), 'reader ' . $path)->toHaveStatus(403);
        }

        // Missing-CSRF and cross-tenant writes are raw HTTP contracts: they are
        // intentionally not reachable through the rendered semantic form.
        $demo->signInWebAs('alice');
        foreach (['/admin/product/create', '/admin/product/edit/p-1001'] as $path) {
            $web->request('POST', $path, [
                'sku' => 'NO-CSRF',
                'name' => 'No CSRF',
                'priceCents' => '1',
            ]);
            expectResponse($web->response(), $path . ' without CSRF')->toHaveStatus(403);
        }
        $web->request('POST', '/admin/product/deactivate/p-1001');
        expectResponse($web->response(), 'deactivate without CSRF')->toHaveStatus(403);

        $web->visit('/admin/product/edit/p-1001');
        $token = $web->form('product')->attribute('_csrf', 'value');
        foreach (['/admin/product/show/p-2001', '/admin/product/show/p_1001'] as $path) {
            $web->visit($path);
            expectResponse($web->response(), $path)->toHaveStatus(404);
        }
        $web->request('POST', '/admin/product/edit/p-2001', [
            '_csrf' => $token,
            'sku' => 'HIJACK',
            'name' => 'Hijack',
            'priceCents' => '1',
        ]);
        expectResponse($web->response(), 'cross-tenant update')->toHaveStatus(404);
        $web->request('POST', '/admin/product/deactivate/p-2001', ['_csrf' => $token]);
        expectResponse($web->response(), 'cross-tenant deactivate')->toHaveStatus(404);

        $demo->signInWebAs('bob');
        expect(findProductRow($web, 'p-2001')['name'])->toBe('Kaly Mug (B)');
        expect(findProductRow($web, 'p-2001')['status'])->toBe('active');
    }),
];
