# Regras financeiras canônicas

## Lançamentos
O lançamento é o registro canônico dos eventos financeiros. Deve distinguir natureza, status, conta, competência, liquidação e origem. Receita, despesa, transferência e movimentação patrimonial não podem ser misturadas.

## Cartões
- Compra no cartão é despesa e gera obrigação na fatura.
- Pagamento da fatura liquida a obrigação; não cria uma segunda despesa.
- Estorno e reembolso devem referenciar a compra original quando possível.
- Parcelas pertencem à compra e devem ter vínculo explícito.

## Transferências
Transferência entre contas próprias é neutra para receitas/despesas. Deve gerar movimentos pareados, com mesma quantia, data e referência lógica, dentro de uma transação.

## Investimentos
Aportes, resgates e compras de ativos são movimentos patrimoniais, não consumo. Rendimentos, juros, dividendos, taxas e impostos são classificados separadamente.

## Saldos
Saldo deve ser derivável de movimentos confirmados e conciliações, sem duplicar lançamentos importados. Ajustes manuais devem ser explícitos e auditáveis.

## Precisão
Usar `NUMERIC`, moeda explícita e regras de arredondamento documentadas. Nunca usar float para dinheiro.
