<?php

declare(strict_types=1);

namespace Encuestas\Tests;

use Encuestas\Web\Services\AccountLockout;
use Encuestas\Web\Services\RateLimiter;
use PHPUnit\Framework\TestCase;

final class AccountLockoutTest extends TestCase
{
    public function test_bloquea_tras_el_maximo_de_intentos_fallidos(): void
    {
        $lockout = new AccountLockout(new InMemoryAttemptCounterStore());

        for ($i = 0; $i < AccountLockout::MAX_ATTEMPTS; $i++) {
            $this->assertTrue($lockout->tryRegisterAttempt('demo@encuestas.dev'));
        }

        $this->assertFalse($lockout->tryRegisterAttempt('demo@encuestas.dev'));
    }

    public function test_el_bloqueo_ignora_mayusculas_del_correo(): void
    {
        $lockout = new AccountLockout(new InMemoryAttemptCounterStore());

        for ($i = 0; $i < AccountLockout::MAX_ATTEMPTS; $i++) {
            $lockout->tryRegisterAttempt('Demo@Encuestas.dev');
        }

        $this->assertFalse($lockout->tryRegisterAttempt('demo@encuestas.dev'));
    }

    public function test_reset_limpia_el_contador(): void
    {
        $lockout = new AccountLockout(new InMemoryAttemptCounterStore());

        for ($i = 0; $i < AccountLockout::MAX_ATTEMPTS; $i++) {
            $lockout->tryRegisterAttempt('demo@encuestas.dev');
        }
        $lockout->reset('demo@encuestas.dev');

        $this->assertTrue($lockout->tryRegisterAttempt('demo@encuestas.dev'));
    }

    public function test_las_cuentas_no_comparten_contador(): void
    {
        $lockout = new AccountLockout(new InMemoryAttemptCounterStore());

        for ($i = 0; $i < AccountLockout::MAX_ATTEMPTS; $i++) {
            $lockout->tryRegisterAttempt('demo@encuestas.dev');
        }

        $this->assertTrue($lockout->tryRegisterAttempt('ana@encuestas.dev'));
    }

    public function test_la_clave_cabe_en_la_columna_y_no_contiene_el_correo(): void
    {
        $store = new InMemoryAttemptCounterStore();
        (new AccountLockout($store))->tryRegisterAttempt(str_repeat('a', 64) . '@' . str_repeat('b', 189));

        $key = $store->keys()[0];
        $this->assertLessThanOrEqual(191, strlen($key));
        $this->assertStringNotContainsString('aaaa', $key);
    }

    public function test_el_rate_limiter_rechaza_al_superar_el_limite(): void
    {
        $limiter = new RateLimiter(new InMemoryAttemptCounterStore(), 'auth', 10, 60);

        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse($limiter->isRejected('10.0.0.1'));
        }

        $this->assertTrue($limiter->isRejected('10.0.0.1'));
        $this->assertFalse($limiter->isRejected('10.0.0.2'));
    }
}
