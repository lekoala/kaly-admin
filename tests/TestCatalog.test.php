<?php

declare(strict_types=1);

use Kaly\Admin\Tests\Support\CatalogDiff;
use Kaly\Admin\Tests\Support\CatalogPlanFixture;
use Kaly\Admin\Tests\Support\CatalogScenario;
use Kaly\Admin\Tests\Support\TestCatalog;

use function Kaly\Tests\expect;
use function Kaly\Tests\test;

$markdown = <<<'MD'
    # Catalog

    ## Query

    ### Q01 — First scenario

    First description.

    ### Q02 — Second scenario

    Second description.

    ## UI

    ### U01.plain — Plain scenario

    Third description.

    ### Notes

    Not a scenario.
    MD;

return [
    test('catalog parser reads grouped scenarios and keeps the raw hash', static function () use ($markdown): void {
        $catalog = TestCatalog::fromMarkdown($markdown);

        expect(array_keys($catalog->scenarios))->toBe(['Q01', 'Q02', 'U01.plain']);
        expect($catalog->scenarios['Q01']->group)->toBe('Query');
        expect($catalog->scenarios['Q01']->title)->toBe('First scenario');
        expect($catalog->scenarios['Q01']->description)->toBe('First description.');
        expect($catalog->scenarios['U01.plain']->group)->toBe('UI');
        expect($catalog->hash)->toBe(hash('sha256', $markdown));
    }),

    test('catalog parser rejects duplicate and malformed scenario headings', static function (): void {
        expect(static fn() => TestCatalog::fromMarkdown("### Q01 — One\n### Q01 — Two\n"))
            ->toThrow(InvalidArgumentException::class);
        expect(static fn() => TestCatalog::fromMarkdown("### Q1 — One\n"))->toThrow(InvalidArgumentException::class);
        expect(static fn() => TestCatalog::fromMarkdown("### Q01 One\n"))->toThrow(InvalidArgumentException::class);
        expect(static fn() => TestCatalog::fromMarkdown("### Q01 — \n"))->toThrow(InvalidArgumentException::class);
    }),

    test('catalog parser ignores non-scenario headings and requires one scenario', static function (): void {
        expect(static fn() => TestCatalog::fromMarkdown("### Notes\n\nNothing executable.\n"))
            ->toThrow(InvalidArgumentException::class);

        $catalog = TestCatalog::fromMarkdown("### Notes\n\nText.\n\n### Q01 — One\n\nBody.\n");
        expect(array_keys($catalog->scenarios))->toBe(['Q01']);
    }),

    test('catalog diff separates implemented, missing, unknown, invalid and uncatalogued', static function () use (
        $markdown,
    ): void {
        $catalog = TestCatalog::fromMarkdown($markdown);
        $plan = CatalogPlanFixture::make([
            'Q01',
            'Q01',
            'Q01: old title',
            'R03/R04',
            'Q99',
            'an ordinary test',
        ]);

        $diff = CatalogDiff::fromPlan($catalog, $plan);

        expect(array_keys($diff->implementations))->toBe(['Q01']);
        expect(array_keys($diff->duplicates()))->toBe(['Q01']);
        expect(array_map(static fn(CatalogScenario $scenario): string => $scenario->id, $diff->missing()))->toBe([
            'Q02',
            'U01.plain',
        ]);
        expect($diff->unknown)->toBe(['tests/Fixture4.test.php::Q99']);
        expect($diff->invalid)->toBe([
            'tests/Fixture2.test.php::Q01: old title',
            'tests/Fixture3.test.php::R03/R04',
        ]);
        expect($diff->uncatalogued)->toBe(['tests/Fixture5.test.php::an ordinary test']);
        expect($diff->hasErrors())->toBeTrue();
        expect($diff->isComplete())->toBeFalse();
    }),

    test('catalog diff counts definitions rather than dataset cases', static function () use ($markdown): void {
        $catalog = TestCatalog::fromMarkdown($markdown);
        $plan = CatalogPlanFixture::make(['Q01', 'Q02', 'U01.plain'], definitionCount: 3, caseCount: 17);

        $diff = CatalogDiff::fromPlan($catalog, $plan);

        expect($diff->implementedCount())->toBe(3);
        expect($diff->isComplete())->toBeTrue();
        expect($diff->hasErrors())->toBeFalse();
    }),

    test('catalog diff rejects a plan that is not complete and unrestricted', static function () use ($markdown): void {
        $catalog = TestCatalog::fromMarkdown($markdown);
        $cases = [
            ['The plan is filtered', CatalogPlanFixture::make(['Q01'], filtered: true)],
            ['The plan inventory is restricted', CatalogPlanFixture::make(['Q01'], inventoryRestricted: true)],
            [
                'The catalog needs an unrestricted full-inventory plan',
                CatalogPlanFixture::make(['Q01'], selection: 'targeted'),
            ],
            [
                'The catalog needs an unrestricted full-inventory plan',
                CatalogPlanFixture::make(['Q01'], selection: 'changed'),
            ],
            ['The plan is empty or incomplete', CatalogPlanFixture::make([], emptyReason: 'no_workspace_changes')],
            ['The plan contains planning errors', CatalogPlanFixture::make(['Q01'], planningErrors: 1)],
            ['The plan definition count is inconsistent', CatalogPlanFixture::make(['Q01', 'Q02'], definitionCount: 1)],
        ];

        foreach ($cases as [$message, $plan]) {
            expect(static fn() => CatalogDiff::fromPlan($catalog, $plan))
                ->toThrow(InvalidArgumentException::class, messageContains: $message);
        }
    }),
];
