<?php

declare(strict_types=1);

namespace Encuestas\Web\Services;

/** Contadores de ventana fija para el límite de peticiones y el bloqueo por cuenta. */
interface AttemptCounterStore
{
    /**
     * Registra un intento (si la ventana anterior caducó, empieza una nueva) y
     * devuelve cuántos van en la ventana vigente. Contar después de registrar evita
     * que varias peticiones simultáneas lean el mismo valor y superen juntas el límite.
     */
    public function increment(string $key, int $windowSeconds): int;

    public function reset(string $key): void;
}
