# Relatórios financeiros

## Relatório mensal
- O mês selecionado usa `occurred_on` como data de referência da receita/despesa.
- Considera apenas lançamentos com situação financeira confirmada (`posted`).
- Receitas e despesas são separadas; transferências próprias não entram no resultado.
- Compras no cartão entram como despesa na data da compra.
- Pagamentos de fatura não entram novamente como despesa, pois a compra já foi contabilizada.
- Lançamentos importados pendentes de classificação continuam compondo o resultado, pois representam movimentos já confirmados no extrato.
- Lançamentos cancelados são excluídos.
- O relatório permite selecionar moeda e não soma valores de moedas diferentes.

## Visões
- Resultado mensal: receitas, despesas e saldo líquido.
- Evolução dos últimos 12 meses até o mês selecionado.
- Despesas e receitas por categoria.
- Saldos atuais das contas ativas na moeda escolhida.
- Até 100 lançamentos do mês.

## Limitações
- Não é fluxo de caixa por data efetiva de pagamento: usa a data do lançamento/compra.
- Cartões são considerados em BRL nesta versão.
- Não há orçamento, metas, projeção ou consolidação cambial.
