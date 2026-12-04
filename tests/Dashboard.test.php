<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

return [
    test('P06.dashboard', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin')->response();

        expectResponse($response, 'dashboard')->toHaveStatus(200);
        $html = (string) $response->getBody();

        // Key figures come from the tenant's data and link to their lists.
        expect($html)->toContain('<data class="admin-stat-value" value="4">4</data>');
        expect($html)->toContain('href="/admin/customers"');
        expect($html)->toContain('<data class="admin-stat-value" value="549">');
        expect($html)->toContain('1 overdue · 1 open');
        expect($html)->toContain('1 failed task');
        // Latest changes link to the records and keep machine-readable dates.
        expect($html)->toContain('href="/admin/customers/show/c-1004"');
        expect($html)->toContain('datetime="2026-11-21T09:10:00Z"');
        // The creation shortcut follows the permission.
        expect($html)->toContain('href="/admin/product/create"');
        // Activity text is escaped like every other record value.
        expect($html)->notToContain('<script>alert');
    }),

    test('P06.reader', static function (DemoApp $demo): void {
        $demo->signInAs('rita');
        $html = (string) $demo->client->get('/admin')->response()->getBody();

        expect($html)->notToContain('href="/admin/product/create"');
    }),

    test('R10', static function (DemoApp $demo): void {
        $demo->signInAs('bob');
        $response = $demo->client->get('/admin')->response();

        expectResponse($response, 'tenant B dashboard')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('Tenant B at a glance');
        expect($html)->toContain('<data class="admin-stat-value" value="750">');
        expect($html)->toContain('Import billing export');
        expect($html)->toContain('Sticker Pack');
        foreach ([
            'Alan Turing',
            'Katherine Johnson',
            'Rebuild search index',
            'Sync customer records',
            'c-1001',
        ] as $foreign) {
            expect($html)->notToContain($foreign);
        }
    }),
];
