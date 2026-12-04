<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;
use Kaly\Test\TestClient;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

/**
 * The masked CSRF token of the first admin form in an HTML body.
 */
function formToken(string $html): string
{
    $matches = [];
    if (preg_match('/name="_csrf" value="([^"]*)"/', $html, $matches) !== 1) {
        throw new RuntimeException('No CSRF field in the form');
    }

    return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

return [
    test('F07.context', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        // A refused create, edit and settings submission posts back to where it came from.
        $destinations = [
            '/admin/product/create' => ['sku' => 'BAD SKU', 'name' => '', 'priceCents' => '1'],
            '/admin/product/edit/p-1003' => ['sku' => 'BAD SKU', 'name' => '', 'priceCents' => '1'],
            '/admin/settings' => ['siteName' => '', 'supportEmail' => 'nope', 'itemsPerPage' => '5'],
        ];
        foreach ($destinations as $path => $values) {
            $response = $demo
                ->client
                ->post($path, ['form' => ['_csrf' => $demo->csrfToken($path), ...$values]])
                ->response();
            expectResponse($response, "refused {$path}")->toHaveStatus(422);
            expect((string) $response->getBody())->toContain('action="' . $path . '"');
        }

        // The re-rendered token belongs to this session: it is accepted here
        // and refused in another one. A submitted value outside the form is
        // never echoed back.
        $refused = (string) $demo
            ->client
            ->post('/admin/customers/edit/c-1001', ['form' => [
                '_csrf' => $demo->csrfToken('/admin/customers/edit/c-1001'),
                'name' => '',
                'email' => 'ada@example.test',
                'status' => 'active',
                'tenant' => 'injected-tenant',
            ]])
            ->response()
            ->getBody();
        expect($refused)->notToContain('injected-tenant');
        $token = formToken($refused);

        $other = TestClient::for($demo->app);
        $other->post('/', ['form' => [
            '_csrf' => formToken((string) $other->get('/')->response()->getBody()),
            'user' => 'alice',
        ]]);
        expectResponse(
            $other
                ->post('/admin/customers/edit/c-1001', ['form' => [
                    '_csrf' => $token,
                    'name' => 'Other session',
                    'email' => 'ada@example.test',
                    'status' => 'active',
                ]])
                ->response(),
            'token from another session',
        )->toHaveStatus(403);

        expectResponse(
            $demo
                ->client
                ->post('/admin/customers/edit/c-1001', ['form' => [
                    '_csrf' => $token,
                    'name' => 'Ada Lovelace',
                    'email' => 'ada@example.test',
                    'status' => 'active',
                ]])
                ->response(),
            'resubmitted with the re-rendered token',
        )->toHaveStatus(303);

        // Under another prefix the destination follows the mount.
        $staff = DemoApp::bootWith(['DEMO_ADMIN_PREFIX' => 'staff']);
        try {
            $staff->signInAs('alice');
            $response = $staff
                ->client
                ->post('/staff/customers/edit/c-1001', ['form' => [
                    '_csrf' => $staff->csrfToken('/staff/customers/edit/c-1001'),
                    'name' => '',
                    'email' => 'ada@example.test',
                    'status' => 'active',
                ]])
                ->response();
            expectResponse($response, 'refused under /staff')->toHaveStatus(422);
            expect((string) $response->getBody())->toContain('action="/staff/customers/edit/c-1001"');
        } finally {
            $staff->shutdown();
        }
    }),

    test('F08', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        // An input that cannot be mapped is a 400, shown again with its error.
        $unmapped = $demo
            ->client
            ->post('/admin/product/create', ['form' => [
                '_csrf' => $demo->csrfToken('/admin/product/create'),
                'sku' => 'OK-1',
                'name' => 'Unmapped',
                'priceCents' => 'abc',
            ]])
            ->response();
        expectResponse($unmapped, 'unmapped price')->toHaveStatus(400);
        expect((string) $unmapped->getBody())
            ->toContain('id="kf-product-priceCents-error-0"')
            ->toContain('value="abc"')
            ->toContain('action="/admin/product/create"');

        // A valid input the repository refuses is a 422 on the field it concerns.
        $duplicate = $demo
            ->client
            ->post('/admin/product/edit/p-1003', ['form' => [
                '_csrf' => $demo->csrfToken('/admin/product/edit/p-1003'),
                'sku' => 'KALY-MUG',
                'name' => 'Duplicate',
                'priceCents' => '100',
            ]])
            ->response();
        expectResponse($duplicate, 'duplicate SKU on edit')->toHaveStatus(422);
        expect((string) $duplicate->getBody())
            ->toContain('id="kf-product-sku-error-0"')
            ->toContain('action="/admin/product/edit/p-1003"')
            ->toContain('value="Duplicate"');
    }),
];
