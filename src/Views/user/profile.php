<?php
/**
 * Perfil público.
 * Variables: Encuestas\Data\PagedResult $result, string $profileUserName, string $title, ?string $message.
 */
?>
<div class="mt-3">
    <?php require __DIR__ . '/../shared/message.php'; ?>
    <h1 class="h4 text-center mb-3"><?= e($title) ?></h1>
    <?php if ($result->totalCount === 0): ?>
        <p class="text-center text-secondary">Este usuario aún no tiene encuestas.</p>
    <?php endif; ?>
    <?php foreach ($result->items as $item): ?>
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?= e($item->title) ?></h2>
                <p class="card-text"><?= e($item->description) ?></p>
            </div>
            <div class="card-footer">
                <a class="btn btn-sm btn-outline-primary" href="/Answer/Add/<?= e($item->id) ?>">Responder</a>
            </div>
        </div>
    <?php endforeach; ?>
    <?php $pagerBase = '/User/Index?profile=' . urlencode($profileUserName) . '&'; ?>
    <?php require __DIR__ . '/../shared/pager.php'; ?>
</div>
