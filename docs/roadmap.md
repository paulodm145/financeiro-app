# Roadmap incremental

## Fase 0 — Inicialização e inspeção
- [x] Criar repositório e documentar decisões.
- [x] Inspecionar recursos do boilerplate.
- [ ] Portar boilerplate preservando estrutura e excluindo artefatos/dados locais inadequados.
- [ ] Revisar PostgreSQL, instalador, migrations e testes.
- [ ] Validar execução real local.

## Fase 1 — Identidade e tenants
- Autenticação reutilizando boilerplate.
- Tenant, associação usuário-tenant e papéis básicos.
- Seleção/troca de tenant ativo.
- Middleware/contexto e escopo obrigatório nos repositories.
- BIGINT interno, UUID público, FKs compostas.
- Testes de isolamento.

## Fase 2 — Núcleo financeiro
- Contas bancárias e instituições.
- Categorias, lançamentos e transferências.
- Saldos e consultas por período.

## Fase 3 — Cartões e faturas
- Cartões, compras, parcelas, faturas e pagamentos.
- Evitar dupla contagem entre compra e pagamento.

## Fase 4 — Importação e conciliação
- CSV/OFX, lotes, hash de arquivo e identificadores externos.
- Motor determinístico de conciliação e duplicidades.

## Fase 5 — Orçamentos e relatórios
- Orçamento por categoria/período, fluxo de caixa e relatórios.

## Fase 6 — Investimentos
- Cadastro manual de ativos, aportes, resgates, rendimentos, taxas e posições.

## Fase 7 — IA consultiva
- Sugestões de categoria/descrição e análises.
- OpenAI API com chave criptografada.
- Nenhuma mutação sem confirmação explícita.

Cada fase terá escopo pequeno, testes, documentação e revisão.
