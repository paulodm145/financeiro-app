# Instruções para agentes

## Objetivo
Aplicação de gestão financeira pessoal e empresarial em PHP puro, derivada do boilerplate `paulodm145/boiler_plate_php`. A prioridade é reutilizar o núcleo existente, não reimplementar infraestrutura.

## Regras obrigatórias
- Leia `README.md` e os documentos de `docs/` antes de alterar o domínio.
- Preserve a arquitetura e convenções do boilerplate: MVC próprio, autoload `App\\`, PDO, Container, Router, migrations SQL, Services, Repositories, FormRequests e testes próprios.
- Não adicione Laravel, Composer, ORM externo ou dependências sem necessidade demonstrada.
- PostgreSQL é o banco principal. Mantenha suporte a SQL PostgreSQL e teste migrations e consultas nele.
- Não implemente várias fases de uma vez. Trabalhe na menor unidade funcional, com testes.
- Toda tabela com dados financeiros ou pertencentes a uma conta deve ter `tenant_id NOT NULL`.
- Toda consulta e gravação deve aplicar tenant do contexto autenticado. Nunca aceite `tenant_id` confiado diretamente do formulário/API.
- Use PK numérica interna `BIGINT GENERATED ALWAYS AS IDENTITY` e UUID público `UUID NOT NULL UNIQUE` em entidades expostas por URL.
- Relacionamentos entre entidades tenant-scoped devem proteger o tenant também na FK, preferencialmente com `UNIQUE (tenant_id, id)` e FK composta.
- Valores monetários devem usar `NUMERIC`, nunca `FLOAT`/`REAL`.
- Datas financeiras devem seguir timezone e regras documentadas; não converter silenciosamente datas importadas.
- Não use IA para decidir duplicidade ou executar alterações financeiras. IA apenas sugere; usuário confirma.
- Não armazene chave OpenAI em `settings` em texto puro. Criptografia com chave mestra fora do banco, via ambiente.
- Não faça commit, push, merge, PR ou publicação sem autorização explícita do responsável.
- Não inclua segredos, `.env`, dados reais ou extratos pessoais em commits.

## Arquitetura
Controllers finos; FormRequests para validar entrada; Services para regras e transações; Repositories para SQL; Models apenas para conveniências do núcleo. Use `Database::transaction()` e `Database::afterCommit()` quando aplicável. Injeção de dependência deve ser registrada em `app/bindings.php` somente quando necessário.

## Uso do boilerplate
Reaproveite Router/middlewares, Auth/CSRF, Container, Database/Dialects, Migrator, Models/QueryBuilder, Validator, FormRequest, Pagination/ListQuery, Logger/ErrorHandler, fila, scheduler, cache, locks, cliente HTTP, helpers, componentes JS, design system, instalador, testes e ferramentas CLI já existentes. Antes de criar alternativa, procure primeiro no núcleo.

## Testes e validação
- Rode `php -l` nos arquivos PHP alterados.
- Use `scripts/test_install.php` e acrescente testes do domínio no runner existente.
- Teste migrations e SQL no PostgreSQL; se tocar componentes multi-driver do boilerplate, preserve os testes MySQL quando aplicável.
- Testes de tenant devem provar isolamento entre dois tenants, incluindo tentativa de acesso por UUID de outra conta.
- Teste regras de transferência, cartão/fatura, importação idempotente e valores monetários.

## Processo
1. Entenda a estrutura e os padrões existentes.
2. Escreva/atualize plano curto e critérios de aceite.
3. Implemente somente a fase autorizada.
4. Teste e documente limitações.
5. Informe arquivos, commits e testes executados. Não afirme teste executado se não o executou.
