<?php

/**
 * Main Helper File
 *
 * This file includes all helper functions from the Helpers directory
 * Individual helper groups are organized in separate files
 */

// Include Response Helper
require_once __DIR__ . '/Helpers/ResponseHelper.php';

// Add more helper files here as they are created
// require_once __DIR__ . '/Helpers/ValidationHelper.php';
// require_once __DIR__ . '/Helpers/FormatHelper.php';
// require_once __DIR__ . '/Helpers/FileHelper.php';
// require_once __DIR__ . '/Helpers/DateHelper.php';
// require_once __DIR__ . '/Helpers/StringHelper.php';

if (! function_exists('increment_app_version')) {
    /** Increments APP_VERSION minor segment in .env (12.15 → 12.16). Returns the new version. */
    function increment_app_version(?string $envPath = null): string
    {
        $path = $envPath ?? base_path('.env');
        if (! is_readable($path)) {
            throw new \RuntimeException(".env file not readable: {$path}");
        }

        $content = file_get_contents($path);
        if (! preg_match('/^APP_VERSION\s*=\s*(.+)$/m', $content, $m)) {
            throw new \RuntimeException('APP_VERSION not found in .env');
        }

        $raw = trim($m[1]);
        if ($raw !== '' && ($raw[0] === '"' || $raw[0] === "'")) {
            $raw = trim($raw, "\"'");
        }

        if (! preg_match('/^(\d+)\.(\d+)$/', $raw, $parts)) {
            throw new \RuntimeException("APP_VERSION must be major.minor (e.g. 12.15), got: {$raw}");
        }

        $newVersion = $parts[1] . '.' . ((int) $parts[2] + 1);

        $trimmed = trim($m[1]);
        $quote = '';
        if ($trimmed !== '' && $trimmed[0] === '"') {
            $quote = '"';
        } elseif ($trimmed !== '' && $trimmed[0] === "'") {
            $quote = "'";
        }

        $newLine = $quote === ''
            ? "APP_VERSION={$newVersion}"
            : "APP_VERSION={$quote}{$newVersion}{$quote}";

        $updated = preg_replace('/^APP_VERSION\s*=.*$/m', $newLine, $content, 1);
        file_put_contents($path, $updated);

        return $newVersion;
    }
}
