# Configuração OpenAI

A integração será implementada em fase própria, usando cliente HTTP já existente no boilerplate sempre que possível.

- A chave é configurada pelo administrador em Configurações.
- Nunca salvar chave em texto puro na tabela `settings` existente.
- Criptografar no servidor usando chave mestra fornecida por variável de ambiente/secret manager.
- Exibir somente status e últimos caracteres mascarados; nunca recuperar a chave em claro para a interface.
- Não registrar headers Authorization, chave, prompts com dados financeiros completos ou respostas sensíveis em logs.
- Definir timeout, limite de tokens/custo, tratamento de rate limit e política de retenção.
- A ausência de chave deve desabilitar recursos de IA sem afetar operações financeiras básicas.
