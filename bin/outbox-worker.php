<?php

declare(strict_types=1);

// Proceso que vacía la bandeja de salida de correos (tabla a_outbox): envía por SMTP
// los mensajes pendientes con reintentos y cada hora purga los que agotaron sus
// intentos. PHP atiende cada petición en un proceso aparte, así que el envío en
// segundo plano corre aquí; en Docker es el servicio "mailer".
// En local: php bin/outbox-worker.php

require __DIR__ . '/../vendor/autoload.php';

use Encuestas\Data\Database;
use Encuestas\Data\EmailOutbox;
use Encuestas\Infrastructure\Logger;
use Encuestas\Web\Services\SmtpEmailSender;

const POLL_SECONDS = 2;
const ERROR_DELAY_SECONDS = 30;
const PURGE_SECONDS = 3600;

$logger = new Logger();
$sender = SmtpEmailSender::fromEnvironment();
$outbox = new EmailOutbox(Database::fromEnvironment());
$logger->info('Despachador de correos iniciado');

// Al detener el contenedor se termina el correo en curso antes de salir: cortarlo a medias
// haría que un correo ya enviado volviera a salir. (pcntl no existe en Windows.)
$worker = new class {
    private bool $running = true;

    public function isRunning(): bool
    {
        return $this->running;
    }

    public function stop(): void
    {
        $this->running = false;
    }
};
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    $stop = static function () use ($worker): void {
        $worker->stop();
    };
    pcntl_signal(SIGTERM, $stop);
    pcntl_signal(SIGINT, $stop);
}

$lastPurge = 0;
while ($worker->isRunning()) {
    try {
        while ($worker->isRunning() && $outbox->dispatchNext($sender, $logger)) {
            // Sigue mientras haya mensajes listos para enviar.
        }
        if (time() - $lastPurge >= PURGE_SECONDS) {
            $outbox->purgeFailed();
            $lastPurge = time();
        }
        if ($worker->isRunning()) {
            sleep(POLL_SECONDS);
        }
    } catch (Throwable $exception) {
        // P. ej. la base de datos aún no está lista o se reinició: se reintenta más tarde.
        $logger->error('Error al procesar la bandeja de salida: ' . $exception->getMessage());
        sleep(ERROR_DELAY_SECONDS);
        // Conexión nueva: la anterior pudo quedar inservible.
        $outbox = new EmailOutbox(Database::fromEnvironment());
    }
}

$logger->info('Despachador de correos detenido');
