<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests\Support;

use InvalidArgumentException;

/**
 * Minimal Markdown catalog: `##` groups and `### ID — title` scenarios.
 *
 * Only headings that match the reserved scenario id participate. Other `###`
 * headings are documentation and are ignored. The parser deliberately does not
 * support front matter, tables or a specification language.
 */
final readonly class TestCatalog
{
    public const string ID_PATTERN = '[A-Z]\d{2}(?:\.[a-z0-9][a-z0-9-]*)?';

    /**
     * @param array<string,CatalogScenario> $scenarios Insertion order preserved
     */
    private function __construct(
        public string $hash,
        public array $scenarios,
    ) {}

    public static function fromMarkdown(string $markdown): self
    {
        $lines = preg_split('/\R/', $markdown);
        if ($lines === false) {
            throw new InvalidArgumentException('The catalog could not be read');
        }

        /** @var array<string,array{title:string,group:string,description:list<string>}> $entries */
        $entries = [];
        $group = '';
        $current = null;

        foreach ($lines as $line) {
            $matches = [];
            if (preg_match('/^##\s+(.+?)\s*$/u', $line, $matches) === 1) {
                $group = trim($matches[1]);
                $current = null;
                continue;
            }

            $matches = [];
            if (preg_match('/^###\s+(.+?)\s*$/u', $line, $matches) === 1) {
                $heading = trim($matches[1]);
                $scenario = self::parseHeading($heading);
                if ($scenario !== null) {
                    [$id, $title] = $scenario;
                    if (array_key_exists($id, $entries)) {
                        throw new InvalidArgumentException("Duplicate scenario '{$id}' in the catalog");
                    }
                    $entries[$id] = ['title' => $title, 'group' => $group, 'description' => []];
                    $current = $id;
                    continue;
                }

                if (preg_match('/^[A-Z]\d/', $heading) === 1) {
                    throw new InvalidArgumentException(
                        "Malformed scenario heading '{$heading}'; expected '### ID — Title'",
                    );
                }

                $current = null;
                continue;
            }

            if ($current !== null && trim($line) !== '') {
                $entries[$current]['description'][] = rtrim($line);
            }
        }

        if ($entries === []) {
            throw new InvalidArgumentException('No scenario heading was found in the catalog');
        }

        $scenarios = [];
        foreach ($entries as $id => $entry) {
            /** @var array{title:string,group:string,description:list<string>} $entry */
            $scenarios[$id] = new CatalogScenario(
                $id,
                $entry['title'],
                $entry['group'],
                trim(implode("\n", $entry['description'])),
            );
        }

        return new self(hash('sha256', $markdown), $scenarios);
    }

    /**
     * @return array{0:string,1:string}|null
     */
    private static function parseHeading(string $heading): ?array
    {
        $pattern = '/^(' . self::ID_PATTERN . ')\s*(?:—|–|-)\s*(.+)$/u';
        $matches = [];
        if (preg_match($pattern, $heading, $matches) !== 1) {
            return null;
        }

        $title = trim($matches[2]);
        if ($title === '') {
            throw new InvalidArgumentException("Scenario '{$matches[1]}' has an empty title");
        }

        return [$matches[1], $title];
    }
}
