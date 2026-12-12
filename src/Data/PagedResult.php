<?php

declare(strict_types=1);

namespace Encuestas\Data;

/**
 * Una página de resultados junto con la información necesaria para paginar en la vista.
 *
 * @template T
 */
final class PagedResult
{
    public const DEFAULT_PAGE_SIZE = 10;

    /** @param list<T> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $page,
        public readonly int $pageSize,
        public readonly int $totalCount,
    ) {
    }

    public function totalPages(): int
    {
        return $this->pageSize <= 0 ? 0 : (int) ceil($this->totalCount / $this->pageSize);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages();
    }

    /**
     * Corrige valores fuera de rango que lleguen desde la URL: antes de la primera
     * página se muestra la primera y después de la última, la última.
     *
     * @return array{int, int}
     */
    public static function normalize(int $page, int $pageSize, int $totalCount): array
    {
        $size = $pageSize < 1 ? self::DEFAULT_PAGE_SIZE : $pageSize;
        $lastPage = max(1, (int) ceil($totalCount / $size));
        return [min(max(1, $page), $lastPage), $size];
    }
}
