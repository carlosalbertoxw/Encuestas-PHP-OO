<?php
/**
 * Respuestas recibidas, paginadas.
 * Variables: Encuestas\Data\PagedResult $result, Encuestas\Data\AnswerSummary $summary,
 * int $pollId, string $title, ?string $message.
 */
?>
<div class="mt-3">
    <?php require __DIR__ . '/../shared/message.php'; ?>
    <h1 class="h4 text-center mb-1"><?= e($title) ?></h1>
    <p class="text-center text-secondary"><?= e($result->totalCount) ?> respuesta(s)</p>

    <?php if ($result->totalCount === 0): ?>
        <p class="text-center text-secondary">Esta encuesta aún no tiene respuestas.</p>
    <?php else: ?>
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title h5 text-center">Media: <?= e(number_format($summary->average(), 1)) ?> de 5</h2>
                <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-nowrap"><?= $stars ?> <span class="stars" aria-hidden="true">★</span></span>
                        <progress class="flex-grow-1" max="<?= e($summary->totalCount()) ?>" value="<?= e($summary->countFor($stars)) ?>"
                                  aria-label="Respuestas con <?= $stars ?> estrellas"></progress>
                        <span><?= e($summary->countFor($stars)) ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
    <?php foreach ($result->items as $item): ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <strong><?= e($item->userName) ?></strong>
                    <span class="stars" title="<?= e($item->stars) ?> de 5 estrellas">
                        <?php for ($i = 1; $i <= 5; $i++): ?><?= $i <= $item->stars ? '★' : '☆' ?><?php endfor; ?>
                    </span>
                </div>
                <?php if ($item->comment !== ''): ?>
                    <p class="card-text mt-2 mb-0"><?= e($item->comment) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php $pagerBase = '/Answer/Answers/' . $pollId . '?'; require __DIR__ . '/../shared/pager.php'; ?>
</div>
