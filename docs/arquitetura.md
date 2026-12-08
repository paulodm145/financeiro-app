# Arquitetura

## Diretriz
Construir sobre o boilerplate PHP próprio, sem Laravel ou framework adicional. Priorizar reaproveitamento do núcleo já testado.

## Componentes a reutilizar
Inspeção inicial confirmou: MVC próprio; Controllers/Models/Views/Router; Container e bindings; PDO e dialetos MySQL/PostgreSQL; Migrator com migrations SQL por driver; autenticação, middleware, CSRF, validação e sessões; Repositories e Services; cliente HTTP com transporte fake; cache, filas, locks, agendamento, storage; helpers, exportação, componentes JS; scripts de instalação, migração, diagnóstico e testes.

A incorporação deve preservar convenções e arquivos do boilerplate, removendo apenas artefatos locais comprovadamente inadequados.

## Camadas
- Controllers: HTTP, validação de entrada e resposta.
- Services: casos de uso e regras de negócio/transações.
- Repositories: persistência e consultas.
- Models: representação de entidades conforme padrão existente.
- Middleware/contexto: autenticação e tenant ativo.
- Migrations: SQL PostgreSQL versionado.

Evitar lógica financeira em controllers e abstrações genéricas sem necessidade.

## PostgreSQL
PostgreSQL é o banco-alvo do produto. Suporte MySQL herdado pode permanecer no núcleo se não aumentar complexidade; produto e testes devem priorizar PostgreSQL.

## Identificadores e tenancy
Entidades de domínio usam BIGINT interno e UUID público. Ver [identificadores](identificadores.md). Single database com tenant_id obrigatório em tabelas tenant-scoped. Ver [multi-tenancy](multi-tenancy.md).

## RLS
Row-Level Security poderá ser defesa em profundidade após avaliar papel de conexão, FORCE ROW LEVEL SECURITY, configuração transacional do tenant e conexões persistentes/filas. Nunca substituir autorização da aplicação por RLS isoladamente.
