<?php
/**
 * ClearCut user manual — English only.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'User Manual — ' . APP_NAME;
$currentPage = 'manual';
$pageDescription = 'Learn how to use ClearCut to upload an image, remove the background with Pixelcut, and download a transparent PNG.';
$pageScript = 'assets/js/manual.js';

require __DIR__ . '/includes/header.php';
?>

<main id="main" class="page-main manual-page">
    <header class="manual-hero">
        <p class="eyebrow">Documentation</p>
        <h1>User Manual</h1>
        <p class="hero-lead">Everything you need to use ClearCut, from selecting an image to downloading a transparent PNG.</p>
    </header>

    <nav class="toc card" aria-label="Manual contents">
        <h2>On this page</h2>
        <ol>
            <li><a href="#overview">Overview</a></li>
            <li><a href="#how-to-use">How to Use</a></li>
            <li><a href="#interface">Interface Explanation</a></li>
            <li><a href="#formats">Supported Formats</a></li>
            <li><a href="#tips">Tips</a></li>
            <li><a href="#faq">FAQ</a></li>
        </ol>
    </nav>

    <article class="manual-body">
        <section id="overview" class="card">
            <h2>Overview</h2>
            <p>
                ClearCut is an AI-powered image background removal web application.
                You upload a photo, the PHP backend sends it to the
                <a href="https://www.pixelcut.ai/docs/api-reference/remove-background" rel="noopener noreferrer" target="_blank">Pixelcut Background Removal API</a>,
                and the app returns a transparent PNG that you can preview and download.
            </p>
            <p>
                The Pixelcut API key stays on the server. It is never placed in HTML, CSS, or JavaScript,
                and visitors of the website cannot see it.
            </p>
        </section>

        <section id="how-to-use" class="card">
            <h2>How to Use</h2>
            <ol class="steps">
                <li>Open ClearCut in your browser.</li>
                <li>Select an image by dragging it into the upload area or clicking <strong>Choose Image</strong>.</li>
                <li>Preview the image, file name, and file size.</li>
                <li>Click <strong>Remove Background</strong>.</li>
                <li>Wait while the image is uploaded to the PHP backend and sent to Pixelcut.</li>
                <li>Wait for AI background removal to finish.</li>
                <li>Preview the original image next to the transparent result.</li>
                <li>Click <strong>Download PNG</strong> to save the file as <code>no-bg.png</code>.</li>
            </ol>
        </section>

        <section id="interface" class="card">
            <h2>Interface Explanation</h2>
            <dl class="interface-list">
                <dt>Upload area</dt>
                <dd>The large dashed box on the home page. Drop a file here or click it to open the file picker.</dd>

                <dt>Image preview</dt>
                <dd>Appears after you select a valid image. It shows the picture, file name, and file size.</dd>

                <dt>Remove Background button</dt>
                <dd>Sends the selected image to the server. It stays disabled until a valid image is chosen, and it stays disabled while a request is running.</dd>

                <dt>Processing status</dt>
                <dd>Shows honest status messages such as “Uploading image...” and “Removing background...”. It does not display a fake percentage.</dd>

                <dt>Original image</dt>
                <dd>The picture you uploaded, shown on the left on desktop and above the result on mobile.</dd>

                <dt>Result image</dt>
                <dd>The Pixelcut output on a checkerboard background so transparency is easy to see.</dd>

                <dt>Download button</dt>
                <dd>Downloads the processed image as <code>no-bg.png</code> without losing transparency.</dd>

                <dt>Upload Another button</dt>
                <dd>Returns you to the upload section so you can process a different image.</dd>
            </dl>
        </section>

        <section id="formats" class="card">
            <h2>Supported Formats</h2>
            <p>ClearCut accepts these image types:</p>
            <ul>
                <li>JPG / JPEG</li>
                <li>PNG</li>
                <li>WEBP</li>
                <li>GIF</li>
            </ul>
            <p>The maximum file size is <strong>8 MB</strong>. The image should be at least 64×64 pixels and no larger than 6000×6000 pixels.</p>
        </section>

        <section id="tips" class="card">
            <h2>Tips</h2>
            <ul>
                <li>Use a clear image so the subject is easy to see.</li>
                <li>Keep the main subject visible and not cropped too tightly unless you want that framing.</li>
                <li>Avoid extremely blurry images.</li>
                <li>Images with a clear subject and background generally produce better results.</li>
                <li>Product photos, portraits, and objects on simple backgrounds usually work very well.</li>
            </ul>
        </section>

        <section id="faq" class="card">
            <h2>FAQ</h2>
            <div class="faq-list">
                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-1" id="faq-q1">
                            Which image formats are supported?
                        </button>
                    </h3>
                    <div id="faq-1" class="faq-answer" role="region" aria-labelledby="faq-q1" hidden>
                        <p>JPG, JPEG, PNG, WEBP, and GIF are supported. Other file types are rejected before processing.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-2" id="faq-q2">
                            What is the maximum file size?
                        </button>
                    </h3>
                    <div id="faq-2" class="faq-answer" role="region" aria-labelledby="faq-q2" hidden>
                        <p>8 MB. Larger files are rejected in the browser and again on the server.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-3" id="faq-q3">
                            Why does processing take time?
                        </button>
                    </h3>
                    <div id="faq-3" class="faq-answer" role="region" aria-labelledby="faq-q3" hidden>
                        <p>The image is uploaded to your PHP server, then sent to Pixelcut. The API needs a few seconds to detect the subject and return a transparent PNG.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-4" id="faq-q4">
                            Why does the first request take longer?
                        </button>
                    </h3>
                    <div id="faq-4" class="faq-answer" role="region" aria-labelledby="faq-q4" hidden>
                        <p>The first request may be slower while PHP, cURL, and the Pixelcut connection warm up. Later requests on the same server are often a little faster.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-5" id="faq-q5">
                            What happens if the Pixelcut API fails?
                        </button>
                    </h3>
                    <div id="faq-5" class="faq-answer" role="region" aria-labelledby="faq-q5" hidden>
                        <p>ClearCut shows a friendly error such as “Background removal failed. Please try again.” Temporary files are cleaned up. Raw API responses are not shown to visitors.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-6" id="faq-q6">
                            Why is the result transparent?
                        </button>
                    </h3>
                    <div id="faq-6" class="faq-answer" role="region" aria-labelledby="faq-q6" hidden>
                        <p>Pixelcut returns a PNG with an alpha channel. The checkerboard preview is only for display. The downloaded file keeps that transparency.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-7" id="faq-q7">
                            How do I download the result?
                        </button>
                    </h3>
                    <div id="faq-7" class="faq-answer" role="region" aria-labelledby="faq-q7" hidden>
                        <p>Click <strong>Download PNG</strong>. The file is saved as <code>no-bg.png</code> through a secure download endpoint.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <h3>
                        <button type="button" class="faq-question" aria-expanded="false" aria-controls="faq-8" id="faq-q8">
                            Is my Pixelcut API key visible to users?
                        </button>
                    </h3>
                    <div id="faq-8" class="faq-answer" role="region" aria-labelledby="faq-q8" hidden>
                        <p>No. The key is stored on the server in <code>config.php</code> or in the <code>PIXELCUT_API_KEY</code> environment variable. It is never sent to the browser.</p>
                    </div>
                </div>
            </div>
        </section>
    </article>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
