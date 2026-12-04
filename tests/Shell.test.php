<?php

declare(strict_types=1);

use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

return [
    test('R03: an anonymous visitor is redirected to the login page', static function (DemoApp $demo): void {
        $response = $demo->client->get('/admin')->response();

        expectResponse($response, 'anonymous admin')->toHaveStatus(303)->toHaveLocation('/login');
    }),

    test('R03: an authenticated user without admin access is forbidden', static function (DemoApp $demo): void {
        $demo->signInAs('victor');

        expectResponse($demo->client->get('/admin')->response(), 'no admin access')->toHaveStatus(403);
    }),

    test('P1: an editor gets the shell with navigation and an escaped account label', static function (
        DemoApp $demo,
    ): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin')->response();

        expectResponse($response, 'dashboard')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('class="sidebar-shell"');
        expect($html)->toContain('<title>Dashboard · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin" aria-current="page"');
        expect($html)->toContain('Alice &lt;Editor A&gt;');
        expect($html)->notToContain('Alice <Editor A>');
        expect($html)->toContain('/admin/vendor/actual-css/0.22.0/actual.full.min.css');
        expect($html)->notToContain('<script');
    }),

    test('P1: a second page shares navigation and marks its own active entry', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $response = $demo->client->get('/admin/settings')->response();

        expectResponse($response, 'settings')->toHaveStatus(200);
        $html = (string) $response->getBody();

        expect($html)->toContain('<title>Settings · Kaly Admin demo</title>');
        expect($html)->toContain('href="/admin"');
        expect($html)->notToContain('href="/admin" aria-current="page"');
        expect($html)->toContain('href="/admin/settings" aria-current="page"');
    }),

    test('R02: mounting at a non-default prefix follows in every generated URL', static function (): void {
        $demo = DemoApp::bootWith(['DEMO_ADMIN_PREFIX' => 'staff']);

        try {
            expectResponse($demo->client->get('/staff')->response(), 'anonymous staff')
                ->toHaveStatus(303)
                ->toHaveLocation('/login');
            expectResponse($demo->client->get('/admin')->response(), 'old prefix is gone')->toHaveStatus(404);

            $demo->signInAs('alice');
            $response = $demo->client->get('/staff/settings')->response();
            expectResponse($response, 'staff settings')->toHaveStatus(200);

            $html = (string) $response->getBody();
            expect($html)->toContain('href="/staff"');
            expect($html)->toContain('href="/staff/settings" aria-current="page"');
            expect($html)->notToContain('href="/admin');
        } finally {
            $demo->shutdown();
        }
    }),

    test('F04: signing in without a CSRF token is rejected and grants nothing', static function (DemoApp $demo): void {
        $response = $demo->client->post('/login', ['form' => ['user' => 'alice']])->response();

        expectResponse($response, 'login without CSRF')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin')->response(), 'still anonymous')->toHaveStatus(303);
    }),

    test('an unknown demo user is re-rendered with an error, not signed in', static function (DemoApp $demo): void {
        $response = $demo
            ->client
            ->post('/login', ['form' => ['_csrf' => $demo->csrfToken(), 'user' => 'mallory']])
            ->response();

        expectResponse($response, 'unknown user')->toHaveStatus(422)->toHaveBodyContaining('Unknown demo user.');
        expectResponse($demo->client->get('/admin')->response(), 'still anonymous')->toHaveStatus(303);
    }),

    test('signing out is a CSRF-protected POST that closes admin access', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse($demo->client->post('/login/logout')->response(), 'logout without CSRF')->toHaveStatus(403);
        expectResponse($demo->client->get('/admin')->response(), 'still signed in')->toHaveStatus(200);

        $token = $demo->csrfToken('/admin');
        $response = $demo->client->post('/login/logout', ['form' => ['_csrf' => $token]])->response();

        expectResponse($response, 'logout')->toHaveStatus(303)->toHaveLocation('/login');
        expectResponse($demo->client->get('/admin')->response(), 'signed out')->toHaveStatus(303);
    }),

    test('R07: a GET on a mutation route is not allowed', static function (DemoApp $demo): void {
        expectResponse($demo->client->get('/login/logout')->response(), 'GET logout')->toHaveStatus(405);
    }),

    test('R01: duplicate navigation entries fail at composition time', static function (): void {
        expect(
            static fn() => new Shell('Admin', [
                new NavItem('One', 'admin:dashboard'),
                new NavItem('Two', 'admin:dashboard'),
            ]),
        )
            ->toThrow(InvalidArgumentException::class);
    }),
];
