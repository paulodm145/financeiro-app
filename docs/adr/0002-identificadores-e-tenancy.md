# ADR 0002 — Identificadores internos e públicos com tenant single database

- Status: Aceita
- Decisão: PK BIGINT identity interna e UUID público único; um banco PostgreSQL compartilhado com `tenant_id` obrigatório nas tabelas tenant-scoped.
- Motivo: relações eficientes e URLs não sequenciais, com integridade relacional e possibilidade de várias contas por usuário.
- Consequências: filtros explícitos por tenant, FKs compostas, middleware de contexto e testes de isolamento são obrigatórios.
