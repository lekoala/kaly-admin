<?php

declare(strict_types=1);

/**
 * Shared test helpers, loaded by tests/bootstrap.php before discovery.
 */

/**
 * IDs from locally rendered data-grid rows (remote rows are not in the HTML).
 *
 * @return list<string>
 */
function htmlRowIds(string $html): array
{
    $matches = [];
    preg_match_all('/<tr data-row-key="([^"]+)"/', $html, $matches);

    return array_values($matches[1] ?? []);
}

/**
 * @return array<array-key,mixed>
 */
function jsonBody(string $body): array
{
    $decoded = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('Expected a JSON object');
    }

    return $decoded;
}

/**
 * Decode the server-rendered data-grid state block.
 *
 * @return array<string,mixed>
 */
function htmlStateBlock(string $html): array
{
    $matches = [];
    if (preg_match('/<script type="application\/json" data-state>(.*?)<\/script>/s', $html, $matches) !== 1) {
        throw new RuntimeException('Expected a data-grid state block');
    }
    $decoded = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('Expected the data-grid state block to be a JSON object');
    }
    /** @var array<string,mixed> $decoded */
    return $decoded;
}

/**
 * Decode the initial result embedded by a standard remote list.
 *
 * @return array<string,mixed>
 */
function htmlInitialResult(string $html): array
{
    $state = htmlStateBlock($html);
    $result = $state['initialResult'] ?? null;
    if (!is_array($result)) {
        throw new RuntimeException('Expected an initialResult in the data-grid state block');
    }
    /** @var array<string,mixed> $result */
    return $result;
}

/**
 * @return array<string,mixed>
 */
function htmlInitialQuery(string $html): array
{
    $state = htmlStateBlock($html);
    $query = $state['initialQuery'] ?? null;
    if (!is_array($query)) {
        throw new RuntimeException('Expected an initialQuery in the data-grid state block');
    }
    /** @var array<string,mixed> $query */
    return $query;
}

/**
 * @return list<array<string,mixed>>
 */
function htmlInitialRows(string $html): array
{
    return jsonRows(htmlInitialResult($html));
}

/**
 * @return list<string>
 */
function htmlInitialRowIds(string $html): array
{
    return array_map(static fn(array $row): string => jsonRowId($row), htmlInitialRows($html));
}

function htmlInitialTotal(string $html): int
{
    return jsonInt(htmlInitialResult($html), 'total');
}

/**
 * @param array<array-key,mixed> $data
 * @return list<array<string,mixed>>
 */
function jsonRows(array $data): array
{
    $rows = $data['rows'] ?? null;
    if (!is_array($rows)) {
        throw new RuntimeException('Expected a JSON rows array');
    }
    /** @var list<array<string,mixed>> $rows */
    return $rows;
}

/**
 * @param array<array-key,mixed> $data
 * @return array<string,mixed>
 */
function jsonMeta(array $data): array
{
    $meta = $data['meta'] ?? [];
    if (!is_array($meta)) {
        throw new RuntimeException('Expected a JSON meta object');
    }
    /** @var array<string,mixed> $meta */
    return $meta;
}

/**
 * @param array<array-key,mixed> $data
 */
function jsonInt(array $data, string $key): int
{
    $value = $data[$key] ?? null;
    if (!is_int($value)) {
        throw new RuntimeException("Expected an integer JSON field '{$key}'");
    }

    return $value;
}

/**
 * @param array<array-key,mixed> $data
 */
function jsonString(array $data, string $key): string
{
    $value = $data[$key] ?? null;
    if (!is_string($value)) {
        throw new RuntimeException("Expected a string JSON field '{$key}'");
    }

    return $value;
}

/**
 * @param array<string,mixed> $row
 */
function jsonRowId(array $row): string
{
    return jsonString($row, 'id');
}
