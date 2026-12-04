<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

/**
 * @return array<string,mixed>
 */
function findProductRow(DemoApp $demo, string $id): array
{
    foreach (jsonRows(jsonBody($demo->body('/admin/products/data?pageSize=100'))) as $row) {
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
        $demo->signInAs('alice');

        $create = $demo->body('/admin/product/create');
        $edit = $demo->body('/admin/product/edit/p-1001');
        foreach (['name="product"', 'name="sku"', 'name="name"', 'name="priceCents"', 'name="_csrf"'] as $needle) {
            expect($create)->toContain($needle);
            expect($edit)->toContain($needle);
        }
        expect($edit)->toContain('value="KALY-MUG"')->toContain('value="Kaly Mug"')->toContain('value="1500"');
        expect($edit)->toContain('href="/admin/products" aria-current="page"');
    }),

    test('A05.create', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/product/create');

        $created = $demo
            ->client
            ->post('/admin/product/create', ['form' => [
                '_csrf' => $token,
                'sku' => 'P5-NEW',
                'name' => 'P5 Created',
                'priceCents' => '1234',
                'tenant' => 'b',
            ]])
            ->response();
        expectResponse($created, 'create')->toHaveStatus(303);
        $location = $created->getHeaderLine('Location');
        expect($location)->toContain('/admin/product/show/p-');

        $id = basename($location);
        $detail = $demo->body($location);
        expect($detail)->toContain('Product created.')->toContain('P5 Created')->toContain('12.34 EUR');
        expect(jsonInt(findProductRow($demo, $id), 'priceCents'))->toBe(1234);

        $duplicateToken = $demo->csrfToken('/admin/product/create');
        $duplicate = $demo
            ->client
            ->post('/admin/product/create', ['form' => [
                '_csrf' => $duplicateToken,
                'sku' => 'KALY-MUG',
                'name' => 'Duplicate',
                'priceCents' => '100',
            ]])
            ->response();
        expectResponse($duplicate, 'duplicate sku')->toHaveStatus(422);
        expect((string) $duplicate->getBody())->toContain('This SKU already exists for this tenant.');

        $invalidToken = $demo->csrfToken('/admin/product/create');
        $invalid = $demo
            ->client
            ->post('/admin/product/create', ['form' => [
                '_csrf' => $invalidToken,
                'sku' => 'BAD SKU',
                'name' => '',
                'priceCents' => '-1',
            ]])
            ->response();
        expectResponse($invalid, 'invalid product')->toHaveStatus(422);
        expect((string) $invalid->getBody())->toContain('field-error');

        expect(htmlInitialTotal($demo->body('/admin/products')))->toBe(4);
        $demo->signInAs('bob');
        $bob = $demo->body('/admin/products');
        expect(htmlInitialTotal($bob))->toBe(2);
        expect($bob)->notToContain('P5 Created');
    }),

    test('R08.permissions', static function (DemoApp $demo): void {
        $demo->signInAs('nina');

        expectResponse($demo->client->get('/admin/products')->response(), 'creator list')->toHaveStatus(200);
        expect($demo->body('/admin/products'))->toContain('href="/admin/product/create"');
        $creatorRow = findProductRow($demo, 'p-1001');
        $creatorActions = array_map(
            static fn(array $action): string => (string) ($action['name'] ?? ''),
            is_array($creatorRow['$actions'] ?? null) ? $creatorRow['$actions'] : [],
        );
        expect($creatorActions)->toBe(['view']);
        expectResponse($demo->client->get('/admin/product/create')->response(), 'creator form')->toHaveStatus(200);
        expectResponse($demo->client->get('/admin/product/edit/p-1001')->response(), 'creator edit')->toHaveStatus(403);
        expectResponse(
            $demo->client->get('/admin/product/deactivate/p-1001')->response(),
            'creator deactivate',
        )->toHaveStatus(403);

        $token = $demo->csrfToken('/admin/product/create');
        $created = $demo
            ->client
            ->post('/admin/product/create', ['form' => [
                '_csrf' => $token,
                'sku' => 'NINA-1',
                'name' => 'Nina Product',
                'priceCents' => '500',
            ]])
            ->response();
        expectResponse($created, 'creator create')->toHaveStatus(303);
        $detail = $demo->body($created->getHeaderLine('Location'));
        expect($detail)->notToContain('/edit');
        expect($detail)->notToContain('/deactivate');
    }),

    test('P05.escape', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/product/create');
        $markup = '<script>alert("p5")</script>';

        $created = $demo
            ->client
            ->post('/admin/product/create', ['form' => [
                '_csrf' => $token,
                'sku' => 'P5-XSS',
                'name' => $markup,
                'priceCents' => '100',
            ]])
            ->response();
        $location = $created->getHeaderLine('Location');
        expectResponse($created, 'escaping create')->toHaveStatus(303);

        $id = basename($location);
        foreach ([$location, '/admin/product/edit/' . $id] as $path) {
            $html = $demo->body($path);
            expect($html)->toContain('&lt;script&gt;alert(&quot;p5&quot;)&lt;/script&gt;');
            expect($html)->notToContain('<script>alert');
        }

        $list = $demo->body('/admin/products');
        expect($list)->toContain('\u003Cscript\u003Ealert');
        expect($list)->notToContain('<script>alert');
    }),

    test('A06.edit', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/product/edit/p-1001');

        $duplicate = $demo
            ->client
            ->post('/admin/product/edit/p-1001', ['form' => [
                '_csrf' => $token,
                'sku' => 'KALY-TEE',
                'name' => 'Should Not Stick',
                'priceCents' => '1000',
            ]])
            ->response();
        expectResponse($duplicate, 'duplicate edit')->toHaveStatus(422);
        expect(findProductRow($demo, 'p-1001')['name'])->toBe('Kaly Mug');

        $token = $demo->csrfToken('/admin/product/edit/p-1001');
        $updated = $demo
            ->client
            ->post('/admin/product/edit/p-1001', ['form' => [
                '_csrf' => $token,
                'sku' => 'KALY-MUG-2',
                'name' => 'Kaly Mug Updated',
                'priceCents' => '1800',
            ]])
            ->response();
        expectResponse($updated, 'update')->toHaveStatus(303)->toHaveLocation('/admin/product/show/p-1001');
        $detail = $demo->body('/admin/product/show/p-1001');
        expect($detail)->toContain('Product saved.')->toContain('Kaly Mug Updated')->toContain('18.00 EUR');
        expect(findProductRow($demo, 'p-1001')['sku'])->toBe('KALY-MUG-2');
    }),

    test('A07.deactivate', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse($demo->client->get('/admin/product/deactivate/p-1001')->response(), 'confirm')->toHaveStatus(
            200,
        );
        expect(findProductRow($demo, 'p-1001')['status'])->toBe('active');

        $token = $demo->csrfToken('/admin/product/deactivate/p-1001');
        $deactivated = $demo
            ->client
            ->post('/admin/product/deactivate/p-1001', ['form' => ['_csrf' => $token]])
            ->response();
        expectResponse($deactivated, 'deactivate')->toHaveStatus(303)->toHaveLocation('/admin/product/show/p-1001');
        $detail = $demo->body('/admin/product/show/p-1001');
        expect($detail)->toContain('Product deactivated.')->toContain('inactive');
        $row = findProductRow($demo, 'p-1001');
        expect($row['status'])->toBe('inactive');
        expect($row['deactivatedAt'])->notToBeNull();

        $second = $demo->client->post('/admin/product/deactivate/p-1001', ['form' => ['_csrf' => $token]])->response();
        expectResponse($second, 'deactivate twice')->toHaveStatus(409);
    }),

    test('R09.security', static function (DemoApp $demo): void {
        $demo->signInAs('rita');
        expectResponse($demo->client->get('/admin/products')->response(), 'reader list')->toHaveStatus(200);
        expect($demo->body('/admin/products'))->notToContain('href="/admin/product/create"');
        expectResponse($demo->client->get('/admin/product/create')->response(), 'reader create')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin/product/edit/p-1001')->response(), 'reader edit')->toHaveStatus(403);
        expectResponse(
            $demo->client->get('/admin/product/deactivate/p-1001')->response(),
            'reader deactivate',
        )->toHaveStatus(403);

        $demo->signInAs('alice');
        expectResponse(
            $demo
                ->client
                ->post('/admin/product/create', ['form' => [
                    'sku' => 'NO-CSRF',
                    'name' => 'No CSRF',
                    'priceCents' => '1',
                ]])
                ->response(),
            'create without CSRF',
        )->toHaveStatus(403);
        expectResponse(
            $demo
                ->client
                ->post('/admin/product/edit/p-1001', ['form' => [
                    'sku' => 'NO-CSRF',
                    'name' => 'No CSRF',
                    'priceCents' => '1',
                ]])
                ->response(),
            'update without CSRF',
        )->toHaveStatus(403);
        expectResponse(
            $demo->client->post('/admin/product/deactivate/p-1001')->response(),
            'deactivate without CSRF',
        )->toHaveStatus(403);

        $token = $demo->csrfToken('/admin/product/edit/p-1001');
        expectResponse(
            $demo->client->get('/admin/product/show/p-2001')->response(),
            'cross-tenant detail',
        )->toHaveStatus(404);
        expectResponse(
            $demo->client->get('/admin/product/show/p_1001')->response(),
            'malformed product id',
        )->toHaveStatus(404);
        expectResponse(
            $demo
                ->client
                ->post('/admin/product/edit/p-2001', ['form' => [
                    '_csrf' => $token,
                    'sku' => 'HIJACK',
                    'name' => 'Hijack',
                    'priceCents' => '1',
                ]])
                ->response(),
            'cross-tenant update',
        )->toHaveStatus(404);
        expectResponse(
            $demo->client->post('/admin/product/deactivate/p-2001', ['form' => ['_csrf' => $token]])->response(),
            'cross-tenant deactivate',
        )->toHaveStatus(404);

        $demo->signInAs('bob');
        expect(findProductRow($demo, 'p-2001')['name'])->toBe('Kaly Mug (B)');
        expect(findProductRow($demo, 'p-2001')['status'])->toBe('active');
    }),
];
