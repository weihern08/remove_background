<?php
/**
 * Shared helper functions for ClearCut.
 *
 * These functions keep process.php and download.php easier to read.
 */

declare(strict_types=1);

/**
 * Send a JSON response and stop the script.
 *
 * @param array<string, mixed> $data
 */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');

    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Send a user-friendly JSON error and stop the script.
 */
function json_error(string $message, int $status = 400): void
{
    json_response([
        'success' => false,
        'message' => $message,
    ], $status);
}

/**
 * Write a technical message to the PHP error log. Never shown to visitors.
 */
function app_log(string $message): void
{
    error_log('ClearCut: ' . $message);
}

/**
 * Create the uploads and outputs folders when they are missing.
 */
function ensure_directories(): void
{
    foreach ([UPLOAD_DIR, OUTPUT_DIR] as $directory) {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            app_log('Unable to create directory: ' . $directory);
            json_error('The server could not prepare storage folders.', 500);
        }
    }
}

/**
 * Delete leftover files so uploads/ and outputs/ do not grow forever.
 */
function cleanup_old_files(?string $directory = null, int $maxAge = CLEANUP_MAX_AGE): void
{
    $directories = $directory === null ? [UPLOAD_DIR, OUTPUT_DIR] : [$directory];

    foreach ($directories as $dir) {
        if (!is_dir($dir)) {
            continue;
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*');
        if ($files === false) {
            continue;
        }

        $now = time();

        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }

            $name = basename($file);
            if ($name === '.htaccess' || $name === '.gitkeep' || $name === 'index.html') {
                continue;
            }

            if (($now - filemtime($file)) > $maxAge) {
                @unlink($file);
            }
        }
    }

    if ($directory === null) {
        cleanup_old_results($maxAge);
    }
}

/**
 * Delete a file if it exists.
 */
function delete_file(?string $path): void
{
    if ($path !== null && $path !== '' && is_file($path)) {
        @unlink($path);
    }
}

/**
 * Create a random identifier that is safe to use in filenames and URLs.
 */
function random_id(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

/**
 * Accept only hex result identifiers. This blocks ../ path tricks.
 */
function is_safe_id(string $id): bool
{
    return (bool) preg_match('/^[a-f0-9]{16,64}$/', $id);
}

/**
 * HTML-escape a value for safe output in templates.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return the file extension that belongs to a validated MIME type.
 */
function extension_from_mime(string $mime): ?string
{
    $mime = strtolower(trim($mime));

    return MIME_EXTENSION_MAP[$mime] ?? null;
}

/**
 * Detect whether this request is coming from a local development server.
 */
function is_localhost_host(?string $host = null): bool
{
    $host = strtolower($host ?? ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;

    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

/**
 * Build the public base URL of this application (no trailing slash).
 */
function app_base_url(): string
{
    if (APP_PUBLIC_URL !== '') {
        return rtrim(APP_PUBLIC_URL, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');

    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    // api/process.php lives in /api, so the app root is one level up.
    if (str_ends_with($scriptDir, '/api')) {
        $scriptDir = substr($scriptDir, 0, -4);
    }

    $scriptDir = rtrim($scriptDir, '/');

    return $scheme . '://' . $host . $scriptDir;
}

/**
 * Decide whether Pixelcut should receive an image_url or a multipart file.
 *
 * image_url only works when Pixelcut can download the file from the internet.
 */
function should_use_image_url(): bool
{
    if (!PIXELCUT_USE_IMAGE_URL) {
        return false;
    }

    $public = APP_PUBLIC_URL !== '' ? rtrim(APP_PUBLIC_URL, '/') : app_base_url();
    $parts = parse_url($public);
    $host = strtolower((string) ($parts['host'] ?? ''));
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));

    if ($scheme !== 'https' && $scheme !== 'http') {
        return false;
    }

    if (is_localhost_host($host)) {
        return false;
    }

    return true;
}

/**
 * Allow only HTTPS Pixelcut result URLs. This reduces SSRF risk.
 */
function is_safe_pixelcut_result_url(string $url): bool
{
    $parts = parse_url($url);

    if (!is_array($parts)) {
        return false;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));

    if ($scheme !== 'https' || $host === '') {
        return false;
    }

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return false;
    }

    return str_ends_with($host, 'pixelcut.app')
        || str_ends_with($host, 'pixelcut.ai');
}

/**
 * Confirm that a saved file is a real PNG image.
 */
function is_png_file(string $path): bool
{
    if (!is_file($path) || filesize($path) < 24) {
        return false;
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        return false;
    }

    $bytes = fread($handle, 8);
    fclose($handle);

    if ($bytes !== "\x89PNG\r\n\x1a\n") {
        return false;
    }

    $info = @getimagesize($path);
    if ($info === false || (int) ($info[2] ?? 0) !== IMAGETYPE_PNG) {
        return false;
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $path);
            finfo_close($finfo);
            if ($mime !== 'image/png') {
                return false;
            }
        }
    }

    return true;
}

