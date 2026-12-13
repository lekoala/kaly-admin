<?php

declare(strict_types=1);

use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Admin\Tests\DemoApp;
use Kaly\Admin\Tests\StaffDemoApp;
use Kaly\Di\Definitions;
use Kaly\Tpl\ViewEngine;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

return [
    test('R03.anonymous', static function (DemoApp $demo): void {
        $response = $demo->client->get('/admin')->response();

        expectResponse($response, 'anonymous admin')->toHaveStatus(303)->toHaveLocation('/');
    }),

    test('R03.no-access', static function (DemoApp $demo): void {
        $demo->signInAs('victor');

        expectResponse($demo->client->get('/admin')->response(), 'no admin access')->toHaveStatus(403);
    }),

    test('P01.shell', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin')->response();

        expectResponse($response, 'dashboard')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('class="sidebar-shell admin-shell"');
        expect($html)->toContain('<title>Dashboard · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin" aria-current="page"');
        expect($html)->toContain('Alice &lt;Editor A&gt;');
        expect($html)->notToContain('Alice <Editor A>');
        expect($html)->toContain('/admin/vendor/actual-css/0.22.0/actual.full.min.css');
        // JavaScript is required: Actual's runtime, then the shell behavior.
        expect($html)->toContain('/admin/vendor/actual-css/0.22.0/actual.full.js');
        expect($html)->toContain('/admin/admin.js');
        // Grouped navigation with sprite icons, the drawer copy and the palette.
        expect($html)->toContain('<span class="overline admin-nav-heading">Records</span>');
        expect($html)->toContain('icons.svg#layout-dashboard');
        expect($html)->toContain('id="admin-drawer"');
        expect($html)->toContain('id="admin-palette"');
        // Account monogram derived from the escaped principal label.
        expect($html)->toContain('<abbr>AE</abbr>');
    }),

    test('P01.nav', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin/settings')->response();

        expectResponse($response, 'settings')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('<title>Settings · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin"');
        expect($html)->notToContain('href="/admin" aria-current="page"');
        expect($html)->toContain('href="/admin/settings" aria-current="page"');
    }),

    test('R02', static function (StaffDemoApp $staff): void {
        $demo = $staff->demo;

        expectResponse($demo->client->get('/staff')->response(), 'anonymous staff')
            ->toHaveStatus(303)
            ->toHaveLocation('/');
        expectResponse($demo->client->get('/admin')->response(), 'old prefix is gone')->toHaveStatus(404);

        $demo->signInAs('alice');
        $response = $demo->client->get('/staff/settings')->response();
        expectResponse($response, 'staff settings')->toHaveStatus(200);

        $html = (string) $response->getBody();
        expect($html)->toContain('href="/staff"');
        expect($html)->toContain('href="/staff/settings" aria-current="page"');
        expect($html)->notToContain('href="/admin');
    }),

    test('F04.login', static function (DemoApp $demo): void {
        $response = $demo->client->post('/', ['form' => ['user' => 'alice']])->response();

        expectResponse($response, 'login without CSRF')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin')->response(), 'still anonymous')->toHaveStatus(303);
    }),

    test('F02.login', static function (DemoApp $demo): void {
        $response = $demo
            ->client
            ->post('/', ['form' => ['_csrf' => $demo->csrfToken(), 'user' => 'mallory']])
            ->response();

        expectResponse($response, 'unknown user')->toHaveStatus(422)->toHaveBodyContaining('Unknown demo user.');
        expectResponse($demo->client->get('/admin')->response(), 'still anonymous')->toHaveStatus(303);
    }),

    test('F04.logout', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse($demo->client->post('/logout')->response(), 'logout without CSRF')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin')->response(), 'still signed in')->toHaveStatus(200);

        $token = $demo->csrfToken('/admin');
        $response = $demo->client->post('/logout', ['form' => ['_csrf' => $token]])->response();

        expectResponse($response, 'logout')->toHaveStatus(303)->toHaveLocation('/');
        expectResponse($demo->client->get('/admin')->response(), 'signed out')->toHaveStatus(303);
    }),

    test('R07', static function (DemoApp $demo): void {
        expectResponse($demo->client->get('/logout')->response(), 'GET logout')->toHaveStatus(405);
    }),

    test('U05', static function (): void {
        $dir = sys_get_temp_dir() . '/kaly-admin-override-' . bin2hex(random_bytes(4));
        if (!mkdir($dir, 0o775, true) && !is_dir($dir)) {
            throw new RuntimeException("Could not create {$dir}");
        }

        $demo = null;
        try {
            file_put_contents($dir . '/_page-header.phtml', 'OVERRIDE-PACKAGE-HEADER');
            file_put_contents($dir . '/dashboard.phtml', 'PACKAGE-DASHBOARD');
            $demo = DemoApp::bootWith([], static function (Definitions $di) use ($dir): void {
                $di->callback(ViewEngine::class, static function (ViewEngine $engine) use ($dir): void {
                    $engine->prependPath('kaly-admin', $dir);
                });
            });
            $demo->signInAs('alice');

            $body = $demo->body('/admin');
            expect($body)->toContain('OVERRIDE-PACKAGE-HEADER');
            expect($body)->toContain('<title>Dashboard · Kaly Admin demo</title>');
            expect($body)->toContain('class="grid admin-stats"');
            expect($body)->notToContain('PACKAGE-DASHBOARD');
        } finally {
            $demo?->shutdown();
            foreach (['_page-header.phtml', 'dashboard.phtml'] as $name) {
                $file = $dir . '/' . $name;
                if (is_file($file)) {
                    unlink($file);
                }
            }
            if (is_dir($dir)) {
                rmdir($dir);
            }
        }
    }),

    test('R01', static function (): void {
        expect(
            static fn() => new Shell('Admin', [
                new NavItem('dashboard', 'One', 'admin:dashboard'),
                new NavItem('dashboard', 'Two', 'admin:dashboard'),
            ]),
        )
            ->toThrow(InvalidArgumentException::class);
    }),
];
