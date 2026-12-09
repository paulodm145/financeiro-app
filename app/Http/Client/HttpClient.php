<?php
declare(strict_types=1);
namespace App\Http\Client;

final class HttpClient implements Transport
{
    public function __construct(private int $connectTimeout = 10, private int $timeout = 35, private int $maxBytes = 4194304)
    {
        if (min($connectTimeout, $timeout, $maxBytes) < 1) {
            throw new \InvalidArgumentException('Limites HTTP inválidos.');
        }
    }

    public function request(string $method, string $url, array $headers = [], ?array $json = null): Response
    {
        $method = strtoupper($method);
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\x00-\x20\x7f]/', $url)) {
            throw new \InvalidArgumentException('URL HTTPS inválida.');
        }
        if (!in_array($method, ['GET','POST','PUT','PATCH','DELETE','HEAD'], true)) {
            throw new \InvalidArgumentException('Método HTTP inválido.');
        }
        if ($json !== null && in_array($method, ['GET','HEAD'], true)) {
            throw new \InvalidArgumentException('Método não aceita corpo JSON.');
        }
        $lines = [];
        foreach ($headers as $name => $value) {
            if (!is_string($name) || !preg_match('/^[A-Za-z0-9-]+$/D', $name) || !is_string($value) || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new \InvalidArgumentException('Cabeçalho HTTP inválido.');
            }
            $lines[strtolower($name)] = $name . ': ' . $value;
        }
        $payload = null;
        if ($json !== null) {
            $payload = json_encode($json, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $lines['content-type'] = 'Content-Type: application/json';
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Extensão PHP cURL necessária.');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Falha ao iniciar cliente HTTP.');
        }
        $body = '';
        $overflow = false;
        try {
            $options = [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => array_values($lines),
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_NOBODY => $method === 'HEAD',
                CURLOPT_USERAGENT => 'Financeiro/HttpClient',
                CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$body, &$overflow): int {
                    if (strlen($body) + strlen($chunk) > $this->maxBytes) {
                        $overflow = true;
                        return 0;
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ];
            if ($payload !== null) {
                $options[CURLOPT_POSTFIELDS] = $payload;
            }
            if (!curl_setopt_array($handle, $options) || curl_exec($handle) === false) {
                throw new \RuntimeException($overflow ? 'Resposta HTTP excede o limite.' : 'Falha de comunicação HTTP.');
            }
            return new Response((int) curl_getinfo($handle, CURLINFO_HTTP_CODE), $body);
        } finally {
            curl_close($handle);
        }
    }
}
