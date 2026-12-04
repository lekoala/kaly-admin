#!/usr/bin/env php
<?php

declare(strict_types=1);

use Kaly\Admin\Tests\Support\CatalogDiff;
use Kaly\Admin\Tests\Support\TestCatalog;

require dirname(__DIR__) . '/vendor/autoload.php';

/**
 * Compare the scenario catalog with a complete Kaly Tests plan.
 *
 * This is a Kaly Admin spike, not a Kaly Tests feature: it shells out to the
 * planner, reads the documented scenarios, and reports presence. It acquires no
 * resources and never executes a test.
 */

/**
 * @return array<string,string|bool>
 */
function catalogOptions(): array
{
    $raw = getopt('', ['catalog:', 'bootstrap:', 'plan-json:', 'kaly-tests:', 'require-complete', 'help']);
    if ($raw === false) {
        throw new InvalidArgumentException('Could not parse command-line options');
    }

    $options = [];
    foreach ($raw as $name => $value) {
        if (is_string($name)) {
            $options[$name] = $value;
        }
    }

    return $options;
}

function catalogPath(string $root, string $path): string
{
    return str_starts_with($path, '/') ? $path : $root . '/' . $path;
}

function catalogUsage(): string
{
    return <<<'TEXT'
        Usage: php tools/test-catalog.php [options]

          --catalog=FILE       Scenario catalog (default: docs/test-catalog.md)
          --bootstrap=FILE     Kaly Tests bootstrap (default: tests/bootstrap.php)
          --kaly-tests=FILE    Kaly Tests binary (default: vendor/bin/kaly-tests)
          --plan-json=FILE     Use an existing plan document instead of running the planner
          --require-complete   Exit 1 when a documented scenario has no implementation
          --help               Show this help

        A full, unrestricted plan is required. Restricted, filtered, empty or invalid
        plans are rejected so the report cannot claim false missing scenarios.
        TEXT;
}

/**
 * @return array<string,mixed>
 */
function catalogReadPlan(string $path): array
{
    if (!is_file($path)) {
        throw new RuntimeException("Could not read the plan '{$path}'");
    }
    $json = file_get_contents($path);
    if ($json === false) {
        throw new RuntimeException("Could not read the plan '{$path}'");
    }
    $plan = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($plan)) {
        throw new RuntimeException("The plan '{$path}' is not a JSON object");
    }
    /** @var array<string,mixed> $plan */
    return $plan;
}

/**
 * @return array<string,mixed>
 */
function catalogRunPlanner(string $binary, string $bootstrap): array
{
    $temporary = tempnam(sys_get_temp_dir(), 'kaly-plan-');
    if ($temporary === false) {
        throw new RuntimeException('Could not create a temporary plan file');
    }

    try {
        $command =
            escapeshellarg(PHP_BINARY)
            . ' '
            . escapeshellarg($binary)
            . ' --bootstrap='
            . escapeshellarg($bootstrap)
            . ' --plan --json='
            . escapeshellarg($temporary)
            . ' 2>&1';
        $output = [];
        $exit = 0;
        exec($command, $output, $exit);

        if ($exit !== 0) {
            throw new RuntimeException("kaly-tests --plan failed:\n" . implode("\n", $output));
        }

        return catalogReadPlan($temporary);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
}

try {
    $options = catalogOptions();
    if (array_key_exists('help', $options)) {
        fwrite(STDOUT, catalogUsage() . PHP_EOL);
        exit(0);
    }

    $root = getcwd();
    if ($root === false) {
        throw new RuntimeException('Could not determine the working directory');
    }

    $catalogPath = $options['catalog'] ?? 'docs/test-catalog.md';
    $bootstrap = $options['bootstrap'] ?? 'tests/bootstrap.php';
    $binary = $options['kaly-tests'] ?? 'vendor/bin/kaly-tests';
    if (!is_string($catalogPath) || !is_string($bootstrap) || !is_string($binary)) {
        throw new InvalidArgumentException('Option values must be strings');
    }

    $catalogFile = catalogPath($root, $catalogPath);
    if (!is_file($catalogFile)) {
        throw new RuntimeException("Could not read the catalog '{$catalogPath}'");
    }
    $markdown = file_get_contents($catalogFile);
    if ($markdown === false) {
        throw new RuntimeException("Could not read the catalog '{$catalogPath}'");
    }
    $catalog = TestCatalog::fromMarkdown($markdown);

    $planJson = $options['plan-json'] ?? null;
    if (is_string($planJson)) {
        $plan = catalogReadPlan(catalogPath($root, $planJson));
    } else {
        $plan = catalogRunPlanner(catalogPath($root, $binary), catalogPath($root, $bootstrap));
    }

    $diff = CatalogDiff::fromPlan($catalog, $plan);
    $missing = $diff->missing();
    $duplicates = $diff->duplicates();

    fwrite(STDOUT, "Catalog: {$catalogPath}" . PHP_EOL);
    fwrite(STDOUT, "SHA-256: {$catalog->hash}" . PHP_EOL);
    fwrite(STDOUT, 'Scenarios documented: ' . count($catalog->scenarios) . PHP_EOL);
    fwrite(STDOUT, 'Implemented: ' . $diff->implementedCount() . PHP_EOL);
    fwrite(STDOUT, 'Missing: ' . count($missing) . PHP_EOL);
    fwrite(STDOUT, 'Unknown prefixes: ' . count($diff->unknownPrefixes) . PHP_EOL);
    fwrite(STDOUT, 'Unknown scenarios: ' . count($diff->unknown) . PHP_EOL);
    fwrite(STDOUT, 'Invalid references: ' . count($diff->invalid) . PHP_EOL);
    fwrite(STDOUT, 'Duplicate implementations: ' . count($duplicates) . PHP_EOL);
    fwrite(STDOUT, 'Uncatalogued tests: ' . count($diff->uncatalogued) . PHP_EOL);
    fwrite(STDOUT, 'Execution status: not evaluated (plan only)' . PHP_EOL);

    foreach ($missing as $scenario) {
        fwrite(STDOUT, PHP_EOL . "MISSING  {$scenario->id} — {$scenario->title}");
    }
    foreach ($diff->unknownPrefixes as $id) {
        fwrite(STDOUT, PHP_EOL . "UNKNOWN PREFIX  {$id}");
    }
    foreach ($diff->unknown as $id) {
        fwrite(STDOUT, PHP_EOL . "UNKNOWN SCENARIO  {$id}");
    }
    foreach ($diff->invalid as $id) {
        fwrite(STDOUT, PHP_EOL . "INVALID  {$id} (identifier-only test name required)");
    }
    foreach ($duplicates as $id => $ids) {
        $title = $catalog->scenarios[$id]->title ?? '';
        fwrite(STDOUT, PHP_EOL . "DUPLICATE  {$id} — {$title}");
        foreach ($ids as $testId) {
            fwrite(STDOUT, PHP_EOL . "           {$testId}");
        }
    }
    foreach ($diff->uncatalogued as $id) {
        fwrite(STDOUT, PHP_EOL . "UNCATALOGUED  {$id}");
    }
    fwrite(STDOUT, PHP_EOL);

    if ($diff->hasErrors()) {
        exit(1);
    }
    if (array_key_exists('require-complete', $options) && !$diff->isComplete()) {
        exit(1);
    }

    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, 'test-catalog: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
