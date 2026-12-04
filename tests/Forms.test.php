<?php

declare(strict_types=1);

use Kaly\Admin\Form\AdminForms;
use Kaly\Admin\Form\FormContext;
use Kaly\Admin\Tests\DemoApp;
use Kaly\Admin\Tests\StaffDemoApp;
use Kaly\Forms\Fields;
use Kaly\Forms\FormError;
use Kaly\Forms\FormFactory;
use Kaly\Http\Csrf\Csrf;
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\Translator;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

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
        $token = DemoApp::formToken($refused);
        $valid = ['_csrf' => $token, 'name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'status' => 'active'];

        expectResponse(
            $demo->newSession('alice')->post('/admin/customers/edit/c-1001', ['form' => $valid])->response(),
            'token from another session',
        )->toHaveStatus(403);
        expectResponse(
            $demo->client->post('/admin/customers/edit/c-1001', ['form' => $valid])->response(),
            'resubmitted with the re-rendered token',
        )->toHaveStatus(303);
    }),

    test('F07.prefix', static function (StaffDemoApp $staff): void {
        $demo = $staff->demo;
        $demo->signInAs('alice');

        $response = $demo
            ->client
            ->post('/staff/customers/edit/c-1001', ['form' => [
                '_csrf' => $demo->csrfToken('/staff/customers/edit/c-1001'),
                'name' => '',
                'email' => 'ada@example.test',
                'status' => 'active',
            ]])
            ->response();
        expectResponse($response, 'refused under /staff')->toHaveStatus(422);
        expect((string) $response->getBody())->toContain('action="/staff/customers/edit/c-1001"');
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

    test('F09', static function (): void {
        $forms = new AdminForms(new FormFactory(), new Fields(), new Csrf(), new Translator());
        $context = new FormContext(new LocalizedTranslator(new Translator(), 'en'), '/save', 'session-token');
        $fields = new Fields();
        $children = [
            $fields->text('name', 'Name'),
            $fields->text('code', 'Code'),
            $fields->checkbox('enabled', 'Enabled'),
            $fields->multipleSelect('roles', 'Roles', ['a' => 'A', 'b' => 'B']),
            $fields->text('note', 'Note'),
            $fields->text('limit', 'Limit'),
        ];
        $initial = [
            'name' => 'Stored',
            'code' => 'C-1',
            'enabled' => true,
            'roles' => ['a'],
            'note' => 'kept',
            'limit' => 10,
        ];
        $absent = ['enabled' => false, 'roles' => []];

        // First display: the initial values and the context's token, absent values unused.
        expect($forms->post($context, 'probe', $children, $initial, $absent)->state()->values())->toBe([
            ...$initial,
            '_csrf' => 'session-token',
        ]);

        // A refused submission: what was sent, empty or zero included; the
        // declared value for what a browser omits; the initial value for a
        // field without one or for a nested shape; nothing outside the form;
        // the context's token, not the submitted one.
        $refused = new FormContext(
            $context->i18n,
            '/save',
            'session-token',
            submitted: [
                'name' => '',
                'code' => '0',
                'limit' => ['nested' => ['x']],
                'tenant' => 'injected',
                '_csrf' => 'submitted-token',
            ],
            errors: [new FormError('Taken', field: 'code')],
            status: 422,
        );
        $state = $forms->post($refused, 'probe', $children, $initial, $absent)->state();
        expect($state->values())->toBe([
            'name' => '',
            'code' => '0',
            'enabled' => false,
            'roles' => [],
            'note' => 'kept',
            'limit' => 10,
            '_csrf' => 'session-token',
        ]);
        expect($state->errorsFor('code'))->toHaveCount(1);

        // Values a decoded body can carry are kept as sent, null included.
        $typed = new FormContext($context->i18n, '/save', 'session-token', submitted: [
            'enabled' => false,
            'roles' => ['b'],
            'limit' => 0,
            'note' => null,
        ]);
        expect($forms->post($typed, 'probe', $children, $initial, $absent)->state()->values())->toBe([
            'name' => 'Stored',
            'code' => 'C-1',
            'enabled' => false,
            'roles' => ['b'],
            'note' => null,
            'limit' => 0,
            '_csrf' => 'session-token',
        ]);

        // An absent value for a field the form does not show is a programmer error.
        expect(static fn() => $forms->post($context, 'probe', $children, $initial, [
            'unknown' => false,
        ]))->toThrow(InvalidArgumentException::class, 'absent values for fields it does not show: unknown');
    }),
];
