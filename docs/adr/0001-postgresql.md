# ADR 0001 — PostgreSQL como banco principal

- Status: Aceita
- Decisão: PostgreSQL é o banco principal e fonte de verdade.
- Motivo: integridade relacional, tipos UUID/NUMERIC, constraints compostas e recursos adequados ao isolamento multi-tenant.
- Consequências: migrations e testes de domínio priorizam PostgreSQL; dialeto PostgreSQL do boilerplate será reaproveitado.
