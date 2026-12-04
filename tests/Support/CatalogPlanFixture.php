<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests\Support;

/**
 * Builds plan documents shaped like `kaly-tests --plan --json`.
 */
final class CatalogPlanFixture
{
    /**
     * @param list<string> $names Test names, as they appear after `file::`
     * @return array<string,mixed>
     */
    public static function make(
        array $names,
        string $selection = 'full',
        bool $inventoryRestricted = false,
        bool $filtered = false,
        ?string $emptyReason = null,
        int $planningErrors = 0,
        ?int $definitionCount = null,
        ?int $caseCount = null,
    ): array {
        $tests = [];
        foreach ($names as $index => $name) {
            $id = "tests/Fixture{$index}.test.php::{$name}";
            $tests[] = [
                'id' => $id,
                'file' => "tests/Fixture{$index}.test.php",
                'line' => 1,
                'cases' => 1,
                'caseIds' => [$id],
                'skip' => null,
            ];
        }

        return [
            'schemaVersion' => 1,
            'kind' => 'plan',
            'selection' => null,
            'scope' => [
                'selection' => $selection,
                'inventoryRestricted' => $inventoryRestricted,
                'filtered' => $filtered,
            ],
            'totals' => [
                'definitions' => $definitionCount ?? count($tests),
                'cases' => $caseCount ?? count($tests),
                'planningErrors' => $planningErrors,
            ],
            'tests' => $tests,
            'planningErrors' => $planningErrors === 0 ? [] : [['message' => 'fixture planning error']],
            'emptyReason' => $emptyReason,
        ];
    }
}
