<?php
/**
 * MySQL helpers for ClearCut.
 *
 * The database stores each successful background-removal result so downloads
 * can be checked against a known id instead of guessing filenames.
 */

declare(strict_types=1);

/**
 * Return a shared PDO connection and create the results table if needed.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    ensure_results_table($pdo);

    return $pdo;
}

/**
 * Create the results table the first time the app connects.
 */
function ensure_results_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS results (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            result_id VARCHAR(64) NOT NULL,
            original_name VARCHAR(255) NOT NULL DEFAULT \'\',
            mime_type VARCHAR(64) NOT NULL DEFAULT \'\',
            file_size INT UNSIGNED NOT NULL DEFAULT 0,
            width INT UNSIGNED NOT NULL DEFAULT 0,
            height INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uniq_result_id (result_id),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

/**
 * Save a successful processing job.
 */
function save_result(
    string $resultId,
    string $originalName,
    string $mimeType,
    int $fileSize,
    int $width,
    int $height
): void {
    $safeName = basename($originalName);
    $safeName = substr($safeName, 0, 255);

    $sql = 'INSERT INTO results (result_id, original_name, mime_type, file_size, width, height, created_at)
            VALUES (:result_id, :original_name, :mime_type, :file_size, :width, :height, :created_at)';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':result_id'     => $resultId,
        ':original_name' => $safeName,
        ':mime_type'     => substr($mimeType, 0, 64),
        ':file_size'     => max(0, $fileSize),
        ':width'         => max(0, $width),
        ':height'        => max(0, $height),
        ':created_at'    => date('Y-m-d H:i:s'),
    ]);
}

/**
 * Return true when this result id exists in the database.
 */
function result_exists(string $resultId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM results WHERE result_id = :result_id LIMIT 1');
    $stmt->execute([':result_id' => $resultId]);

    return (bool) $stmt->fetchColumn();
}

/**
 * Delete expired result rows after their PNG files have been removed.
 */
function cleanup_old_results(int $maxAge = CLEANUP_MAX_AGE): void
{
    try {
        $cutoff = date('Y-m-d H:i:s', time() - $maxAge);
        $pdo = db();

        $select = $pdo->prepare('SELECT result_id FROM results WHERE created_at < :cutoff');
        $select->execute([':cutoff' => $cutoff]);
        $rows = $select->fetchAll();

        foreach ($rows as $row) {
            $id = (string) ($row['result_id'] ?? '');
            if ($id !== '' && is_safe_id($id)) {
                delete_file(OUTPUT_DIR . DIRECTORY_SEPARATOR . $id . '.png');
            }
        }

        $delete = $pdo->prepare('DELETE FROM results WHERE created_at < :cutoff');
        $delete->execute([':cutoff' => $cutoff]);
    } catch (PDOException $exception) {
        app_log('Database cleanup failed.');
    }
}
