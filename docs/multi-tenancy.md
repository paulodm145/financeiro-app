# Multi-tenancy

## Estratégia
Single database, single schema, isolamento lógico por `tenant_id`. Um usuário pode participar de várias contas/empresas por meio de `tenant_users` e alternar o contexto ativo.

## Entidades-base
- `users`: identidade global do usuário.
- `tenants`: conta pessoal ou empresa.
- `tenant_users`: associação usuário-conta, papel e estado.
- `tenant_invitations` (futuro): convites com expiração e token armazenado como hash.

## Regras de isolamento
1. O tenant ativo é resolvido no servidor a partir da sessão/token e da associação `tenant_users`.
2. Nunca confiar em `tenant_id` enviado pelo cliente.
3. Toda tabela de domínio tenant-scoped inclui `tenant_id NOT NULL`.
4. Todas as consultas, atualizações, exclusões, contagens, exportações, importações e jobs são limitados ao tenant.
5. IDs públicos não substituem autorização: buscar por UUID e tenant em conjunto.
6. Relacionamentos usam chaves compostas quando possível: `UNIQUE (tenant_id, id)` na origem e `FOREIGN KEY (tenant_id, entidade_id) REFERENCES ... (tenant_id, id)`.
7. Jobs carregam `tenant_id` explícito e revalidam acesso/contexto ao executar.
8. Cache, arquivos, locks e chaves de idempotência incluem tenant no namespace.

## RLS
Row Level Security poderá ser avaliada como defesa adicional. Não habilitar sem garantir que a conexão da aplicação não seja owner/bypassrls e que o contexto seja definido com segurança por transação. RLS não substitui autorização e filtros explícitos nos repositories.

## Testes mínimos
Criar dois tenants e um usuário em ambos. Verificar que listagem, detalhe por UUID, alteração, exclusão, transferência, importação e exportação não cruzam dados. Incluir UUID válido pertencente a tenant diferente e tentativa de forjar `tenant_id`.
