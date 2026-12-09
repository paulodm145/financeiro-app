<?php
declare(strict_types=1);
namespace App\Http\Client;

interface Transport
{
    public function request(string $method, string $url, array $headers = [], ?array $json = null): Response;
}
