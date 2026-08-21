<?php
/**
 * Shared HTML document start and site header.
 *
 * Expected variables:
 * @var string $pageTitle
 * @var string $currentPage  home|manual
 * @var string $pageDescription
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    require_once dirname(__DIR__) . '/config.php';
    require_once __DIR__ . '/helpers.php';
}

$pageTitle = $pageTitle ?? APP_NAME;
$currentPage = $currentPage ?? 'home';
$pageDescription = $pageDescription ?? 'ClearCut removes image backgrounds with the Pixelcut API and lets you download a transparent PNG.';
$homeActive = $currentPage === 'home' ? ' aria-current="page"' : '';
$manualActive = $currentPage === 'manual' ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo e($pageDescription); ?>">
    <title><?php echo e($pageTitle); ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232563eb'/%3E%3Cpath d='M9 21.5L20.5 10M12 10h9v9' fill='none' stroke='white' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if ($currentPage === 'manual'): ?>
        <link rel="stylesheet" href="assets/css/manual.css">
    <?php endif; ?>
</head>
<body>
    <a class="skip-link" href="#main">Skip to main content</a>

    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" width="28" height="28" focusable="false">
                        <rect width="32" height="32" rx="8" fill="currentColor"></rect>
                        <path d="M9 21.5L20.5 10M12 10h9v9" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </span>
                <span class="brand-text"><?php echo e(APP_NAME); ?></span>
            </a>

            <nav class="site-nav" aria-label="Primary">
                <a href="index.php"<?php echo $homeActive; ?>>Home</a>
                <a href="manual.php"<?php echo $manualActive; ?>>User Manual</a>
            </nav>
        </div>
    </header>
