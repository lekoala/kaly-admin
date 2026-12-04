<?php

declare(strict_types=1);

use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

/**
 * @return array<string,mixed>
 */
function findCustomerRow(DemoApp $demo, string $id): array
{
    foreach (jsonRows(jsonBody($demo->body('/admin/customers/data?pageSize=100'))) as $row) {
        if (jsonRowId($row) === $id) {
            return $row;
        }
    }

    throw new RuntimeException("Customer {$id} was not found in the visible list");
}

return [
    test('F01: a valid update persists, redirects and shows a flash message', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/c-1001/edit');

        $response = $demo
            ->client
            ->post('/admin/customers/c-1001', ['form' => [
                '_csrf' => $token,
                'name' => 'Ada Lovelace Jr',
                'email' => 'ada.jr@example.test',
                'status' => 'active',
            ]])
            ->response();

        expectResponse($response, 'update')->toHaveStatus(303)->toHaveLocation('/admin/customers/c-1001');

        $detail = $demo->body('/admin/customers/c-1001');
        expect($detail)->toContain('Ada Lovelace Jr')->toContain('ada.jr@example.test');
        expect($detail)->toContain('Customer saved.');

        // A flash is pulled once: the next render has no message.
        expect($demo->body('/admin/customers/c-1001'))->notToContain('Customer saved.');

        // The status field can archive through the same update service.
        $archiveToken = $demo->csrfToken('/admin/customers/c-1001/edit');
        $demo
            ->client
            ->post('/admin/customers/c-1001', ['form' => [
                '_csrf' => $archiveToken,
                'name' => 'Ada Lovelace Jr',
                'email' => 'ada.jr@example.test',
                'status' => 'archived',
            ]])
            ->response();
        $archived = findCustomerRow($demo, 'c-1001');
        expect($archived['status'])->toBe('archived');
        expect($archived['archivedAt'])->notToBeNull();
    }),

    test('F02: an invalid update returns 422 with errors and mutates nothing', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $before = findCustomerRow($demo, 'c-1002');
        $token = $demo->csrfToken('/admin/customers/c-1002/edit');

        $response = $demo
            ->client
            ->post('/admin/customers/c-1002', ['form' => [
                '_csrf' => $token,
                'name' => '',
                'email' => 'not-an-email',
                'status' => 'invented',
            ]])
            ->response();

        expectResponse($response, 'invalid update')->toHaveStatus(422);
        $html = (string) $response->getBody();
        expect($html)->toContain('field-error');
        expect($html)->toContain('value="not-an-email"');
        expect($html)->notToContain('value="invented" selected');

        $after = findCustomerRow($demo, 'c-1002');
        expect($after)->toBe($before);
    }),

    test('F03: extra submitted fields are not bound to the domain mutation', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/c-1001/edit');

        $demo
            ->client
            ->post('/admin/customers/c-1001', ['form' => [
                '_csrf' => $token,
                'name' => 'Scoped Name',
                'email' => 'scoped@example.test',
                'status' => 'active',
                'tenant' => 'b',
                'id' => 'c-2001',
                'role' => 'admin',
            ]])
            ->response();

        expect(findCustomerRow($demo, 'c-1001')['name'])->toBe('Scoped Name');

        $demo->signInAs('bob');
        expect(findCustomerRow($demo, 'c-2001')['name'])->toBe('Bob Target');
        expect($demo->body('/admin/customers?search=Scoped'))->toContain('data-total="0"');
        expect($demo->body('/admin/customers'))->notToContain('Scoped Name');
    }),

    test('F04: a mutation without a CSRF token is rejected and changes nothing', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse(
            $demo
                ->client
                ->post('/admin/customers/c-1001', ['form' => [
                    'name' => 'No Token',
                    'email' => 'no-token@example.test',
                    'status' => 'active',
                ]])
                ->response(),
            'update without CSRF',
        )->toHaveStatus(403);

        expectResponse(
            $demo->client->post('/admin/customers/c-1001/archive')->response(),
            'archive without CSRF',
        )->toHaveStatus(403);

        expectResponse(
            $demo->client->post('/admin/tasks/task-1001/retry')->response(),
            'retry without CSRF',
        )->toHaveStatus(403);
        expectResponse(
            $demo->client->post('/admin/settings', ['form' => ['siteName' => 'No Token']])->response(),
            'settings without CSRF',
        )->toHaveStatus(403);

        expect(findCustomerRow($demo, 'c-1001')['name'])->toBe('Ada Lovelace');
        expect($demo->body('/admin/settings'))->toContain('value="Kaly Admin demo"');
    }),

    test('F05: stored text is escaped in detail and list output', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/c-1003/edit');
        $markup = '<script>alert("pwn")</script>';

        $demo
            ->client
            ->post('/admin/customers/c-1003', ['form' => [
                '_csrf' => $token,
                'name' => $markup,
                'email' => 'alan@example.test',
                'status' => 'active',
            ]])
            ->response();

        foreach (['/admin/customers/c-1003', '/admin/customers', '/admin/customers/c-1003/edit'] as $path) {
            $html = $demo->body($path);
            expect($html)->toContain('&lt;script&gt;alert(&quot;pwn&quot;)&lt;/script&gt;');
            expect($html)->notToContain('<script>alert');
        }
    }),

    test('R05: cross-tenant record IDs are 404 for read, edit and actions', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $aliceToken = $demo->csrfToken('/admin/customers/c-1001/edit');

        foreach ([
            '/admin/customers/c-2001',
            '/admin/customers/c-2001/edit',
            '/admin/customers/c-2001/archive',
        ] as $path) {
            expectResponse($demo->client->get($path)->response(), $path)->toHaveStatus(404);
        }

        expectResponse(
            $demo
                ->client
                ->post('/admin/customers/c-2001', ['form' => [
                    '_csrf' => $aliceToken,
                    'name' => 'Hijacked',
                    'email' => 'hijack@example.test',
                    'status' => 'active',
                ]])
                ->response(),
            'cross-tenant update',
        )->toHaveStatus(404);
        expectResponse(
            $demo->client->post('/admin/customers/c-2001/archive', ['form' => ['_csrf' => $aliceToken]])->response(),
            'cross-tenant archive',
        )->toHaveStatus(404);
        expectResponse(
            $demo->client->post('/admin/tasks/task-2001/retry', ['form' => ['_csrf' => $aliceToken]])->response(),
            'cross-tenant retry',
        )->toHaveStatus(404);

        $demo->signInAs('bob');
        expect(findCustomerRow($demo, 'c-2001')['name'])->toBe('Bob Target');
        expect(findCustomerRow($demo, 'c-2001')['status'])->toBe('active');
    }),

    test('A01: the archive and retry confirmation pages have no side effect', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse(
            $demo->client->get('/admin/customers/c-1001/archive')->response(),
            'archive confirm',
        )->toHaveStatus(200);
        expect(findCustomerRow($demo, 'c-1001')['status'])->toBe('active');

        expectResponse($demo->client->get('/admin/tasks/task-1001/retry')->response(), 'retry confirm')->toHaveStatus(
            200,
        );
        expect($demo->body('/admin/tasks'))->toContain('task-1001');
    }),

    test('A02: an authorized archive is a POST that changes the record', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/c-1001/archive');

        $response = $demo->client->post('/admin/customers/c-1001/archive', ['form' => ['_csrf' => $token]])->response();

        expectResponse($response, 'archive')->toHaveStatus(303)->toHaveLocation('/admin/customers/c-1001');
        expect($demo->body('/admin/customers/c-1001'))->toContain('Customer archived.');
        $row = findCustomerRow($demo, 'c-1001');
        expect($row['status'])->toBe('archived');
        expect($row['archivedAt'])->notToBeNull();
    }),

    test('A03: an impossible transition is a 409 with no side effect', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/c-1001/archive');
        $demo->client->post('/admin/customers/c-1001/archive', ['form' => ['_csrf' => $token]])->response();

        $second = $demo->client->post('/admin/customers/c-1001/archive', ['form' => ['_csrf' => $token]])->response();
        expectResponse($second, 'archive twice')->toHaveStatus(409);
        expect(findCustomerRow($demo, 'c-1001')['status'])->toBe('archived');

        $retryToken = $demo->csrfToken('/admin/tasks/task-1002/retry');
        expectResponse(
            $demo->client->post('/admin/tasks/task-1002/retry', ['form' => ['_csrf' => $retryToken]])->response(),
            'retry a queued task',
        )->toHaveStatus(409);
    }),

    test('A02: retrying a failed task removes it from the failed list', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        expect($demo->body('/admin/tasks'))->toContain('task-1001');

        $token = $demo->csrfToken('/admin/tasks/task-1001/retry');
        $response = $demo->client->post('/admin/tasks/task-1001/retry', ['form' => ['_csrf' => $token]])->response();

        expectResponse($response, 'retry')->toHaveStatus(303)->toHaveLocation('/admin/tasks');
        $html = $demo->body('/admin/tasks');
        expect($html)->toContain('Task queued for retry.');
        expect($html)->notToContain('task-1001');
    }),

    test('R04: a reader can view records but cannot edit, archive or retry', static function (DemoApp $demo): void {
        $demo->signInAs('rita');

        expectResponse($demo->client->get('/admin/customers/c-1001')->response(), 'reader detail')->toHaveStatus(200);
        expect($demo->body('/admin/customers/c-1001'))->notToContain('/admin/customers/c-1001/edit');
        expectResponse($demo->client->get('/admin/customers/c-1001/edit')->response(), 'reader edit')->toHaveStatus(
            403,
        );
        expectResponse(
            $demo->client->get('/admin/customers/c-1001/archive')->response(),
            'reader archive confirm',
        )->toHaveStatus(403);
        expectResponse(
            $demo->client->get('/admin/tasks/task-1001/retry')->response(),
            'reader retry confirm',
        )->toHaveStatus(403);
        expectResponse($demo->client->get('/admin/settings')->response(), 'reader settings')->toHaveStatus(403);
        expect($demo->body('/admin'))->notToContain('href="/admin/settings"');
    }),

    test('U05: settings use the same shell and form, with validation and persistence', static function (
        DemoApp $demo,
    ): void {
        $demo->signInAs('alice');

        $page = $demo->client->get('/admin/settings')->response();
        expectResponse($page, 'settings')->toHaveStatus(200);
        $html = (string) $page->getBody();
        expect($html)->toContain('<form class="stack" name="settings"');
        expect($html)->toContain('value="Kaly Admin demo"');
        expect($html)->toContain('href="/admin/settings" aria-current="page"');

        $token = $demo->csrfToken('/admin/settings');
        $invalid = $demo
            ->client
            ->post('/admin/settings', ['form' => [
                '_csrf' => $token,
                'siteName' => '',
                'supportEmail' => 'not-an-email',
                'itemsPerPage' => '0',
            ]])
            ->response();
        expectResponse($invalid, 'invalid settings')->toHaveStatus(422);
        expect((string) $invalid->getBody())->toContain('field-error');

        $invalidToken = $demo->csrfToken('/admin/settings');
        $valid = $demo
            ->client
            ->post('/admin/settings', ['form' => [
                '_csrf' => $invalidToken,
                'siteName' => 'New demo name',
                'supportEmail' => 'help@example.test',
                'itemsPerPage' => '25',
            ]])
            ->response();
        expectResponse($valid, 'valid settings')->toHaveStatus(303)->toHaveLocation('/admin/settings');

        $saved = $demo->body('/admin/settings');
        expect($saved)->toContain('Settings saved.');
        expect($saved)->toContain('value="New demo name"');
        expect($saved)->toContain('value="help@example.test"');
        expect($saved)->toContain('value="25"');
    }),

    test('A04: no submitted return URL can redirect the action elsewhere', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/c-1001/edit');

        $response = $demo
            ->client
            ->post('/admin/customers/c-1001?return=https%3A%2F%2Fevil.test%2F', ['form' => [
                '_csrf' => $token,
                'name' => 'Still Local',
                'email' => 'local@example.test',
                'status' => 'active',
                'return' => 'https://evil.test/',
                'redirect' => '//evil.test/',
            ]])
            ->response();

        expectResponse($response, 'return URL input')->toHaveStatus(303)->toHaveLocation('/admin/customers/c-1001');
    }),
];
