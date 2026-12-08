# Multi-tenancy: banco único

## Estratégia

O projeto usa um único banco PostgreSQL e separa os dados por tenant. Um usuário pode participar de várias contas, com um papel diferente em cada uma.

## Estrutura implementada

- `tenants`: contas pessoais ou empresariais, com ID interno BIGINT e UUID público.
- `tenant_users`: associação N:N entre usuários e contas, com papéis `owner`, `admin` e `member`; um índice único parcial garante apenas um owner por conta.
- `users`: identidade global do usuário. O identificador interno foi elevado para BIGINT e o UUID público passou a usar o tipo nativo UUID do PostgreSQL.
- `RequireTenant`: valida em cada requisição administrativa se o usuário ainda pertence ao tenant ativo; o ID salvo na sessão nunca é aceito sem validação no banco.
- `RequireTenantAdmin`: restringe a administração de membros aos papéis owner e admin.

## Instalação e migração

A migration `013_create_tenants_and_memberships.pgsql.sql`:
1. Ajusta a PK de usuários para BIGINT e a coluna UUID para o tipo UUID nativo.
2. Atualiza o tipo da FK `refresh_tokens.user_id`.
3. Cria `tenants` e `tenant_users`.
4. Em bancos que já tinham usuários, cria uma conta inicial e associa os usuários existentes. O usuário mais antigo é owner e os demais recebem papel admin para preservar o acesso administrativo anterior.

Em uma instalação nova, o assistente pede o nome da primeira conta e cria o usuário owner e o tenant na mesma transação.

## Uso atual

- A tela **Minhas contas** permite criar contas adicionais e alternar entre as contas às quais o usuário pertence.
- O painel administrativo e a administração de usuários usam o tenant ativo.
- A listagem, consulta, atualização e remoção de membros são limitadas ao tenant ativo.
- Remover um membro apaga apenas sua associação. A identidade global só é removida quando não restar nenhuma associação.
- A identidade de usuário compartilhada entre mais de um tenant não pode ser editada pela tela de membros, para evitar alteração involuntária em outras contas.

## Regras obrigatórias para novas tabelas

Toda tabela pertencente ao domínio financeiro deve ter `tenant_id BIGINT NOT NULL`. Relacionamentos entre entidades do domínio devem usar chaves estrangeiras compostas com tenant, por exemplo:

```sql
UNIQUE (tenant_id, id),
FOREIGN KEY (tenant_id, account_id)
    REFERENCES financial_accounts (tenant_id, id)
```

A aplicação deve sempre filtrar pelo tenant ativo no repositório/service. O UUID público não substitui autorização nem isolamento.

## Próximos controles

- Testes automatizados de isolamento entre tenants.
- Política de transferência de propriedade e gestão de convites.
- RLS PostgreSQL como camada adicional, depois de definir usuário de conexão não proprietário e estratégia segura para contexto por transação.
