# Inteligência artificial assistiva

## Escopo implementado
- Chave OpenAI separada por tenant e criptografada com AES-256-GCM.
- Chave mestra `OPENAI_ENCRYPTION_KEY` mantida somente no ambiente.
- Configuração de modelo, habilitação e limite diário por tenant.
- Cliente da Responses API com timeout, validação TLS e erros sanitizados.
- Sugestões de categoria para receitas e despesas.
- Resposta estruturada por JSON Schema, restrita às categorias compatíveis do tenant.
- Registro de modelo, versão do prompt, confiança, justificativa e decisão humana.
- Limite de solicitações por dia por tenant e contagem de tokens.

## Confirmação humana
A IA apenas sugere. Uma sugestão fica pendente e precisa ser aplicada explicitamente por um usuário. Rejeitar uma sugestão não altera o lançamento. A IA nunca cria, altera, exclui, concilia ou classifica definitivamente lançamentos sem confirmação.

## Proteção de dados e prompt injection
- Enviar somente descrição, tipo, valor, moeda, data e categorias disponíveis.
- Não enviar nome do tenant, usuário, conta, instituição, número de conta, cartão ou credenciais bancárias.
- Descrição do lançamento e nomes das categorias são tratados como dados não confiáveis.
- O prompt instrui o modelo a ignorar comandos contidos nos dados.
- O backend valida a categoria retornada contra uma lista permitida do tenant e contra o tipo da transação.
- Nenhuma ferramenta ou ação externa é disponibilizada ao modelo.
- A resposta bruta e a chave de API não são gravadas em logs.

## Limitações
- A sugestão de categoria é assistiva e pode estar errada.
- Não há categorização automática em lote.
- Não há sugestão de recorrência, descrição, investimentos ou aconselhamento financeiro nesta etapa.
- O limite diário controla número de chamadas, não custo monetário exato.
- O modelo configurado deve estar disponível na conta OpenAI do tenant.
