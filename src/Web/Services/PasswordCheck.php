<?php

declare(strict_types=1);

namespace Encuestas\Web\Services;

/** Resultado de comprobar la contraseña actual antes de un cambio sensible. */
enum PasswordCheck
{
    case Correct;
    case Incorrect;

    /** Demasiadas contraseñas incorrectas seguidas (ver AccountLockout). */
    case LockedOut;
}
