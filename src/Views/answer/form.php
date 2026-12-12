<?php
/**
 * Responder encuesta.
 * Variables: Encuestas\Model\Poll $poll, string $title, ?string $message; opcionales,
 * int $stars, string $comment y array $errors (lo enviado cuando no es válido).
 */
use Encuestas\Web\Csrf;

$stars = $stars ?? 0;
$comment = $comment ?? '';
$errors = $errors ?? [];
?>
<div class="row justify-content-center mt-3">
    <div class="col-md-8 col-lg-6">
        <?php require __DIR__ . '/../shared/message.php'; ?>
        <h1 class="h4 text-center mb-3"><?= e($title) ?></h1>
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5"><?= e($poll->title) ?></h2>
                <p class="card-text"><?= e($poll->description) ?></p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <form action="/Answer/Add/<?= e($poll->id) ?>" method="post">
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <span class="form-label d-block">Estrellas</span>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="Stars" id="stars<?= $i ?>" value="<?= $i ?>"<?= $stars === $i ? ' checked' : '' ?> required>
                                <label class="form-check-label" for="stars<?= $i ?>"><?= $i ?></label>
                            </div>
                        <?php endfor; ?>
                        <span class="text-danger small d-block"><?= e($errors['Stars'] ?? '') ?></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="Comment">Comentario</label>
                        <textarea class="form-control" rows="3" name="Comment" id="Comment" maxlength="1000"><?= e($comment) ?></textarea>
                        <span class="text-danger small"><?= e($errors['Comment'] ?? '') ?></span>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Enviar respuesta</button>
                </form>
            </div>
        </div>
    </div>
</div>
