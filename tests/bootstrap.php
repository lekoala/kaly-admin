<?php

declare(strict_types=1);

/**
 * Explicit test environment, loaded by kaly-tests before discovery.
 */
$_ENV['IGNORE_DOT_ENV'] = '1';
$_ENV['APP_DEBUG'] = 'false';
$_ENV['APP_TIMEZONE'] = 'UTC';
$_ENV['APP_LOCALES'] = 'en';

// Production-shaped asset URLs without publishing files.
$_ENV['APP_ASSETS_VERSION'] = 'test';

require __DIR__ . '/helpers.php';
