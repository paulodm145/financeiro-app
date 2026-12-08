# Importação e conciliação

## Formatos
Importação manual de CSV e OFX. Não realizar scraping, login automatizado em bancos ou integração Open Finance nesta fase.

## Idempotência
- Calcular SHA-256 do arquivo original e registrar tenant, origem, nome, tamanho e data da importação.
- Usar identificador externo da transação quando o banco fornecer um identificador estável e confiável.
- Registrar vínculo entre arquivo, linha importada e lançamento resultante.
- Reimportar o mesmo arquivo não pode criar novos lançamentos.
- Hash do arquivo identifica arquivo repetido, não transações repetidas em arquivos diferentes.

## Duplicidades
Nesta versão, a duplicidade é confirmada somente pelo hash exato do arquivo na mesma conta ou por ID externo confiável já importado. Não marcar como duplicado apenas por data + valor + descrição: duas compras legítimas podem ser iguais. Comparações contextuais e sugestões de possíveis duplicidades ficam para a etapa de conciliação.

## Revisão e conciliação
Os lançamentos importados ficam pendentes de classificação. O usuário pode atribuir categoria, converter uma entrada/saída em transferência entre contas próprias ou ignorar a revisão. Ignorar a revisão não remove o movimento do saldo. O pareamento com lançamentos manuais e sugestões de possíveis duplicidades continuam em etapa futura. Consulte [conciliacao.md](conciliacao.md).

## Segurança
Validar arquivo e conteúdo, limitar tamanho, normalizar encoding e datas com cuidado. O arquivo original é processado em memória a partir do temporário de upload e não é persistido. Metadados e linhas extraídas ficam vinculados ao tenant.

## Primeira implementação

- A tela de importação aceita CSV com cabeçalho e OFX SGML/XML, até 10 MB e 5 mil linhas.
- O usuário escolhe a conta bancária de destino e visualiza uma prévia antes de confirmar.
- O parser reconhece colunas comuns de data, descrição, valor e ID externo; datas brasileiras e ISO; valores com vírgula decimal e separador de milhar.
- Compras/débitos são importados como despesas; créditos como receitas, usando a categoria **A classificar (importação)**.
- Transferências OFX identificadas por TRNTYPE XFER e CSVs com coluna Tipo/Natureza explicitamente indicando transferência não são classificadas automaticamente: exigem cadastro manual entre contas próprias. Descrições textuais não são usadas como heurística.
- O arquivo original não é mantido. O sistema guarda SHA-256, metadados do lote e valores brutos de cada linha para auditoria.
- O mesmo arquivo na mesma conta é bloqueado pelo hash. Quando existe FITID ou uma coluna explícita de ID externo/ID de transação, há também unicidade por tenant + conta + ID.
- Sem ID externo confiável, arquivos diferentes não são deduplicados por data, valor e descrição. Linhas potencialmente iguais devem ser conferidas pelo usuário.
- A importação cria lançamentos confirmados e registra o lote de origem; linhas duplicadas ou inválidas ficam fora da confirmação.
