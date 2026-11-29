</main>

<?php require BASE_PATH . '/views/layouts/partials/footer_content.php'; ?>

<?php if (($_GET['url'] ?? '') === '/blog'): ?><script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script><?php endif; ?>
</body>
</html>