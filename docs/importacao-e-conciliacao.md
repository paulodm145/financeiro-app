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
Motor determinístico com sinais ordenados: ID externo confiável, referência de origem, hash normalizado da linha e comparação contextual para sugerir possíveis duplicidades. Não marcar como duplicado apenas por data + valor + descrição: duas compras legítimas podem ser iguais.

## Conciliação
Manter estados pendente, conciliado, ignorado e possível duplicidade. Permitir associação manual com lançamento existente. Toda confirmação ou descarte é auditável.

## Segurança
Validar arquivo e conteúdo, limitar tamanho, normalizar encoding e datas com cuidado. Arquivos devem ficar fora da raiz pública e sempre vinculados ao tenant.