/**
 * Call the Pixelcut Background Removal API.
 *
 * @return array{result_url: string}
 */
function call_pixelcut_api(string $uploadPath, string $mimeType, string $publicImageUrl = ''): array
{
    if (!function_exists('curl_init')) {
        json_error('Unable to connect to Pixelcut.', 500);
    }

    $apiKey = PIXELCUT_API_KEY;

    if ($apiKey === '' || $apiKey === 'YOUR_API_KEY_HERE') {
        json_error('Pixelcut API key is not configured. Add your key in config.php or as PIXELCUT_API_KEY.', 500);
    }

    $ch = curl_init(PIXELCUT_API_URL);

    if ($ch === false) {
        json_error('Unable to connect to Pixelcut.', 500);
    }

    $useImageUrl = $publicImageUrl !== '' && should_use_image_url();

    if ($useImageUrl) {
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-API-KEY: ' . $apiKey,
        ];
        $body = json_encode([
            'image_url' => $publicImageUrl,
            'format'    => 'png',
        ], JSON_UNESCAPED_SLASHES);
    } else {
        $headers = [
            'Accept: application/json',
            'X-API-KEY: ' . $apiKey,
        ];
        $absolute = realpath($uploadPath) ?: $uploadPath;
        $body = [
            'image'  => new CURLFile($absolute, $mimeType, basename($uploadPath)),
            'format' => 'png',
        ];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $errno !== 0) {
        app_log('cURL error while calling Pixelcut. Code: ' . $errno);
        json_error('Unable to connect to Pixelcut.', 502);
    }

    if ($raw === '') {
        app_log('Empty Pixelcut response. HTTP ' . $httpCode);
        json_error('The result could not be generated.', 502);
    }

    $decoded = json_decode($raw, true);

    if (!is_array($decoded)) {
        app_log('Invalid JSON from Pixelcut. HTTP ' . $httpCode);
        json_error('Pixelcut API request failed.', 502);
    }

    if ($httpCode === 401) {
        json_error('Pixelcut API request failed.', 502);
    }

    if ($httpCode === 429) {
        json_error('Pixelcut is busy right now. Please try again in a moment.', 429);
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        app_log('Pixelcut HTTP ' . $httpCode);
        json_error('Background removal failed. Please try again.', 502);
    }

    $resultUrl = $decoded['result_url'] ?? '';

    if (!is_string($resultUrl) || $resultUrl === '') {
        json_error('The result could not be generated.', 502);
    }

    if (!is_safe_pixelcut_result_url($resultUrl)) {
        app_log('Rejected unexpected Pixelcut result URL host.');
        json_error('The result could not be generated.', 502);
    }

    return ['result_url' => $resultUrl];
}

/**
 * Download the generated PNG from Pixelcut and return the binary data.
 */
function download_pixelcut_result(string $resultUrl): string
{
    $ch = curl_init($resultUrl);

    if ($ch === false) {
        json_error('The result could not be generated.', 502);
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
    ]);

    $binary = curl_exec($ch);
    $errno = curl_errno($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($binary === false || $errno !== 0 || $binary === '' || $httpCode < 200 || $httpCode >= 300) {
        app_log('Failed to download Pixelcut result. HTTP ' . $httpCode . ' errno ' . $errno);
        json_error('The result could not be generated.', 502);
    }

    return (string) $binary;
}
