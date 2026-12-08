# Financeiro Pessoal

Aplicação web de finanças pessoais e empresariais, desenvolvida em PHP puro a partir do boilerplate [boiler_plate_php](https://github.com/paulodm145/boiler_plate_php), com PostgreSQL e arquitetura multi-tenant single database.

O sistema será desenvolvido incrementalmente. O objetivo inicial é organizar finanças pessoais; a arquitetura permitirá criar outras contas/empresas e alternar entre elas sem misturar dados.

## Decisões fundamentais

- PHP puro, MVC e componentes do boilerplate; sem framework adicional.
- PostgreSQL como banco principal.
- Multi-tenant single database.
- IDs internos `BIGINT GENERATED ALWAYS AS IDENTITY` e UUIDs públicos.
- Isolamento obrigatório por tenant em consultas, gravações, relacionamentos e importações.
- Lançamentos manuais e importação CSV/OFX.
- Investimentos cadastrados e atualizados manualmente.
- IA apenas consultiva: nenhuma alteração financeira sem confirmação explícita.
- Desenvolvimento por fases, com testes e documentação.

## Começando

O projeto está na fase inicial de adaptação do boilerplate. Consulte:

- [Instruções para agentes](CLAUDE.md)
- [Arquitetura](docs/arquitetura.md)
- [Multi-tenancy e isolamento](docs/multi-tenancy.md)
- [Padrão de identificadores](docs/identificadores.md)
- [Roadmap](docs/roadmap.md)

Antes de executar a aplicação, a fase de fundação deverá portar/adaptar o núcleo do boilerplate e validar a instalação com PostgreSQL.
