<?php
/**
 * ClearCut configuration
 *
 * Edit this file to configure the application for your server.
 * Prefer setting PIXELCUT_API_KEY as an environment variable when possible.
 *
 * Never commit a real Pixelcut API key to GitHub.
 * Never put the API key in HTML, CSS, or JavaScript.
 */

declare(strict_types=1);

$localConfig = __DIR__ . DIRECTORY_SEPARATOR . 'config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

/* -------------------------------------------------------------------------- */
/* Application                                                                */
/* -------------------------------------------------------------------------- */

define('APP_NAME', 'ClearCut');
define('APP_VERSION', '1.0.0');

/**
 * Set to true only while developing. Leave false on shared hosting so
 * visitors never see PHP errors or internal details.
 */
define('APP_DEBUG', false);

/* -------------------------------------------------------------------------- */
/* Pixelcut API                                                               */
/* -------------------------------------------------------------------------- */

define('PIXELCUT_API_URL', 'https://api.developer.pixelcut.ai/v1/remove-background');

/**
 * Fallback API key used only when the PIXELCUT_API_KEY environment
 * variable is not set. Leave this empty in GitHub copies of the project.
 *
 * Example:
 * define('PIXELCUT_API_KEY_FALLBACK', 'sk_your_key_here');
 *
 * Prefer putting the real key in config.local.php (not committed to GitHub).
 */
if (!defined('PIXELCUT_API_KEY_FALLBACK')) {
    define('PIXELCUT_API_KEY_FALLBACK', '');
}

/**
 * Optional public website URL, with no trailing slash.
 * Example: https://example.com/clearcut
 *
 * Pixelcut's JSON image_url mode can only work when Pixelcut's servers
 * can download the uploaded file from the internet. Local XAMPP URLs
 * such as http://localhost/... are not reachable, so ClearCut uses
 * multipart file upload unless a public URL is configured here.
 */
define('APP_PUBLIC_URL', '');

/**
 * When true, and APP_PUBLIC_URL is a public https URL, ClearCut sends
 * {"image_url": "...", "format": "png"} to Pixelcut.
 * When false (recommended for XAMPP), ClearCut uploads the image bytes.
 */
define('PIXELCUT_USE_IMAGE_URL', false);

/* -------------------------------------------------------------------------- */
/* MySQL database                                                             */
/* -------------------------------------------------------------------------- */

/**
 * Use localhost when PHP runs on the same hosting as MySQL (typical cPanel).
 * Change this only if your host gives a different MySQL hostname.
 *
 * Prefer putting real database login details in config.local.php.
 */
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', '');
}
if (!defined('DB_USER')) {
    define('DB_USER', '');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

/* -------------------------------------------------------------------------- */
/* Uploads and outputs                                                        */
/* -------------------------------------------------------------------------- */

define('UPLOAD_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'uploads');
define('OUTPUT_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'outputs');

/** Maximum upload size: 8 MB */
define('MAX_FILE_SIZE', 8 * 1024 * 1024);

/**
 * Delete leftover files in uploads/ and outputs/ older than this
 * many seconds. 3600 = 1 hour.
 */
define('CLEANUP_MAX_AGE', 3600);

/** Allowed MIME types checked with finfo_file(). */
define('ALLOWED_MIME_TYPES', [
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/webp',
    'image/gif',
]);

/** Allowed filename extensions. The original name is never trusted as a path. */
define('ALLOWED_EXTENSIONS', [
    'jpg',
    'jpeg',
    'png',
    'webp',
    'gif',
]);

/** Maps a validated MIME type to a safe file extension. */
define('MIME_EXTENSION_MAP', [
    'image/jpeg' => 'jpg',
    'image/jpg'  => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
]);

/* -------------------------------------------------------------------------- */
/* Resolve the Pixelcut API key                                               */
/* -------------------------------------------------------------------------- */

/**
 * Read an environment variable from common PHP locations.
 */
function clearcut_env(string $name): string
{
    $candidates = [
        getenv($name),
        $_SERVER[$name] ?? null,
        $_ENV[$name] ?? null,
    ];

    foreach ($candidates as $value) {
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
    }

    return '';
}

$resolvedApiKey = clearcut_env('PIXELCUT_API_KEY');

if ($resolvedApiKey === '') {
    $resolvedApiKey = PIXELCUT_API_KEY_FALLBACK;
}

define('PIXELCUT_API_KEY', $resolvedApiKey);
