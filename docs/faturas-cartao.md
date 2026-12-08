# Faturas de cartão de crédito

## Ciclo
- A compra até o dia de fechamento (inclusive) entra no ciclo que fecha naquele mês.
- A compra posterior ao fechamento entra no próximo ciclo.
- O início do período é o dia seguinte ao fechamento anterior.
- Se o dia configurado não existir no mês, usa-se o último dia daquele mês.
- O vencimento fica no mês seguinte quando o dia de vencimento é menor ou igual ao dia de fechamento; caso contrário, no próprio mês do fechamento.

## Estados
- **Aberta:** recebe compras confirmadas do ciclo. Só pode ser fechada a partir da data de fechamento.
- **Fechada:** total congelado; aceita pagamentos parciais ou totais, mas não novas compras retroativas.
- **Paga:** pagamentos confirmados cobrem o total da fatura.

## Pagamentos
- Pagamentos são registros de liquidação, não despesas novas.
- O pagamento reduz o saldo da conta bancária usada, mas não volta a reduzir o resultado de despesas: a compra no cartão já foi contabilizada como despesa.
- São permitidos pagamentos parciais, sem ultrapassar o saldo em aberto.
- Nesta versão, pagamentos usam contas em BRL e são registrados como confirmados.
- Compras no cartão só entram no total da fatura quando confirmadas.

## Proteções
- Faturas, cartões, contas e pagamentos são tenant-scoped por FKs compostas.
- Compra de ciclo fechado não pode ser criada, confirmada ou cancelada.
- A fatura é criada automaticamente ao registrar compra confirmada; compras antigas são sincronizadas ao abrir a tela de faturas.
- O total é calculado a partir das compras confirmadas do cartão no período.
