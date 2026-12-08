# Carteira de investimentos

## Cadastro
- Ativos são cadastrados por tenant, com nome, ticker opcional, tipo e moeda.
- Tipos: renda fixa, ações, fundos, Tesouro Direto, criptoativos, previdência privada e outros.
- Uma posição é identificada pelo ativo e pelo custodiante/instituição informada.
- Quantidade, custo médio unitário e preço atual unitário são informados manualmente.

## Cálculos
- Custo total = quantidade × custo médio unitário.
- Valor de mercado = quantidade × preço atual unitário.
- Resultado não realizado = valor de mercado − custo total.
- Cálculos monetários são feitos no PostgreSQL com precisão decimal, sem aritmética financeira em ponto flutuante no serviço.
- Cada atualização cria um snapshot imutável em `investment_valuations`.

## Escopo e limites
- Não há consulta automática de cotações nem integração com corretoras.
- Não há registro de compras/vendas, dividendos, juros, taxas ou resgates nesta etapa.
- As posições não movimentam contas bancárias nem alteram o saldo financeiro.
- O custodiante é texto livre; não é vinculado a uma conta bancária.
- Valores são agrupados por moeda e não há conversão cambial.
- Resultado não realizado não é rentabilidade realizada nem substitui cálculo tributário.
