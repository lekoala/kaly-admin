<?php

declare(strict_types=1);

/**
 * Rebuild the package icon sprite from an extracted @tabler/icons package.
 *
 *   npm pack @tabler/icons@3.55.0 && tar -xzf tabler-icons-3.55.0.tgz
 *   php tools/icons/build-sprite.php path/to/package
 *
 * Only the names listed in icons.txt are copied (outline style). Each icon
 * becomes a <symbol id="name"> referenced as <use href="icons.svg#name">.
 * Presentation attributes sit on each symbol: a <use> instance does not inherit
 * them from the sprite root.
 */

$source = $argv[1] ?? '';
if ($source === '' || !is_dir($source . '/icons/outline')) {
    fwrite(STDERR, "Usage: php tools/icons/build-sprite.php <extracted @tabler/icons package dir>\n");
    exit(1);
}
$package = json_decode((string) file_get_contents($source . '/package.json'), true, flags: JSON_THROW_ON_ERROR);
$version = is_array($package) && is_string($package['version'] ?? null) ? $package['version'] : 'unknown';

$names = array_values(array_filter(array_map(trim(...), file(__DIR__ . '/icons.txt') ?: []), static fn(string $line): bool => $line !== '' && !str_starts_with($line, '#')));
sort($names);

$symbols = [];
foreach ($names as $name) {
    if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
        throw new RuntimeException("Invalid icon name '{$name}'");
    }
    $svg = file_get_contents("{$source}/icons/outline/{$name}.svg");
    if ($svg === false) {
        throw new RuntimeException("Unknown Tabler icon '{$name}'");
    }
    preg_match_all('/<(path|circle|rect|line|polyline|polygon|ellipse)\b[^>]*\/>/', $svg, $matches);
    $shapes = array_filter($matches[0], static fn(string $shape): bool => !str_contains($shape, 'stroke="none"'));
    $symbols[] = "  <symbol id=\"{$name}\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\">" . implode('', array_map(trim(...), $shapes)) . '</symbol>';
}

$target = dirname(__DIR__, 2) . "/assets/vendor/tabler-icons/{$version}";
if (!is_dir($target) && !mkdir($target, 0o777, true)) {
    throw new RuntimeException("Cannot create {$target}");
}
copy($source . '/LICENSE', $target . '/LICENSE');
file_put_contents(
    $target . '/icons.svg',
    "<svg xmlns=\"http://www.w3.org/2000/svg\">\n"
    . "  <!-- Tabler Icons {$version} (MIT), outline subset: tools/icons/icons.txt -->\n"
    . implode("\n", $symbols) . "\n</svg>\n",
);
echo count($symbols) . " icons -> {$target}/icons.svg\n";
