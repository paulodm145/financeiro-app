# Configuração da integração OpenAI e OpenRouter

## Chave mestra de criptografia

A chave de API OpenAI é configurada por tenant e armazenada criptografada com AES-256-GCM. A chave mestra não fica no banco.

Gere uma chave Base64 de 32 bytes:

```bash
php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

Configure o resultado em `OPENAI_ENCRYPTION_KEY`:
- Docker local: `.env.docker`.
- Instalação fora do Docker: variável de ambiente do processo PHP ou arquivo de ambiente fora do docroot.

**Não altere a chave mestra depois de salvar chaves de API.** Se ela for perdida, os segredos já armazenados não poderão ser descriptografados. Guarde-a em um gerenciador de segredos e em backup protegido. Nunca faça commit do valor.

O container PHP instala a extensão cURL para as chamadas HTTPS. Em instalações externas, habilite cURL e OpenSSL.

## Configuração por tenant

1. Acesse **Assistente IA**.
2. Um proprietário ou administrador informa a chave de API, o modelo e o limite diário.
3. Salve e use **Testar conexão**.
4. Habilite a IA para permitir sugestões.

A chave não é exibida novamente. A tela mostra somente os quatro últimos caracteres. Deixar o campo vazio mantém a chave atual.

O limite padrão é 20 solicitações por dia por tenant, configurável entre 1 e 100. Uma solicitação é contabilizada mesmo quando a API falha, para evitar repetição ilimitada de chamadas.

## API utilizada

- Endpoint: `POST https://api.openai.com/v1/responses`.
- Verificação da chave: `GET https://api.openai.com/v1/models`.
- Saída estruturada via JSON Schema.
- Modelo configurável por tenant; padrão inicial: `gpt-4.1-mini`.
- Timeout: `OPENAI_HTTP_TIMEOUT`, com fallback para `HTTP_TIMEOUT`.

O modelo padrão pode ser alterado na tela se não estiver habilitado para a conta OpenAI do tenant.

## OpenRouter
Selecione OpenRouter na tela, informe uma nova chave sk-or- e um identificador de modelo compatível com JSON Schema (por exemplo openai/gpt-4.1-mini, se disponível). Usa POST https://openrouter.ai/api/v1/chat/completions e GET /models. O provedor recebe os dados descritos na tela; confira suas políticas de privacidade antes de habilitar. Apenas um provedor ativo por tenant. A chave mestra existente continua válida.
