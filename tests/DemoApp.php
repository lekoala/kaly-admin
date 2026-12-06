<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests;

use Kaly\Core\App;
use Kaly\Di\Definitions;
use Kaly\Http\Session\SessionProviderInterface;
use Kaly\Test\MemorySessionProvider;
use Kaly\Test\TestClient;
use Kaly\Tests\Web\WebClient;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;

/**
 * One booted demo application per test, driven through Kaly's real kernel.
 *
 * Sessions live in memory and follow the client's cookies, so multi-request
 * flows (login, CSRF, redirects) behave as in a browser.
 */
final readonly class DemoApp
{
    public WebClient $web;

    private function __construct(
        public App $app,
        public TestClient $client,
        private string $databasePath,
        private bool $ownsDatabase,
    ) {
        /** @var ServerRequestFactoryInterface $requests */
        $requests = $app->container()->get(ServerRequestFactoryInterface::class);
        /** @var StreamFactoryInterface $streams */
        $streams = $app->container()->get(StreamFactoryInterface::class);
        $this->web = new WebClient($app, $requests, $streams);
    }

    public static function boot(): self
    {
        return self::bootWith([]);
    }

    /**
     * @param array<string,string> $env Per-test environment overrides (eg: the admin prefix)
     */
    public static function bootWith(array $env): self
    {
        $ownsDatabase = !array_key_exists('DEMO_DB_PATH', $env);
        if ($ownsDatabase) {
            $directory = dirname(__DIR__) . '/examples/demo/temp';
            if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
                throw new RuntimeException("Could not create '{$directory}'");
            }
            $path = tempnam($directory, 'kaly-admin-test-');
            if ($path === false) {
                throw new RuntimeException('Could not create a test database');
            }
            $env['DEMO_DB_PATH'] = $path;
        }
        $databasePath = $env['DEMO_DB_PATH'];

        $previous = [];
        foreach ($env as $key => $value) {
            $previous[$key] = $_ENV[$key] ?? null;
            $_ENV[$key] = $value;
        }

        try {
            /** @var App $app */
            $app = require dirname(__DIR__) . '/examples/demo/bootstrap.php';
            $app->configure(static function (Definitions $di): void {
                $di->rebind(SessionProviderInterface::class, new MemorySessionProvider());
            });
            $app->boot();
        } finally {
            foreach ($previous as $key => $value) {
                if ($value === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $value;
                }
            }
        }

        return new self($app, TestClient::for($app), $databasePath, $ownsDatabase);
    }

    public function shutdown(): void
    {
        $this->app->shutdown();

        if ($this->ownsDatabase) {
            $files = glob($this->databasePath . '*');
            if ($files !== false) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
        }
    }

    /**
     * @param array{headers?: array<string,string>} $options TestClient options
     */
    public function body(string $path, array $options = []): string
    {
        return (string) $this->client->get($path, $options)->response()->getBody();
    }

    /**
     * The masked CSRF token rendered on a page (default: the login form).
     */
    public function csrfToken(string $path = '/'): string
    {
        return self::formToken($this->body($path));
    }

    /**
     * The masked CSRF token of the first form in an HTML body.
     */
    public static function formToken(string $html): string
    {
        $matches = [];
        if (preg_match('/name="_csrf" value="([^"]*)"/', $html, $matches) !== 1) {
            throw new RuntimeException('No CSRF field in the page');
        }

        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Sign in as a demo fixture user through the real login form.
     */
    public function signInAs(string $user): void
    {
        self::signIn($this->client, $user);
    }

    /**
     * Sign in through the semantic web client, including its cookie jar,
     * rendered radio choice and hidden CSRF control.
     */
    public function signInWebAs(string $user): void
    {
        $this->web->visit('/');
        $this->web->formSelector('form.stack')->submit(['user' => $user]);

        $status = $this->web->response()->getStatusCode();
        if ($status !== 303) {
            throw new RuntimeException("Semantic sign-in as {$user} failed with HTTP {$status}");
        }
    }

    /**
     * A second browser on the same application and database: its own cookies
     * and session, already signed in as $user.
     */
    public function newSession(string $user): TestClient
    {
        $client = TestClient::for($this->app);
        self::signIn($client, $user);

        return $client;
    }

    private static function signIn(TestClient $client, string $user): void
    {
        $token = self::formToken((string) $client->get('/')->response()->getBody());
        $response = $client->post('/', ['form' => ['_csrf' => $token, 'user' => $user]])->response();

        if ($response->getStatusCode() !== 303) {
            throw new RuntimeException("Sign-in as {$user} failed with HTTP {$response->getStatusCode()}");
        }
    }
}
