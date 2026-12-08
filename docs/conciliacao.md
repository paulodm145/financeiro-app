# Revisão e conciliação de lançamentos importados

## Estados de revisão
- **Pendente:** lançamento importado e confirmado no saldo, aguardando classificação.
- **Conciliado:** categoria atribuída ou transferência própria identificada.
- **Ignorado:** usuário decidiu não revisar a classificação. O lançamento continua válido e continua compondo o saldo da conta.
- Lançamentos manuais usam `not_applicable` e não entram na fila de revisão.

## Classificação
- Receitas aceitam categorias do tipo receita ou ambos.
- Despesas aceitam categorias do tipo despesa ou ambos.
- A categoria padrão da importação é **A classificar (importação)**.
- A revisão registra usuário e data.

## Transferências
- Uma linha negativa do extrato pode ser convertida em transferência enviada da conta do extrato para outra conta própria.
- Uma linha positiva pode ser convertida em transferência recebida de outra conta própria para a conta do extrato.
- As duas contas precisam pertencer ao tenant e usar a mesma moeda.
- A conversão preserva a conta original do extrato em `import_account_id`, mantendo a idempotência do FITID mesmo quando a relação contábil de origem/destino é ajustada.
- Transferências não recebem categoria e não são receita/despesa.

## Limitações desta etapa
- A revisão não faz pareamento automático com lançamentos manuais existentes.
- Não há sugestão automática por data/valor/descrição. Esses campos podem ajudar uma conferência humana, mas não são chave de duplicidade.
- Não há conciliação automática de saldos bancários; o usuário confirma a classificação ou a transferência.
