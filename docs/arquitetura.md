# Arquitetura

## Diretriz
O sistema parte do MVC próprio do boilerplate PHP. Não introduzir framework ou camada duplicada.

## Camadas
- `Controllers`: HTTP, autorização e seleção da resposta.
- `Http/Requests`: validação e normalização da entrada.
- `Services`: regras financeiras, orquestração e transações.
- `Repositories`: SQL e persistência via `App\\Database\\Database`.
- `Models`: metadados e relações simples, sem concentrar regra de negócio.
- `Core`: infraestrutura herdada do boilerplate; alterar somente quando necessário.

## Infraestrutura reaproveitada
Router e middlewares, Container, PDO Database e dialeto PostgreSQL, Migrator, autenticação, CSRF, validação, logs, filas, scheduler, cache, locks, cliente HTTP, helpers, UI administrativa, componentes JS e testes próprios.

## Banco
PostgreSQL single database. Uma aplicação, várias contas/empresas isoladas por `tenant_id`. Transações para operações financeiras compostas. Dinheiro em `NUMERIC(19,4)` (ajustar escala por ativo quando necessário), sem ponto flutuante.

## Padrões
- Serviços recebem o usuário/ator explicitamente quando necessário.
- Repositórios não inferem tenant de parâmetros arbitrários; recebem contexto/tenant validado.
- UUID público em rotas; ID inteiro apenas internamente.
- Respostas de serviço seguem `ServiceResult` existente.
- Migrations numeradas e irreversíveis apenas quando documentado; correções posteriores em nova migration.
