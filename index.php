<?php
/**
 * ClearCut home page — upload an image and remove its background.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = APP_NAME . ' — AI Background Removal';
$currentPage = 'home';
$pageDescription = 'Upload an image and remove its background with ClearCut. Download a transparent PNG powered by the Pixelcut API.';
$pageScript = 'assets/js/app.js';

require __DIR__ . '/includes/header.php';
?>

<main id="main" class="page-main">
    <section class="hero">
        <p class="eyebrow">AI background removal</p>
        <h1>Remove image backgrounds in seconds</h1>
        <p class="hero-lead">
            Upload a photo, preview it, and let the Pixelcut API cut out the subject.
            Download a clean transparent PNG — no account required in this app.
        </p>
    </section>

    <section class="intro-gallery" aria-labelledby="intro-heading">
        <h2 id="intro-heading">What you can edit</h2>
        <p class="card-intro">ClearCut works well with product photos, portraits, pets, and fashion shots.</p>
        <div class="intro-grid">
            <figure class="intro-card">
                <img src="assets/img/intro-1-product.png" alt="Wireless headphones on a desk, an example product photo">
                <figcaption>Product photos</figcaption>
            </figure>
            <figure class="intro-card">
                <img src="assets/img/intro-2-portrait.png" alt="Portrait of a person standing outdoors">
                <figcaption>Portraits</figcaption>
            </figure>
            <figure class="intro-card">
                <img src="assets/img/intro-3-pet.png" alt="Golden retriever sitting on grass">
                <figcaption>Pets</figcaption>
            </figure>
            <figure class="intro-card">
                <img src="assets/img/intro-4-fashion.png" alt="White sneakers on a tiled floor">
                <figcaption>Fashion</figcaption>
            </figure>
        </div>
    </section>

    <div id="error-banner" class="error-banner hidden" role="alert" aria-live="assertive">
        <p id="error-message"></p>
        <button type="button" id="error-close" class="icon-button" aria-label="Dismiss error">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <section id="upload-section" class="card" aria-labelledby="upload-heading">
        <h2 id="upload-heading">Upload image</h2>
        <p class="card-intro">Drag a file here or choose an image from your device. JPG, PNG, WEBP, and GIF up to 8 MB are supported.</p>

        <div id="dropzone" class="dropzone">
            <input
                id="file-input"
                class="file-input"
                type="file"
                name="image"
                accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif"
                aria-label="Choose an image file to upload"
                aria-describedby="upload-hint"
            >
            <div class="dropzone-visual" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="48" height="48" focusable="false">
                    <rect x="8" y="12" width="32" height="24" rx="4" fill="none" stroke="currentColor" stroke-width="2"></rect>
                    <path d="M16 28l6-7 5 6 3-3 6 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <circle cx="18" cy="19" r="2.2" fill="currentColor"></circle>
                </svg>
            </div>
            <p class="dropzone-title">Drop an image here</p>
            <p class="dropzone-copy">or click this area to browse</p>
            <button type="button" id="choose-btn" class="button button-secondary">Choose Image</button>
            <p id="upload-hint" class="hint">JPG, JPEG, PNG, WEBP, GIF · Maximum 8 MB</p>
        </div>
    </section>

    <section id="preview-section" class="card hidden" aria-labelledby="preview-heading">
        <h2 id="preview-heading">Image preview</h2>
        <div class="preview-layout">
            <div class="preview-frame">
                <img id="preview-image" alt="Selected image preview">
            </div>
            <div class="preview-meta">
                <p><span class="meta-label">File name</span> <span id="file-name"></span></p>
                <p><span class="meta-label">File size</span> <span id="file-size"></span></p>
                <div class="preview-actions">
                    <button type="button" id="clear-btn" class="button button-ghost">Clear</button>
                    <button type="button" id="process-btn" class="button button-primary" disabled>
                        Remove Background
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section id="processing-section" class="card hidden" aria-labelledby="processing-heading" aria-busy="true">
        <h2 id="processing-heading">Processing</h2>
        <div class="processing-panel">
            <div class="spinner" aria-hidden="true"></div>
            <p id="processing-status" class="processing-status" role="status" aria-live="polite">Uploading image...</p>
            <p class="hint">This can take a few seconds while Pixelcut removes the background.</p>
        </div>
    </section>

    <section id="result-section" class="card hidden" aria-labelledby="result-heading">
        <h2 id="result-heading">Result</h2>
        <div class="result-grid">
            <figure class="result-panel">
                <figcaption>Original Image</figcaption>
                <div class="result-frame">
                    <img id="original-image" alt="Original uploaded image">
                </div>
            </figure>
            <figure class="result-panel">
                <figcaption>Background Removed</figcaption>
                <div class="result-frame checkerboard">
                    <img id="result-image" alt="Image with background removed">
                </div>
            </figure>
        </div>
        <div class="result-actions">
            <button type="button" id="upload-another-btn" class="button button-secondary">Upload Another</button>
            <a id="download-link" class="button button-primary" href="#" download="no-bg.png">Download PNG</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
