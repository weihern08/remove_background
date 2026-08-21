<?php
/**
 * process.php
 *
 * Receives an uploaded image from the browser, validates it on the server,
 * sends it to the Pixelcut Background Removal API, saves a transparent PNG,
 * and returns a safe result identifier as JSON.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');

$uploadPath = null;
$outputPath = null;

register_shutdown_function(static function () use (&$uploadPath): void {
    delete_file($uploadPath);
});

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_error('Invalid request method.', 405);
    }

    ensure_directories();
    cleanup_old_files();

    if (PIXELCUT_API_KEY === '' || PIXELCUT_API_KEY === 'YOUR_API_KEY_HERE') {
        json_error('Pixelcut API key is not configured. Add your key in config.php or as PIXELCUT_API_KEY.', 500);
    }

    try {
        db();
    } catch (PDOException $exception) {
        app_log('Database connection failed.');
        json_error('Unable to connect to the database.', 500);
    }

    if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
        json_error('The image upload failed.');
    }

    $file = $_FILES['image'];
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        json_error('File exceeds the 8 MB limit.');
    }

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        json_error('No file is selected.');
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        json_error('The image upload failed.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        json_error('The image upload failed.');
    }

    if ($size <= 0) {
        json_error('The image could not be read.');
    }

    if ($size > MAX_FILE_SIZE) {
        json_error('File exceeds the 8 MB limit.');
    }

    $originalName = (string) ($file['name'] ?? 'image');
    $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($originalExt === '' || !in_array($originalExt, ALLOWED_EXTENSIONS, true)) {
        json_error('Invalid image format.');
    }

    if (!function_exists('finfo_open')) {
        json_error('The image could not be read.', 500);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        json_error('The image could not be read.', 500);
    }

    $mime = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    if (!is_string($mime) || !in_array(strtolower($mime), ALLOWED_MIME_TYPES, true)) {
        json_error('Invalid image format.');
    }

    $safeExt = extension_from_mime(strtolower($mime));
    if ($safeExt === null) {
        json_error('Invalid image format.');
    }

    $imageInfo = @getimagesize($tmpName);
    if ($imageInfo === false) {
        json_error('The image could not be read.');
    }

    $width = (int) ($imageInfo[0] ?? 0);
    $height = (int) ($imageInfo[1] ?? 0);

    if ($width < 64 || $height < 64) {
        json_error('The image is too small. Please use an image of at least 64×64 pixels.');
    }

    if ($width > 6000 || $height > 6000) {
        json_error('The image is too large. Maximum resolution is 6000×6000 pixels.');
    }

    $uploadId = random_id();
    $uploadPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $uploadId . '.' . $safeExt;

    if (!move_uploaded_file($tmpName, $uploadPath)) {
        json_error('The image upload failed.', 500);
    }

    $publicImageUrl = app_base_url() . '/uploads/' . basename($uploadPath);
    $pixelcut = call_pixelcut_api($uploadPath, strtolower($mime), $publicImageUrl);
    $pngBinary = download_pixelcut_result($pixelcut['result_url']);

    $resultId = random_id();
    $outputPath = OUTPUT_DIR . DIRECTORY_SEPARATOR . $resultId . '.png';

    if (file_put_contents($outputPath, $pngBinary) === false) {
        json_error('The result could not be generated.', 500);
    }

    if (!is_png_file($outputPath)) {
        delete_file($outputPath);
        json_error('The result could not be generated.', 502);
    }

    delete_file($uploadPath);
    $uploadPath = null;

    try {
        save_result($resultId, $originalName, strtolower($mime), $size, $width, $height);
    } catch (PDOException $exception) {
        app_log('Unable to save result to the database.');
        delete_file($outputPath);
        json_error('Unable to connect to the database.', 500);
    }

    json_response([
        'success' => true,
        'result'  => $resultId,
    ]);
} catch (Throwable $exception) {
    app_log($exception->getMessage());
    delete_file($uploadPath);
    delete_file($outputPath);
    json_error('Background removal failed. Please try again.', 500);
}
