<?php
declare(strict_types=1);

namespace App\Services\Pdf;

final class PdfTextExtractor
{
    private const MAX_FILE_BYTES = 10485760;
    private const MAX_TEXT_BYTES = 2097152;
    private const TIMEOUT_SECONDS = 15;

    /** Recebe apenas caminho local de arquivo temporário controlado pelo servidor. */
    public function extract(string $path): string
    {
        $file = realpath($path);
        if ($file === false || !is_file($file) || !is_readable($file)) {
            throw new \InvalidArgumentException('Arquivo PDF indisponível.');
        }
        $size = filesize($file);
        if ($size === false || $size < 5 || $size > self::MAX_FILE_BYTES
            || file_get_contents($file, false, null, 0, 5) !== '%PDF-') {
            throw new \InvalidArgumentException('Arquivo PDF inválido ou acima de 10 MiB.');
        }
        if (!function_exists('proc_open')) {
            throw new \RuntimeException('Extração PDF indisponível no servidor.');
        }

        // Argumentos separados: nenhum shell interpreta o caminho do arquivo.
        $process = @proc_open(
            ['/usr/bin/pdftotext', '-layout', '-enc', 'UTF-8', $file, '-'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($process)) {
            throw new \RuntimeException('Não foi possível iniciar a extração PDF.');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $text = '';
        $deadline = hrtime(true) + self::TIMEOUT_SECONDS * 1000000000;
        $exit = -1;
        try {
            while (true) {
                if (hrtime(true) >= $deadline) {
                    throw new \RuntimeException('Tempo limite de extração PDF excedido.');
                }
                $chunk = fread($pipes[1], 8192);
                if ($chunk === false) {
                    throw new \RuntimeException('Falha na leitura do texto PDF.');
                }
                $text .= $chunk;
                if (strlen($text) > self::MAX_TEXT_BYTES) {
                    throw new \RuntimeException('Texto PDF excede o limite permitido.');
                }
                // Drenar stderr sem guardar informações potencialmente sensíveis.
                fread($pipes[2], 8192);
                $status = proc_get_status($process);
                if (!$status['running'] && $exit === -1 && $status['exitcode'] >= 0) {
                    $exit = $status['exitcode'];
                }
                if (!$status['running'] && feof($pipes[1]) && feof($pipes[2])) {
                    break;
                }
                if ($chunk === '') {
                    usleep(10000);
                }
            }
        } finally {
            if (proc_get_status($process)['running']) {
                proc_terminate($process, 9);
            }
            fclose($pipes[1]);
            fclose($pipes[2]);
            $closed = proc_close($process);
            if ($exit === -1) {
                $exit = $closed;
            }
        }

        if ($exit !== 0) {
            throw new \RuntimeException('Não foi possível extrair o PDF. Verifique se está protegido, corrompido ou se o Poppler está instalado.');
        }
        if (trim($text) === '') {
            throw new \RuntimeException('PDF sem texto extraível. OCR ainda não disponível.');
        }
        return $text;
    }
}
