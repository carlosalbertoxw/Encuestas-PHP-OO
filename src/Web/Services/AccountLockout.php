<?php

declare(strict_types=1);

namespace Encuestas\Web\Services;

/**
 * Bloqueo por cuenta: tras varias contraseñas incorrectas para el mismo correo (al
 * entrar o al confirmar un cambio en la cuenta) se rechazan nuevos intentos durante
 * una ventana, incluso con la contraseña correcta. Complementa al rate limiting por IP.
 */
class AccountLockout
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_SECONDS = 15 * 60;

    public function __construct(private readonly AttemptCounterStore $store)
    {
    }

    /**
     * Registra un intento antes de comprobar la contraseña; devuelve false si la cuenta
     * está bloqueada. Si la contraseña resulta correcta, reset() limpia el contador.
     */
    public function tryRegisterAttempt(string $email): bool
    {
        return $this->store->increment(self::key($email), self::WINDOW_SECONDS) <= self::MAX_ATTEMPTS;
    }

    public function reset(string $email): void
    {
        $this->store->reset(self::key($email));
    }

    /**
     * El hash da una clave de longitud fija (un correo puede ocupar más que la columna)
     * y evita guardar correos en claro en la tabla de contadores.
     */
    private static function key(string $email): string
    {
        return 'lockout:' . hash('sha256', mb_strtolower($email));
    }
}
