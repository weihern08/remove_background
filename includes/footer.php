<?php
/**
 * Shared footer and page scripts.
 *
 * @var string|null $pageScript
 */

declare(strict_types=1);

$pageScript = $pageScript ?? null;
?>
    <footer class="site-footer">
        <div class="footer-inner">
            <p><strong><?php echo e(APP_NAME); ?></strong> uses the Pixelcut Background Removal API to create transparent PNG images.</p>
            <p class="footer-meta">Student project · PHP + Pixelcut API · No image database</p>
        </div>
    </footer>

    <?php if (is_string($pageScript) && $pageScript !== ''): ?>
        <script src="<?php echo e($pageScript); ?>"></script>
    <?php endif; ?>
</body>
</html>
