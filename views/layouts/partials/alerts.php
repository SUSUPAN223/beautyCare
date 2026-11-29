<?php foreach (['success', 'error'] as $alertType): ?>
    <?php if ($alertMessage = flash($alertType)): ?>
        <p class="alert <?= e($alertType) ?>" role="alert"><?= e($alertMessage) ?></p>
    <?php endif; ?>
<?php endforeach; ?>