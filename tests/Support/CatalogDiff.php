<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests\Support;

use InvalidArgumentException;

/**
 * Presence comparison between the catalog and a complete Kaly Tests plan.
 *
 * Execution status is deliberately absent: this answers "is there an
 * implementation at all", not "did it pass".
 */
final readonly class CatalogDiff
{
    /**
     * @param array<string,list<string>> $implementations Scenario id => test ids
     * @param list<string> $unknownPrefixes Identifier-shaped tests with an undeclared prefix
     * @param list<string> $unknown Identifier-shaped tests absent from the catalog
     * @param list<string> $invalid Tests that still carry a title or a combined id
     * @param list<string> $uncatalogued Ordinary tests outside the catalog
     */
    public function __construct(
        public TestCatalog $catalog,
        public array $implementations,
        public array $unknownPrefixes,
        public array $unknown,
        public array $invalid,
        public array $uncatalogued,
    ) {}

    /**
     * @param array<string,mixed> $plan A `kaly-tests --plan --json` document
     */
    public static function fromPlan(TestCatalog $catalog, array $plan): self
    {
        self::assertComplete($plan);

        /** @var list<array<string,mixed>> $tests */
        $tests = $plan['tests'];
        $implementations = [];
        $unknownPrefixes = [];
        $unknown = [];
        $invalid = [];
        $uncatalogued = [];

        foreach ($tests as $test) {
            $id = $test['id'] ?? null;
            if (!is_string($id) || $id === '') {
                throw new InvalidArgumentException('Every planned test must expose a string id');
            }

            $name = self::testName($id);
            if (preg_match('/^' . TestCatalog::ID_PATTERN . '$/u', $name) === 1) {
                $prefix = $name[0];
                if (!array_key_exists($prefix, $catalog->prefixes)) {
                    $unknownPrefixes[] = $id;
                    continue;
                }
                if (!array_key_exists($name, $catalog->scenarios)) {
                    $unknown[] = $id;
                    continue;
                }
                $implementations[$name][] = $id;
                continue;
            }

            if (preg_match('/^[A-Z][0-9]/u', $name) === 1) {
                $invalid[] = $id;
                continue;
            }

            $uncatalogued[] = $id;
        }

        return new self($catalog, $implementations, $unknownPrefixes, $unknown, $invalid, $uncatalogued);
    }

    /**
     * @return list<CatalogScenario> In catalog order
     */
    public function missing(): array
    {
        $missing = [];
        foreach ($this->catalog->scenarios as $id => $scenario) {
            if (!array_key_exists($id, $this->implementations)) {
                $missing[] = $scenario;
            }
        }

        return $missing;
    }

    /**
     * @return array<string,list<string>> Scenario id => test ids
     */
    public function duplicates(): array
    {
        return array_filter($this->implementations, static fn(array $ids): bool => count($ids) > 1);
    }

    public function implementedCount(): int
    {
        return count($this->implementations);
    }

    public function isComplete(): bool
    {
        return $this->missing() === [];
    }

    public function hasErrors(): bool
    {
        return (
            $this->unknownPrefixes !== []
            || $this->unknown !== []
            || $this->invalid !== []
            || $this->duplicates() !== []
        );
    }

    /**
     * @param array<string,mixed> $plan
     */
    private static function assertComplete(array $plan): void
    {
        self::assertDocument($plan);
        self::assertScope($plan);
        self::assertInventory($plan);
    }

    /**
     * @param array<string,mixed> $plan
     */
    private static function assertDocument(array $plan): void
    {
        if (($plan['kind'] ?? null) !== 'plan') {
            throw new InvalidArgumentException('Expected a Kaly Tests plan document');
        }
        if (($plan['schemaVersion'] ?? null) !== 1) {
            throw new InvalidArgumentException('Unsupported Kaly Tests plan schema version');
        }
        if (($plan['emptyReason'] ?? null) !== null) {
            throw new InvalidArgumentException('The plan is empty or incomplete');
        }
    }

    /**
     * @param array<string,mixed> $plan
     */
    private static function assertScope(array $plan): void
    {
        $scope = $plan['scope'] ?? null;
        if (!is_array($scope)) {
            throw new InvalidArgumentException('The plan has no scope information');
        }
        if (($scope['selection'] ?? null) !== 'full') {
            throw new InvalidArgumentException('The catalog needs an unrestricted full-inventory plan');
        }
        if (($scope['inventoryRestricted'] ?? true) !== false) {
            throw new InvalidArgumentException('The plan inventory is restricted');
        }
        if (($scope['filtered'] ?? true) !== false) {
            throw new InvalidArgumentException('The plan is filtered');
        }
    }

    /**
     * @param array<string,mixed> $plan
     */
    private static function assertInventory(array $plan): void
    {
        $totals = $plan['totals'] ?? null;
        if (!is_array($totals) || ($totals['planningErrors'] ?? -1) !== 0) {
            throw new InvalidArgumentException('The plan contains planning errors');
        }
        $errors = $plan['planningErrors'] ?? null;
        if (!is_array($errors) || $errors !== []) {
            throw new InvalidArgumentException('The plan contains planning errors');
        }

        $tests = $plan['tests'] ?? null;
        if (!is_array($tests)) {
            throw new InvalidArgumentException('The plan has no test inventory');
        }
        if (count($tests) !== ($totals['definitions'] ?? -1)) {
            throw new InvalidArgumentException('The plan definition count is inconsistent');
        }
    }

    private static function testName(string $id): string
    {
        $separator = strrpos($id, '::');

        return $separator === false ? $id : substr($id, $separator + 2);
    }
}
