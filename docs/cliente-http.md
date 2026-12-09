# Cliente HTTP

Use App\Http\Client\HttpClient para integrações JSON HTTPS. A interface Transport permite injetar um fake sem chamadas externas. Response oferece status, body, successful() e json(). Erros de transporte e JSON inválido geram exceções; respostas HTTP 4xx/5xx são tratadas pelo serviço consumidor.

TLS obrigatório, redirecionamentos desabilitados, timeout configurável e limite de resposta de 4 MiB. Não há retries automáticos para evitar duplicação de operações e custos. Não registrar cabeçalhos de autenticação nem corpos sensíveis. Use exclusivamente URLs confiáveis definidas pelo servidor; este cliente não é um mecanismo de proteção SSRF para URLs arbitrárias fornecidas por usuários.

OpenAI e OpenRouter utilizam o mesmo transporte. Os endpoints e formatos específicos permanecem no serviço de IA.

## Diretriz de evolução

O cliente HTTP é um componente mínimo compartilhado para centralizar cURL e evitar duplicação. Evoluir exclusivamente sob demanda de integrações reais, mantendo qualidade, segurança e simplicidade. Não adicionar fluent builders, middleware, retries, cache, pools, SDKs ou abstrações extras preventivamente. Novas funcionalidades devem ter caso de uso concreto e testes proporcionais. Os serviços de integração devem reutilizar Transport em vez de espalhar chamadas cURL pelo domínio.
