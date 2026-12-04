<?php

declare(strict_types=1);

use Demo\I18n\Feedback;
use Demo\I18n\Nav;
use Kaly\Admin\Admin;
use Kaly\Admin\Tests\DemoApp;

use function Kaly\Tests\expect;
use function Kaly\Tests\expectResponse;
use function Kaly\Tests\test;

const FRENCH = ['headers' => ['Accept-Language' => 'fr-BE,fr;q=0.9,en;q=0.5']];

function frenchBody(DemoApp $demo, string $path): string
{
    return (string) $demo->client->get($path, FRENCH)->response()->getBody();
}

/**
 * @return array<string,mixed>
 */
function catalog(string $file): array
{
    $catalog = require $file;
    if (!is_array($catalog)) {
        throw new RuntimeException("{$file} does not return an array");
    }

    /** @var array<string,mixed> $catalog */
    return $catalog;
}

return [
    test('U06.locale', static function (DemoApp $demo): void {
        $demo->signInAs('alice');

        // English stays the default without a preference.
        $english = $demo->body('/admin/customers');
        expect($english)->toContain('<html lang="en">')->toContain('Sign out')->toContain('>Customers</span>');

        $list = frenchBody($demo, '/admin/customers');
        // Package text, navigation keys resolved per render and data-grid labels.
        expect($list)
            ->toContain('<html lang="fr">')
            ->toContain('Se déconnecter')
            ->toContain('Aller à…')
            ->toContain('<span>Clients</span>')
            ->toContain('data-nav-group="Données"')
            ->toContain('"search":"Rechercher"');
        // Application text declared in the controller.
        expect($list)->toContain('>Statut</th>')->toContain('no-data="Aucun client ne correspond à cette recherche."');
        expect(frenchBody($demo, '/admin/customers/data'))->toContain('"label":"Voir"');

        // Validation errors come from the application's French catalogs.
        $token = $demo->csrfToken('/admin/customers/edit/c-1001');
        $invalid = $demo
            ->client
            ->post('/admin/customers/edit/c-1001', [
                ...FRENCH,
                'form' => ['_csrf' => $token, 'name' => '', 'email' => 'nope', 'status' => 'active'],
            ])
            ->response();
        expectResponse($invalid, 'invalid French update')->toHaveStatus(422);
        expect((string) $invalid->getBody())
            ->toContain('Ce champ ne doit pas être vide.')
            ->toContain('Cette adresse e-mail n’est pas valide.');

        // A flash stores a typed key and is translated where it is shown.
        $demo->client->post('/admin/customers/edit/c-1001', ['form' => [
            '_csrf' => $token,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'status' => 'active',
        ]]);
        expect(frenchBody($demo, '/admin/customers/show/c-1001'))
            ->toContain('<template data-admin-toast="success">Client enregistré.</template>')
            ->toContain('>Actif</span>');
    }),

    test('U06.choice', static function (DemoApp $demo): void {
        $token = $demo->csrfToken();
        $response = $demo->client->post('/language', ['form' => ['_csrf' => $token, 'locale' => 'fr']])->response();
        expectResponse($response, 'choose French')->toHaveStatus(303)->toHaveLocation('/');
        expect($demo->body('/'))->toContain('<html lang="fr">')->toContain('<h1>Connexion</h1>');

        // The choice survives sign-in and wins over the browser preference.
        $demo->signInAs('alice');
        $admin = (string) $demo
            ->client
            ->get('/admin', ['headers' => ['Accept-Language' => 'en']])
            ->response()
            ->getBody();
        expect($admin)->toContain('<html lang="fr">')->toContain('Tableau de bord');

        // An unsupported value changes nothing; the form is CSRF-protected.
        $demo->client->post('/language', ['form' => ['_csrf' => $demo->csrfToken('/admin'), 'locale' => 'de']]);
        expect($demo->body('/admin'))->toContain('<html lang="fr">');
        expectResponse(
            $demo->client->post('/language', ['form' => ['locale' => 'en']])->response(),
            'language without CSRF',
        )->toHaveStatus(403);
    }),

    test('U06.catalogs', static function (): void {
        $catalogs = [
            Admin::langDir() . '/admin' => ['en', 'fr'],
            dirname(__DIR__) . '/examples/demo/lang/messages' => ['en', 'fr'],
        ];
        foreach ($catalogs as $base => $locales) {
            $reference = array_keys(catalog("{$base}.en.php"));
            foreach ($locales as $locale) {
                expect(array_keys(catalog("{$base}.{$locale}.php")))->toBe($reference);
            }
        }

        // Every typed key the demo uses exists in every locale.
        foreach (['en', 'fr'] as $locale) {
            $messages = catalog(dirname(__DIR__) . "/examples/demo/lang/messages.{$locale}.php");
            foreach ([...Nav::cases(), ...Feedback::cases()] as $key) {
                expect(array_key_exists($key->id(), $messages))->toBeTrue();
            }
        }
    }),
];
