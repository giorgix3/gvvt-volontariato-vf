<?php

declare(strict_types=1);

/**
 * Bootstrap – loaded by every public entry-point.
 *
 * Responsibilities:
 *  1. Load environment variables from .env (secret management).
 *  2. Register the Composer autoloader.
 *  3. Return the application config array.
 */

// ── Autoloader ───────────────────────────────────────────────────────────────
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    exit('Application not installed – run "composer install" first.');
}
require $autoload;

// ── Environment / secrets ────────────────────────────────────────────────────
// phpdotenv loads .env from the project root (one level above public/).
// In CI/production the real .env is never committed; GitHub Actions injects
// secrets as environment variables directly, so phpdotenv is a no-op there.
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();         // safeLoad() is silent when .env is absent

// Required variables – missing in production = fail fast.
$dotenv->required([
    'VF_BASE_URL',
    'VF_APP_KEY',
    'VF_CID',
])->notEmpty();

// ── Config ───────────────────────────────────────────────────────────────────
return require __DIR__ . '/../config/app.php';
