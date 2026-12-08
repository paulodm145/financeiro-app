# Lançamentos financeiros — primeira versão

## Tipos de lançamento
- **Receita:** categoria compatível e conta/carteira de destino.
- **Despesa:** categoria compatível e exatamente uma origem: conta/carteira ou cartão de crédito.
- **Transferência:** conta de origem e destino diferentes, pertencentes ao tenant ativo e com a mesma moeda. Não usa categoria.

## Situação
- **Pendente:** aparece no histórico, não altera saldo e pode ser confirmada ou cancelada.
- **Confirmado:** altera o saldo da conta. A data de pagamento é usada no cálculo do saldo; quando não informada, usa a data do lançamento.
- **Cancelado:** cancelamento lógico, preserva o histórico e deixa de afetar o saldo.

## Regras de saldo
- Saldo = saldo inicial + receitas confirmadas - despesas confirmadas + transferências recebidas - transferências enviadas.
- Compras no cartão são despesas vinculadas ao cartão e não reduzem o saldo bancário.
- Transferência própria é uma única operação com origem e destino; não é receita nem despesa.
- Se o saldo inicial representar uma posição em data específica, informe a data de referência. Lançamentos anteriores a essa data não devem ser somados novamente.

## Integridade e segurança
- Valores positivos em NUMERIC(19,4); o tipo define o sinal.
- UUID público nas rotas; BIGINT permanece interno.
- Chaves estrangeiras compostas com tenant_id protegem as relações entre lançamentos, categorias, contas e cartões.
- O usuário autenticado é registrado como autor, quando disponível.
- A listagem mostra até 200 lançamentos recentes e permite filtrar por tipo e período.

## Fora desta etapa
- Parcelamentos, recorrências, edição, importação CSV/OFX e conciliação.
- Faturas e pagamento de cartão. O pagamento de fatura será modelado como liquidação de obrigação, sem duplicar a despesa já registrada na compra.
- Transferências entre moedas diferentes.
