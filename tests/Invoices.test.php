<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

return [
    test('P02.invoices', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin/invoices')->response();

        expectResponse($response, 'invoices')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('<title>Invoices · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin/invoices" aria-current="page"');
        expect(htmlInitialTotal($html))->toBe(3);
        expect(htmlInitialRowIds($html))->toBe(['inv-1002', 'inv-1001', 'inv-1003']);
        expect($html)->notToContain('inv-2001');
        expect($html)->toContain('450.00 EUR');
        expect($html)->notToContain('data-action');
        expect($html)->notToContain('/edit');
        expect($html)->notToContain('/archive');
        expect($html)->notToContain('/delete');

        $json = jsonBody((string) $demo->client->get('/admin/invoices/data')->response()->getBody());
        expect(array_map(jsonRowId(...), jsonRows($json)))->toBe(['inv-1002', 'inv-1001', 'inv-1003']);
        expect(jsonInt($json, 'total'))->toBe(3);
        expect(jsonMeta($json)['filters'] ?? null)->toBe([
            'status' => [
                ['value' => 'paid', 'text' => 'Paid'],
                ['value' => 'open', 'text' => 'Open'],
                ['value' => 'overdue', 'text' => 'Overdue'],
            ],
        ]);

        $demo->signInAs('bob');
        $bob = $demo->body('/admin/invoices');
        expect(htmlInitialTotal($bob))->toBe(2);
        expect($bob)->notToContain('inv-1001');
    }),

    test('Q07.source', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $search = $demo->body('/admin/invoices?search=Ada');
        expect(htmlInitialTotal($search))->toBe(1);
        expect(htmlInitialRowIds($search))->toBe(['inv-1001']);
        expect(htmlInitialTotal($demo->body(
            '/admin/invoices?filters[status][operator]=eq&filters[status][value]=overdue',
        )))
            ->toBe(1);
        expectResponse($demo->client->get('/admin/invoices?unknown=1')->response(), 'unknown key')->toHaveStatus(400);
        expectResponse(
            $demo->client->get('/admin/invoices?sort[0][field]=reference;DROP')->response(),
            'unknown sort',
        )->toHaveStatus(400);
    }),

    test('Q06', static function (): void {
        $demo = DemoApp::bootWith(['DEMO_INVOICES_FAIL' => '1']);

        try {
            $demo->signInAs('alice');

            $html = $demo->client->get('/admin/invoices')->response();
            expectResponse($html, 'failed source html')->toHaveStatus(502);
            $body = (string) $html->getBody();
            expect($body)->toContain('The invoice source is temporarily unavailable.');
            expect($body)->notToContain('Invoice upstream is unavailable');
            expect($body)->notToContain('inv-1001');

            $json = $demo->client->get('/admin/invoices/data')->response();
            expectResponse($json, 'failed source json')->toHaveStatus(502);
            $decoded = jsonBody((string) $json->getBody());
            expect(jsonString($decoded, 'error'))->toBe('The invoice source is temporarily unavailable.');
        } finally {
            $demo->shutdown();
        }
    }),
];
