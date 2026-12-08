# Multi-tenancy — single database

## Modelo
Uma instalação e um banco PostgreSQL atendem várias contas. Um tenant representa um espaço financeiro independente, pessoal ou empresarial.

Tabelas centrais:
- tenants: conta/organização.
- users: identidade global de login.
- tenant_users: associação N:N entre usuários e tenants, com papel e status.
- configurações específicas da conta, quando aplicável.

Um usuário pode pertencer a vários tenants e selecionar o contexto ativo após autenticar.

## Isolamento obrigatório
1. Resolver tenant ativo no servidor a partir da sessão/token e associação do usuário.
2. Nunca aceitar tenant_id do formulário, query string ou payload como autorização.
3. Toda consulta de domínio inclui tenant_id, inclusive busca por UUID.
4. Toda gravação recebe tenant_id do contexto confiável.
5. Relacionamentos tenant-scoped impedem referência a registros de outro tenant.
6. Jobs, filas, agendamentos, importações e exportações carregam e validam tenant_id explicitamente.
7. Cache, arquivos e chaves de idempotência são namespaced por tenant.
8. Troca de tenant invalida/recria contexto e caches dependentes.
9. Testes provam que usuário de A não lê, altera, exclui nem relaciona dados de B.

## Integridade
Para tabelas tenant-scoped, adotar UNIQUE (tenant_id, id) quando necessário como alvo de FK composta e FOREIGN KEY (tenant_id, entidade_id) REFERENCES entidade (tenant_id, id). A PK simples continua sendo id. UUID com unicidade global por padrão.

## RLS
RLS é camada adicional opcional. Avaliar role do PostgreSQL, BYPASSRLS, FORCE ROW LEVEL SECURITY, contexto transacional e conexões persistentes. Não substitui autorização na aplicação.

## Papéis
Desenho inicial prevê owner/admin/member. A matriz detalhada será definida na fase de tenants, sem antecipar permissões desnecessárias.
