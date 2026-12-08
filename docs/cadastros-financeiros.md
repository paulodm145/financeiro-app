# Cadastros financeiros

- Catálogo global de instituições: Nubank, Sicoob, Bradesco, Banco Inter e Caixa Econômica Federal.
- Contas/carteiras por tenant, saldo inicial NUMERIC(19,4), data de referência e moeda ISO.
- Categorias tenant-scoped para despesas, receitas ou ambos.
- Cartões tenant-scoped com bandeira, apenas quatro últimos dígitos, limite e dias de fechamento/vencimento.
- A interface desativa registros sem apagar, preservando histórico.
- Não armazenar número completo de cartão/conta, CVV, senha, token ou credenciais bancárias.
- Todas as tabelas tenant-scoped possuem tenant_id obrigatório e FKs para tenants.
