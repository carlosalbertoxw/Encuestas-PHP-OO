<?php

declare(strict_types=1);

namespace Encuestas\Tests;

use Encuestas\Web\Services\AttemptCounterStore;

/** Almacén en memoria para pruebas unitarias. */
final class InMemoryAttemptCounterStore implements AttemptCounterStore
{
    /** @var array<string, array{count: int, windowStart: int}> */
    private array $counters = [];

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->counters);
    }

    public function increment(string $key, int $windowSeconds): int
    {
        $entry = $this->counters[$key] ?? null;
        if ($entry === null || $entry['windowStart'] <= time() - $windowSeconds) {
            $this->counters[$key] = ['count' => 1, 'windowStart' => time()];
            return 1;
        }
        return ++$this->counters[$key]['count'];
    }

    public function reset(string $key): void
    {
        unset($this->counters[$key]);
    }
}
