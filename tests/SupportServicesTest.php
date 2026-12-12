<?php

declare(strict_types=1);

namespace Encuestas\Tests;

use Encuestas\Config;
use Encuestas\Infrastructure\Logger;
use Encuestas\Web\Services\LogRedaction;
use Encuestas\Web\Services\SmtpEmailSender;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SupportServicesTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('APP_BASE_URL');
        putenv('APP_ENV');
    }

    public function test_el_cifrado_smtp_debe_ser_un_modo_conocido(): void
    {
        $this->expectException(RuntimeException::class);
        new SmtpEmailSender('smtp.example.com', 587, 'ssl3', '', '', 'Encuestas <no-reply@example.com>');
    }

    public function test_un_servidor_que_corta_tras_aceptar_el_correo_no_cuenta_como_fallo(): void
    {
        // Servidor SMTP mínimo: acepta el mensaje y cierra sin esperar al QUIT.
        $script = <<<'PHP'
            $server = stream_socket_server('tcp://127.0.0.1:0');
            echo stream_socket_get_name($server, false), "\n";
            $client = stream_socket_accept($server, 10);
            fwrite($client, "220 listo\r\n");
            $replies = ['EHLO' => '250 ok', 'MAIL' => '250 ok', 'RCPT' => '250 ok', 'DATA' => '354 adelante'];
            while (($line = fgets($client)) !== false) {
                if (rtrim($line) === '.') {
                    fwrite($client, "250 aceptado\r\n");
                    break;
                }
                $reply = $replies[substr($line, 0, 4)] ?? null;
                if ($reply !== null) {
                    fwrite($client, $reply . "\r\n");
                }
            }
            fclose($client);
            PHP;
        $process = proc_open([PHP_BINARY, '-r', $script], [1 => ['pipe', 'w']], $pipes);
        if ($process === false) {
            $this->fail('No se pudo arrancar el servidor SMTP de prueba.');
        }
        $port = (int) substr((string) strrchr(trim((string) fgets($pipes[1])), ':'), 1);

        try {
            $sender = new SmtpEmailSender('127.0.0.1', $port, 'none', '', '', 'Encuestas <no-reply@example.com>');
            $sender->send('demo@encuestas.dev', 'Asunto', '<p>Hola</p>');
            $this->addToAssertionCount(1);
        } finally {
            fclose($pipes[1]);
            proc_terminate($process);
            proc_close($process);
        }
    }

    public function test_sin_smtp_host_el_emisor_no_se_construye(): void
    {
        putenv('SMTP_HOST');
        $this->expectException(RuntimeException::class);
        SmtpEmailSender::fromEnvironment();
    }

    public function test_enmascara_el_correo_en_los_logs(): void
    {
        $this->assertSame('d***@encuestas.dev', LogRedaction::email('demo@encuestas.dev'));
        $this->assertSame('***', LogRedaction::email('sin-arroba'));
        $this->assertSame('', LogRedaction::email(''));
    }

    public function test_los_enlaces_usan_la_url_configurada(): void
    {
        putenv('APP_BASE_URL=https://encuestas.example.com/');

        $this->assertSame(
            'https://encuestas.example.com/User/ResetPassword?token=abc',
            Config::absoluteUrl('/User/ResetPassword?token=abc')
        );
    }

    public function test_sin_url_valida_en_produccion_falla(): void
    {
        putenv('APP_ENV=production');
        putenv('APP_BASE_URL=ftp://encuestas.example.com');

        $this->expectException(RuntimeException::class);
        Config::baseUrl();
    }

    public function test_el_logger_escribe_json_con_el_id_de_peticion(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'log');
        try {
            $logger = new Logger('abc123', $file);
            $logger->warning("Hola \"mundo\"\nadiós", ['userId' => 7]);

            $entry = json_decode(trim((string) file_get_contents($file)), true);
            $this->assertIsArray($entry);
            $this->assertSame('WARNING', $entry['level']);
            $this->assertSame("Hola \"mundo\"\nadiós", $entry['message']);
            $this->assertSame('abc123', $entry['requestId']);
            $this->assertSame(['userId' => 7], $entry['context']);
        } finally {
            @unlink($file);
        }
    }
}
