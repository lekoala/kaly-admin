<?php

declare(strict_types=1);

namespace Kaly\Admin\Tests\Support;

use InvalidArgumentException;

/**
 * Minimal Markdown catalog: declared prefixes, `##` groups and
 * `### ID — title` scenarios.
 *
 * Only headings that match the reserved scenario id participate. Other `###`
 * headings are documentation and are ignored. The parser deliberately does not
 * support front matter, tables beyond the prefix declaration, or a
 * specification language.
 */
final readonly class TestCatalog
{
    public const string ID_PATTERN = '[A-Z][0-9]{2}(?:\.[a-z][a-z0-9]*(?:-[a-z0-9]+)*)?';

    /**
     * @param array<string,CatalogScenario> $scenarios Insertion order preserved
     * @param array<string,string> $prefixes Prefix => family
     */
    private function __construct(
        public string $hash,
        public array $scenarios,
        public array $prefixes,
    ) {}

    public static function fromMarkdown(string $markdown): self
    {
        $lines = preg_split('/\R/', $markdown);
        if ($lines === false) {
            throw new InvalidArgumentException('The catalog could not be read');
        }

        $prefixes = self::parsePrefixes($lines);
        $entries = self::parseScenarios($lines);
        if ($prefixes === []) {
            throw new InvalidArgumentException('No prefix declaration was found in the catalog');
        }
        if ($entries === []) {
            throw new InvalidArgumentException('No scenario heading was found in the catalog');
        }

        $scenarios = [];
        foreach ($entries as $id => $entry) {
            $prefix = $id[0];
            if (!array_key_exists($prefix, $prefixes)) {
                throw new InvalidArgumentException("Scenario '{$id}' uses undeclared prefix '{$prefix}'");
            }
            $scenarios[$id] = new CatalogScenario(
                $id,
                $entry['title'],
                $entry['group'],
                trim(implode("\n", $entry['description'])),
            );
        }

        return new self(hash('sha256', $markdown), $scenarios, $prefixes);
    }

    /**
     * @param list<string> $lines
     * @return array<string,string>
     */
    private static function parsePrefixes(array $lines): array
    {
        $prefixes = [];
        $inConventions = false;

        foreach ($lines as $line) {
            $matches = [];
            if (preg_match('/^##\s+(.+?)\s*$/u', $line, $matches) === 1) {
                $inConventions = strcasecmp(trim($matches[1]), 'Identifier conventions') === 0;
                continue;
            }
            if (!$inConventions) {
                continue;
            }

            $matches = [];
            if (preg_match('/^\|\s*([A-Z])\s*\|\s*([^|]+)\s*\|/u', $line, $matches) !== 1) {
                continue;
            }

            $prefix = $matches[1];
            $family = trim($matches[2]);
            if ($family === '') {
                throw new InvalidArgumentException("Prefix '{$prefix}' has no family");
            }
            if (array_key_exists($prefix, $prefixes)) {
                throw new InvalidArgumentException("Duplicate prefix '{$prefix}' in the catalog");
            }
            $prefixes[$prefix] = $family;
        }

        return $prefixes;
    }

    /**
     * @param list<string> $lines
     * @return array<string,array{title:string,group:string,description:list<string>}>
     */
    private static function parseScenarios(array $lines): array
    {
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

                if (preg_match('/^[A-Z][0-9]/', $heading) === 1) {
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

        /** @var array<string,array{title:string,group:string,description:list<string>}> $entries */
        return $entries;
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
