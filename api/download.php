<?php
/**
 * download.php
 *
 * Sends a generated transparent PNG to the browser.
 *
 * Usage:
 *   api/download.php?id=RESULT_ID           force download as no-bg.png
 *   api/download.php?id=RESULT_ID&view=1    display inline for the result preview
 *
 * The id value is a random hex identifier. Users cannot pass file paths.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

try {
    cleanup_old_files();

    $id = isset($_GET['id']) ? trim((string) $_GET['id']) : '';

    if ($id === '' || !is_safe_id($id)) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'The download file could not be found.';
        exit;
    }

    try {
        if (!result_exists($id)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'The download file could not be found.';
            exit;
        }
    } catch (PDOException $exception) {
        app_log('Database lookup failed during download.');
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'The download file could not be found.';
        exit;
    }

    $path = OUTPUT_DIR . DIRECTORY_SEPARATOR . $id . '.png';
    $realOutput = realpath(OUTPUT_DIR);
    $realFile = realpath($path);

    if (
        $realOutput === false
        || $realFile === false
        || realpath(dirname($realFile)) !== $realOutput
    ) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'The download file could not be found.';
        exit;
    }

    if (!is_file($realFile) || !is_png_file($realFile)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'The download file could not be found.';
        exit;
    }

    $inline = isset($_GET['view']) && (string) $_GET['view'] === '1';
    $disposition = $inline ? 'inline' : 'attachment';

    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . $disposition . '; filename="no-bg.png"');
    header('Content-Length: ' . (string) filesize($realFile));
    header('Cache-Control: private, max-age=300');

    readfile($realFile);
    exit;
} catch (Throwable $exception) {
    app_log($exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'The download file could not be found.';
    exit;
}
