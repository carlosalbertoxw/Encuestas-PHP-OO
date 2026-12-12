<?php

declare(strict_types=1);

namespace Encuestas\Data;

/** Resultados de una encuesta: número de respuestas por calificación (1 a 5 estrellas) y su media. */
final class AnswerSummary
{
    /** @param array<int, int> $countByStars */
    public function __construct(private readonly array $countByStars)
    {
    }

    public function totalCount(): int
    {
        return array_sum($this->countByStars);
    }

    public function countFor(int $stars): int
    {
        return $this->countByStars[$stars] ?? 0;
    }

    /** Media de estrellas; 0 si aún no hay respuestas. */
    public function average(): float
    {
        $sum = 0;
        foreach ($this->countByStars as $stars => $count) {
            $sum += $stars * $count;
        }
        return $sum === 0 ? 0.0 : $sum / $this->totalCount();
    }
}
