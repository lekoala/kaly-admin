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
    test('F01', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/edit/c-1001');

        $response = $demo
            ->client
            ->post('/admin/customers/edit/c-1001', ['form' => [
                '_csrf' => $token,
                'name' => 'Ada Lovelace Jr',
                'email' => 'ada.jr@example.test',
                'status' => 'active',
            ]])
            ->response();

        expectResponse($response, 'update')->toHaveStatus(303)->toHaveLocation('/admin/customers/show/c-1001');

        $detail = $demo->body('/admin/customers/show/c-1001');
        expect($detail)->toContain('Ada Lovelace Jr')->toContain('ada.jr@example.test');
        expect($detail)->toContain('href="/admin/customers" aria-current="page"');
        expect($detail)->toContain('<template data-admin-toast="success">Customer saved.</template>');

        // A flash is pulled once: the next render has no message.
        expect($demo->body('/admin/customers/show/c-1001'))->notToContain('Customer saved.');

        // The status field can archive through the same update service.
        $archiveToken = $demo->csrfToken('/admin/customers/edit/c-1001');
        $demo
            ->client
            ->post('/admin/customers/edit/c-1001', ['form' => [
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

    test('F02.update', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $before = findCustomerRow($demo, 'c-1002');
        $token = $demo->csrfToken('/admin/customers/edit/c-1002');

        $response = $demo
            ->client
            ->post('/admin/customers/edit/c-1002', ['form' => [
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

    test('F03', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/edit/c-1001');

        $demo
            ->client
            ->post('/admin/customers/edit/c-1001', ['form' => [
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
        expect(htmlInitialTotal($demo->body('/admin/customers?search=Scoped')))->toBe(0);
        expect($demo->body('/admin/customers'))->notToContain('Scoped Name');
    }),

    test('F04.form', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        expectResponse(
            $demo
                ->client
                ->post('/admin/customers/edit/c-1001', ['form' => [
                    'name' => 'No Token',
                    'email' => 'no-token@example.test',
                    'status' => 'active',
                ]])
                ->response(),
            'update without CSRF',
        )->toHaveStatus(403);

        expectResponse(
            $demo->client->post('/admin/customers/archive/c-1001')->response(),
            'archive without CSRF',
        )->toHaveStatus(403);

        expectResponse(
            $demo->client->post('/admin/tasks/retry/task-1001')->response(),
            'retry without CSRF',
        )->toHaveStatus(403);
        expectResponse(
            $demo->client->post('/admin/settings', ['form' => ['siteName' => 'No Token']])->response(),
            'settings without CSRF',
        )->toHaveStatus(403);

        expect(findCustomerRow($demo, 'c-1001')['name'])->toBe('Ada Lovelace');
        expect($demo->body('/admin/settings'))->toContain('value="Kaly Admin demo"');

        // GET-only actions reject a POST instead of falling through to a mutation.
        expectResponse(
            $demo->client->post('/admin/customers/show/c-1001')->response(),
            'POST customer detail',
        )->toHaveStatus(405);
        expectResponse(
            $demo->client->post('/admin/product/show/p-1001')->response(),
            'POST product detail',
        )->toHaveStatus(405);
        expectResponse($demo->client->post('/admin/tasks')->response(), 'POST task list')->toHaveStatus(405);
    }),

    test('F05', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/edit/c-1003');
        $markup = '<script>alert("pwn")</script>';

        $demo
            ->client
            ->post('/admin/customers/edit/c-1003', ['form' => [
                '_csrf' => $token,
                'name' => $markup,
                'email' => 'alan@example.test',
                'status' => 'active',
            ]])
            ->response();

        foreach (['/admin/customers/show/c-1003', '/admin/customers/edit/c-1003'] as $path) {
            $html = $demo->body($path);
            expect($html)->toContain('&lt;script&gt;alert(&quot;pwn&quot;)&lt;/script&gt;');
            expect($html)->notToContain('<script>alert');
        }

        $list = $demo->body('/admin/customers');
        expect($list)->toContain('\u003Cscript\u003Ealert');
        expect($list)->notToContain('<script>alert');
    }),

    test('R05', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $aliceToken = $demo->csrfToken('/admin/customers/edit/c-1001');

        foreach ([
            '/admin/customers/show/c-2001',
            '/admin/customers/edit/c-2001',
            '/admin/customers/archive/c-2001',
            '/admin/customers/show/bad_id',
        ] as $path) {
            expectResponse($demo->client->get($path)->response(), $path)->toHaveStatus(404);
        }

        expectResponse(
            $demo
                ->client
                ->post('/admin/customers/edit/c-2001', ['form' => [
                    '_csrf' => $aliceToken,
                    'name' => 'Hijacked',
                    'email' => 'hijack@example.test',
                    'status' => 'active',
                ]])
                ->response(),
            'cross-tenant update',
        )->toHaveStatus(404);
        expectResponse(
            $demo->client->post('/admin/customers/archive/c-2001', ['form' => ['_csrf' => $aliceToken]])->response(),
            'cross-tenant archive',
        )->toHaveStatus(404);
        expectResponse(
            $demo->client->post('/admin/tasks/retry/task-2001', ['form' => ['_csrf' => $aliceToken]])->response(),
            'cross-tenant retry',
        )->toHaveStatus(404);

        $demo->signInAs('bob');
        expect(findCustomerRow($demo, 'c-2001')['name'])->toBe('Bob Target');
        expect(findCustomerRow($demo, 'c-2001')['status'])->toBe('active');
    }),

    test('A01', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        $archiveConfirm = $demo->client->get('/admin/customers/archive/c-1001')->response();
        expectResponse($archiveConfirm, 'archive confirm')->toHaveStatus(200);
        expect((string) $archiveConfirm->getBody())->toContain('href="/admin/customers" aria-current="page"');
        expect(findCustomerRow($demo, 'c-1001')['status'])->toBe('active');

        $retryConfirm = $demo->client->get('/admin/tasks/retry/task-1001')->response();
        expectResponse($retryConfirm, 'retry confirm')->toHaveStatus(200);
        expect((string) $retryConfirm->getBody())->toContain('href="/admin/tasks" aria-current="page"');
        expect($demo->body('/admin/tasks'))->toContain('task-1001');
    }),

    test('A02.archive', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/archive/c-1001');

        $response = $demo->client->post('/admin/customers/archive/c-1001', ['form' => ['_csrf' => $token]])->response();

        expectResponse($response, 'archive')->toHaveStatus(303)->toHaveLocation('/admin/customers/show/c-1001');
        expect($demo->body('/admin/customers/show/c-1001'))->toContain('Customer archived.');
        $row = findCustomerRow($demo, 'c-1001');
        expect($row['status'])->toBe('archived');
        expect($row['archivedAt'])->notToBeNull();
    }),

    test('A03', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/archive/c-1001');
        $demo->client->post('/admin/customers/archive/c-1001', ['form' => ['_csrf' => $token]])->response();

        $second = $demo->client->post('/admin/customers/archive/c-1001', ['form' => ['_csrf' => $token]])->response();
        expectResponse($second, 'archive twice')->toHaveStatus(409);
        expect(findCustomerRow($demo, 'c-1001')['status'])->toBe('archived');

        $retryToken = $demo->csrfToken('/admin/tasks/retry/task-1002');
        expectResponse(
            $demo->client->post('/admin/tasks/retry/task-1002', ['form' => ['_csrf' => $retryToken]])->response(),
            'retry a queued task',
        )->toHaveStatus(409);
    }),

    test('A02.retry', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $list = $demo->body('/admin/tasks');
        expect($list)->toContain('task-1001')->toContain('<data-grid')->toContain('data-action="retry"');
        expectResponse($demo->client->get('/admin/tasks/data')->response(), 'no task JSON endpoint')->toHaveStatus(404);
        expectResponse(
            $demo->client->get('/admin/tasks/retry/task_1001')->response(),
            'malformed task id',
        )->toHaveStatus(404);

        $token = $demo->csrfToken('/admin/tasks/retry/task-1001');
        $response = $demo->client->post('/admin/tasks/retry/task-1001', ['form' => ['_csrf' => $token]])->response();

        expectResponse($response, 'retry')->toHaveStatus(303)->toHaveLocation('/admin/tasks');
        $html = $demo->body('/admin/tasks');
        expect($html)->toContain('Task queued for retry.');
        expect($html)->notToContain('task-1001');
    }),

    test('R04', static function (DemoApp $demo): void {
        $demo->signInAs('rita');

        expectResponse($demo->client->get('/admin/customers/show/c-1001')->response(), 'reader detail')->toHaveStatus(
            200,
        );
        expect($demo->body('/admin/customers/show/c-1001'))->notToContain('/admin/customers/edit/c-1001');
        expectResponse($demo->client->get('/admin/customers/edit/c-1001')->response(), 'reader edit')->toHaveStatus(
            403,
        );
        expectResponse(
            $demo->client->get('/admin/customers/archive/c-1001')->response(),
            'reader archive confirm',
        )->toHaveStatus(403);
        expectResponse(
            $demo->client->get('/admin/tasks/retry/task-1001')->response(),
            'reader retry confirm',
        )->toHaveStatus(403);
        expectResponse($demo->client->get('/admin/settings')->response(), 'reader settings')->toHaveStatus(403);
        expect($demo->body('/admin'))->notToContain('href="/admin/settings"');
    }),

    test('P03.settings', static function (DemoApp $demo): void {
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

    test('A04', static function (DemoApp $demo): void {
        $demo->signInAs('alice');
        $token = $demo->csrfToken('/admin/customers/edit/c-1001');

        $response = $demo
            ->client
            ->post('/admin/customers/edit/c-1001?return=https%3A%2F%2Fevil.test%2F', ['form' => [
                '_csrf' => $token,
                'name' => 'Still Local',
                'email' => 'local@example.test',
                'status' => 'active',
                'return' => 'https://evil.test/',
                'redirect' => '//evil.test/',
            ]])
            ->response();

        expectResponse($response, 'return URL input')
            ->toHaveStatus(303)
            ->toHaveLocation('/admin/customers/show/c-1001');
    }),
];
