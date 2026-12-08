# Roadmap

## Fase 0 — Fundação
- Trazer e validar o boilerplate PHP no repositório.
- Ajustar ambiente Docker e configuração PostgreSQL como padrão.
- Confirmar instalador, login, migrations e testes do núcleo.
- Documentar arquitetura, identificadores e multi-tenancy.

## Fase 1 — Identidade e contas
- Usuários globais, tenants e tenant_users.
- Seleção de tenant ativo e middleware de contexto.
- Isolamento em repositories e FKs compostas.
- Testes de acesso cruzado.

## Fase 2 — Cadastros financeiros
- Contas, instituições, categorias e cartões.
- Seeds/cadastros iniciais das instituições e cartões indicados.

## Fase 3 — Núcleo de lançamentos
- Receitas, despesas, transferências e movimentos patrimoniais.
- Regras de cartão e fatura.
- Relatórios básicos e saldo.

## Fase 4 — Importação e conciliação
- CSV/OFX, hash de arquivo, idempotência e conciliação determinística.

## Fase 5 — Investimentos e patrimônio
- Posições e atualizações manuais, histórico e rentabilidade.

## Fase 6 — IA assistiva
- OpenAI API para sugestões e análises, com confirmação humana.

## Fase 7 — Evolução
- Relatórios avançados, exportações, auditoria e avaliação de RLS.

Cada fase requer plano, critérios de aceite e testes antes de iniciar a seguinte.
