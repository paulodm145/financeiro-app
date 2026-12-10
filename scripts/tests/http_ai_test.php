<?php
declare(strict_types=1);

use App\Http\Client\HttpClient;
use App\Http\Client\Response;
use App\Http\Client\Transport;
use App\Services\AI\OpenAIClient;

function fakeAiTransport(array $body, int $status = 200): Transport
{
    return new class(new Response($status, json_encode($body, JSON_THROW_ON_ERROR))) implements Transport {
        public array $calls = [];
        public function __construct(private Response $response) {}
        public function request(string $method, string $url, array $headers = [], ?array $json = null): Response
        {
            $this->calls[] = [$method, $url, $headers, $json];
            return $this->response;
        }
    };
}

it('HTTP interpreta status e JSON sem rede', function (): void {
    assertTrue((new Response(200, '{}'))->successful());
    assertFalse((new Response(429, '{}'))->successful());
    assertSame(['ok' => true], (new Response(200, '{"ok":true}'))->json());
    assertThrowsClass(RuntimeException::class, fn () => (new Response(200, 'invalid'))->json());
    assertThrowsClass(RuntimeException::class, fn () => (new Response(200, 'null'))->json());
});

it('HTTP rejeita entradas inseguras antes de abrir conexão', function (): void {
    $http = new HttpClient();
    foreach (['http://example.com', 'https://user:pass@example.com'] as $url) {
        assertThrowsClass(InvalidArgumentException::class, fn () => $http->request('GET', $url));
    }
    assertThrowsClass(InvalidArgumentException::class, fn () => $http->request('GET', 'https://example.com', ['X-Test' => "a\r\nb"]));
    assertThrowsClass(InvalidArgumentException::class, fn () => $http->request('GET', 'https://example.com', [], ['x' => 1]));
    assertThrowsClass(InvalidArgumentException::class, fn () => new HttpClient(0));
});

it('OpenAI usa Responses e normaliza conteúdo', function (): void {
    $fake = fakeAiTransport(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>'{}']]]],'usage'=>['input_tokens'=>3,'output_tokens'=>2]]);
    $result = (new OpenAIClient($fake))->respond('fake-key','test-model',[],['name'=>'test','schema'=>[]]);
    assertSame('https://api.openai.com/v1/responses', $fake->calls[0][1]);
    assertSame('Bearer fake-key', $fake->calls[0][2]['Authorization']);
    assertSame('{}', $result['text']);
    assertSame(3, $result['usage']['input_tokens']);
});

it('OpenRouter usa Chat Completions e normaliza tokens', function (): void {
    $fake = fakeAiTransport(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>'{}']]],'usage'=>['prompt_tokens'=>4,'completion_tokens'=>2]]);
    $result = (new OpenAIClient($fake))->respond('fake-key','test/model',[],['name'=>'test','schema'=>[]],300,'openrouter');
    assertSame('https://openrouter.ai/api/v1/chat/completions', $fake->calls[0][1]);
    assertSame(true, $fake->calls[0][3]['provider']['require_parameters']);
    assertSame(['input_tokens'=>4,'output_tokens'=>2], $result['usage']);
});

it('IA rejeita erros HTTP e respostas incompletas', function (): void {
    foreach ([401,429,500] as $status) {
        assertThrowsClass(RuntimeException::class, fn () => (new OpenAIClient(fakeAiTransport([], $status)))->testConnection('fake-key'));
    }
    assertThrowsClass(RuntimeException::class, fn () => (new OpenAIClient(fakeAiTransport(['status'=>'incomplete'])))->respond('fake-key','test',[],[]));
    assertThrowsClass(RuntimeException::class, fn () => (new OpenAIClient(fakeAiTransport(['choices'=>[['finish_reason'=>'length']]])))->respond('fake-key','test',[],['name'=>'test','schema'=>[]],300,'openrouter'));
});

it('OpenRouter verifica credencial antes de consultar modelos', function (): void {
    $fake = fakeAiTransport(['data'=>[['id'=>'test/model']]]);
    (new OpenAIClient($fake))->testConnection('fake-key','test/model','openrouter');
    assertSame('https://openrouter.ai/api/v1/key', $fake->calls[0][1]);
    assertSame('https://openrouter.ai/api/v1/models', $fake->calls[1][1]);
});
