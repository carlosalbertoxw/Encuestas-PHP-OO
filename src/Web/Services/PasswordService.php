<?php

declare(strict_types=1);

namespace Encuestas\Web\Services;

/**
 * Hashing y verificación de contraseñas con password_hash (PASSWORD_DEFAULT:
 * bcrypt o argon2 según la versión de PHP). Cuando PHP endurece sus parámetros
 * por defecto, verify() señala con SuccessRehashNeeded que el hash almacenado
 * debe regenerarse; el flujo de inicio de sesión lo actualiza de forma
 * transparente.
 */
class PasswordService
{
    /**
     * Hash de una contraseña aleatoria que nadie conoce: verificarlo cuesta lo mismo que una
     * cuenta real. Es fijo porque cada petición crea este servicio de nuevo, y calcularlo ahí
     * duplicaría el tiempo de respuesta. Debe usar los parámetros de PASSWORD_DEFAULT: si
     * PHP los endurece, una prueba avisa de que hay que regenerarlo.
     */
    public const DUMMY_HASH = '$2y$12$ydIbEpqmdQ96j1n1T8dQMOAVLlB6GoKxUmTrYYKePfiX8EEm0B.O2';

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function verify(string $storedHash, string $password): PasswordVerificationOutcome
    {
        // Un hash corrupto o en formato desconocido se trata como credencial
        // inválida (password_verify devuelve false sin lanzar excepción).
        if (!password_verify($password, $storedHash)) {
            return PasswordVerificationOutcome::Failed;
        }

        return password_needs_rehash($storedHash, PASSWORD_DEFAULT)
            ? PasswordVerificationOutcome::SuccessRehashNeeded
            : PasswordVerificationOutcome::Success;
    }

    /**
     * Hace el mismo trabajo que verify() cuando la cuenta no existe, para que el
     * tiempo de respuesta no revele qué correos están registrados.
     */
    public function verifyAgainstDummy(string $password): void
    {
        // Se descarta el resultado a propósito: la llamada solo existe por el tiempo que tarda.
        // @phpstan-ignore function.resultUnused (igualar el tiempo de respuesta es el efecto buscado)
        password_verify($password, self::DUMMY_HASH);
    }
}
