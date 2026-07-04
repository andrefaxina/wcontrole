<?php

declare(strict_types=1);

namespace App\Service\Classes;

use Throwable;

/**
 * Grava exceptions num arquivo de texto diário (um por dia), FORA do webroot
 * (/var/www/logs no container, api/logs em dev local) — assim o Apache nunca
 * serve esses arquivos. Usado pelo Basico::formatarResposta().
 *
 * Logging é não-fatal: qualquer falha de escrita cai no error_log() do servidor
 * e a request segue normalmente.
 */
class FileLogger
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        // Pasta-irmã do webroot. __DIR__ = .../src/service/classes; subir 3
        // níveis chega em .../src (webroot); o pai dele + /logs fica fora dele:
        //   container: /var/www/html/service/classes -> /var/www/logs
        //   dev local: api/src/service/classes        -> api/logs
        $this->dir = $dir ?? dirname(__DIR__, 3) . '/logs';
    }

    public function gravar(string $mensagem): void
    {
        try {
            if (!is_dir($this->dir)) {
                @mkdir($this->dir, 0775, true);
            }

            $arquivo = $this->dir . '/' . date('Y-m-d') . '.log';
            $linha   = '[' . date('Y-m-d H:i:s') . '] ' . $mensagem . PHP_EOL;

            if (@file_put_contents($arquivo, $linha, FILE_APPEND | LOCK_EX) === false) {
                error_log('[API] ' . $mensagem); // fallback: log do servidor
            }
        } catch (Throwable) {
            error_log('[API] ' . $mensagem); // logging nunca derruba a request
        }
    }
}
