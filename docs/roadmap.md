# Roadmap

## Fase 0 — Fundação
- [x] Trazer e adaptar o boilerplate PHP no repositório.
- [x] Ajustar ambiente Docker e configuração PostgreSQL como padrão.
- [ ] Validar instalador, login, migrations e testes do núcleo no ambiente Docker.
- [x] Documentar arquitetura, identificadores e multi-tenancy.

## Fase 1 — Identidade e contas
- [x] Estrutura inicial de usuários, tenants e tenant_users.
- [x] Criação da primeira conta na instalação.
- [x] Criação e alternância entre contas na interface.
- [x] Middleware que valida o tenant ativo e papéis owner/admin.
- [x] Escopo por tenant na administração de usuários.
- [x] Testes de serviço para isolamento e papéis; teste de migração PostgreSQL adicionado.
- [ ] Executar os testes no PostgreSQL e revisar FKs compostas antes dos cadastros financeiros.

## Fase 2 — Cadastros financeiros
- [x] Catálogo de instituições, contas, categorias e cartões.
- [x] Isolamento tenant-scoped e desativação sem exclusão física.
- [ ] Executar migration e testes em PostgreSQL local.

## Fase 3 — Núcleo de lançamentos
- [x] Receitas, despesas e transferências próprias.
- [x] Despesas à vista e compras vinculadas a cartão.
- [x] Situações pendente, confirmado e cancelado logicamente.
- [x] Confirmação de lançamentos pendentes e saldo calculado por conta.
- [x] Histórico recente com filtros por tipo e período.
- [x] Faturas por ciclo, fechamento e pagamentos parciais/totais sem duplicar despesas.
- [ ] Edição de lançamentos e testes locais.

## Fase 4 — Importação e conciliação
- [x] Leitura de CSV e OFX com prévia e confirmação.
- [x] Idempotência por hash do arquivo e ID externo confiável.
- [x] Categoria padrão de classificação e rastreio de lote/linha.
- [x] Revisão manual, classificação e conversão em transferências próprias.
- [ ] Pareamento com lançamentos manuais existentes e sugestões de duplicidade.

## Fase 5 — Relatórios
- [x] Resultado mensal por moeda, receitas, despesas e saldo líquido.
- [x] Evolução dos últimos 12 meses e análise por categoria.
- [x] Saldos atuais por conta e lançamentos do período.
- [ ] Fluxo de caixa por data efetiva, orçamentos, metas e exportações.

## Fase 6 — Investimentos e patrimônio
- [x] Cadastro de ativos, posições e custodiante por tenant.
- [x] Atualização manual de quantidade, custo médio e preço atual.
- [x] Histórico imutável de avaliações e resultado não realizado por moeda.
- [ ] Movimentações de compra/venda, dividendos, taxas e rentabilidade realizada.

## Fase 7 — IA assistiva
- [x] Configuração OpenAI por tenant com chave criptografada, teste de conexão e limite diário.
- [x] Sugestões de categoria com saída estruturada, validação e confirmação humana.
- [ ] Análises textuais, recorrências e outras sugestões assistivas.

## Fase 8 — Evolução
- Auditoria ampliada, exportações e avaliação de RLS.

Cada fase requer plano, critérios de aceite e testes antes de iniciar a seguinte.
