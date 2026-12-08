# Identificadores

## Padrão
Entidades persistidas usam dois identificadores:

- `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`: chave interna, compacta, usada nas relações e operações internas.
- `uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE`: identificador público para URLs, APIs e referências externas.

Em tabelas tenant-scoped, adicionar também `UNIQUE (tenant_id, id)` para permitir FKs compostas que garantam integridade do tenant.

## Uso
- Rotas recebem UUID, nunca ID incremental.
- Repository localiza por `uuid` e `tenant_id` na mesma consulta.
- Nunca expor IDs incrementais em URLs ou payloads públicos.
- UUID não é mecanismo de autorização; sempre validar usuário e tenant.
- FKs internas usam BIGINT; não relacionar entidades por UUID.

## PostgreSQL
Usar `gen_random_uuid()` disponível nas versões atuais do PostgreSQL. Confirmar versão mínima do ambiente no `doctor.php`. Se necessário, documentar extensão/compatibilidade em migration, sem assumir que a extensão foi habilitada manualmente.
