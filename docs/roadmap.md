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

Cada fase requer critérios de aceite e testes proporcionais. Código integrado não equivale a homologação. Registrar bloqueios de execução e manter testes pendentes explícitos; tarefas independentes podem avançar sem ocultar esses bloqueios.


## Atualização de 2026-12-09

- [x] OpenRouter por tenant integrado (PR #10).
- [x] Mini cliente HTTP compartilhado integrado (PR #10).
- [x] Diretriz de evolução do cliente HTTP exclusivamente sob demanda.

## Backlog pendente

Prioridade definida em 2026-12-12: MVP manual (cadastros, lançamentos, saldos e validação); dashboard e planejamento; demais módulos. Importações ficam suspensas até nova decisão. Segurança é transversal. Itens que ampliam recursos existentes não implicam reimplementação. Os itens pendentes das fases anteriores permanecem válidos.

### Validação da base — alta
- [ ] Instalação Docker, login e migrations PostgreSQL
- [ ] Executar testes automatizados existentes
- [x] Escrever testes específicos do cliente HTTP e contratos de IA (sem rede).
- [ ] Executar testes específicos do cliente HTTP e contratos de IA.
- [ ] Validar OpenAI e OpenRouter com credenciais de teste
- [ ] Corrigir problemas identificados

### Importação PDF — suspensa
- [x] Extrator de texto PDF reutilizável (implementação e testes escritos).
- [ ] Executar testes do extrator no Docker com Poppler.
- [x] Serviço interno de upload e armazenamento protegido reutilizando boilerplate.
- [x] Persistência de metadados por tenant/cartão, UUID, hash único e serviço de upload/download interno.
- [x] Rotas autenticadas por tenant, CSRF, tela de upload e download por UUID.
- [ ] Limpeza de órfãos e teste de upload HTTP.
- [ ] Executar teste PostgreSQL de persistência de faturas.
- [x] Contrato comum de parsers
- [x] Parser Bradesco experimental e prévia somente leitura com fixture sintética.
- [ ] Validar e adaptar parser a faturas Bradesco reais anonimizadas; identificar seções, datas sem ano, parcelas, pagamentos e totais.
- [ ] Parser Nubank
- [ ] Parser Inter
- [ ] Compras parceladas
- [ ] Estornos, juros e tarifas
- [ ] Deduplicação determinística
- [ ] Prévia e confirmação
- [ ] Integração com faturas existentes

### Planejamento financeiro — alta
- [ ] Orçamento mensal por categoria
- [ ] Limites de gastos
- [ ] Metas financeiras
- [ ] Reserva de emergência
- [ ] Previsão de receitas e despesas
- [ ] Lançamentos recorrentes
- [ ] Contas a pagar e receber
- [ ] Projeção de fluxo de caixa
- [ ] Calendário financeiro

### Dashboard — alta
- [ ] Saldo consolidado por moeda
- [ ] Receitas e despesas mensais
- [ ] Evolução dos gastos
- [ ] Despesas por categoria
- [ ] Comprometimento da renda
- [ ] Limites e utilização dos cartões
- [ ] Próximos vencimentos
- [ ] Comparativo mensal
- [ ] Indicadores de saúde financeira

### Investimentos e patrimônio — média
- [ ] Detalhamento de investimentos
- [ ] Tesouro Direto, CDB, LCI e LCA
- [ ] Ações, FIIs e ETFs
- [ ] PGBL e VGBL
- [ ] Aportes e resgates
- [ ] Histórico de rentabilidade
- [ ] Vencimentos
- [ ] Distribuição da carteira
- [ ] Evolução patrimonial
- [ ] Ativos e passivos

### IA assistiva — média
- [ ] Aprimorar classificação assistida existente
- [ ] Hábitos de consumo
- [ ] Recorrências
- [ ] Gastos fora do padrão
- [ ] Sugestões de economia
- [ ] Análise de orçamento
- [ ] Resumo mensal
- [ ] Sugestões de planejamento
- [ ] Análise assistiva da carteira

### Relatórios e exportações — média
- [ ] Aprimorar demonstrativo mensal existente
- [ ] Relatório por instituição
- [ ] Relatório por cartão
- [ ] Compras parceladas
- [ ] Fluxo de caixa
- [ ] Relatório patrimonial
- [ ] CSV
- [ ] Excel
- [ ] PDF

### Segurança e qualidade — alta e transversal
- [ ] Auditar isolamento multi-tenant
- [ ] Permissões e autorizações
- [ ] Armazenamento de documentos
- [ ] Privacidade dos dados enviados à IA
- [ ] Trilha de auditoria
- [ ] Backup e restauração
- [ ] Performance PostgreSQL
- [ ] Índices
- [ ] Regressão

### Evoluções futuras — baixa
- [ ] Open Finance
- [ ] Cotações automáticas
- [ ] Notificações de vencimentos
- [ ] Notificações por e-mail
- [ ] Responsividade
- [ ] PWA
- [ ] Autenticação em dois fatores
- [ ] Outros formatos bancários

## Processo de desenvolvimento

Uma branch por funcionalidade, commits objetivos, merges em ordem de dependência, testes proporcionais e documentação atualizada. PHP puro, PostgreSQL, isolamento por tenant e reaproveitamento do boilerplate. Componentes compartilhados (PDF, Money/Decimal, upload, criptografia, exportação, auditoria) somente sob demanda após revisar recursos existentes. Não criar abstrações especulativas. Marcar tarefas concluídas após integração e registrar separadamente a execução dos testes. Não enviar dados financeiros reais ou segredos ao GitHub. IA apenas assistiva, sem alterações autônomas.

### Registro de validação
- Testes de contrato HTTP/IA adicionados ao runner; execução local e HTTPS real pendentes. OpenRouter verifica credencial em /key antes da lista de modelos.

Prévia experimental em /admin/faturas-pdf: somente candidatos com data completa e valor decimal brasileiro. Não cria lançamentos nem altera status; execução dos testes pendente.

## MVP manual — prioridade imediata
- [ ] Validar cadastro de contas, categorias e cartões existentes.
- [ ] Validar receitas, despesas, transferências, confirmação e cancelamento.
- [ ] Edição segura de contas e lançamentos manuais.
- [ ] Conferir saldo inicial, datas e saldos calculados.
- [ ] Validar faturas manuais e pagamentos sem duplicar despesas.
- [ ] Homologar instalação e fluxo completo no Docker/PostgreSQL.

### MVP manual: edição incremental
- [x] Renomear contas, categorias e cartões por UUID e tenant, sem alterar saldos ou vínculos.
- [ ] Validar edição no PostgreSQL e navegador.
- [ ] Edição dos demais atributos com regras para preservar histórico, moeda e ciclos de fatura.

- [x] Edição de descrição, valor e vencimento de lançamentos manuais bancários e transferências, pendentes ou confirmados. Preserva UUID, vínculos e situação; não edita importados, cancelados ou compras de cartão.
- [ ] Validar edição e recálculo dos saldos no PostgreSQL; ampliar edição com regras de histórico e auditoria.
