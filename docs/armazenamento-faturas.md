# Armazenamento de faturas PDF

InvoiceDocumentStorage reutiliza UploadService e LocalDisk. Disco local privado obrigatório nesta fase, fora de public. Upload real validado pelo mover existente, MIME por finfo, limite 10 MiB, assinatura PDF e SHA-256. Caminho gerado pelo servidor: tenants/{id}/invoice-pdfs/AAAA/MM/uuid.pdf. Download como anexo, não inline.

O serviço é interno: não há rota pública nem tela nesta etapa. O chamador deve obter tenant da sessão autorizada e buscar documento por UUID e tenant no banco antes de ler ou descartar. Nunca aceitar caminho de arquivo do formulário. Na etapa de persistência, gravar metadados e hash, aplicar unicidade e remover arquivo em falha de gravação; prever limpeza de órfãos e retenção. Não registrar texto ou nomes sensíveis. Armazenamento local não implica criptografia em repouso; proteger volume e backups.

Teste de isolamento de caminhos adicionado ao runner, execução pendente. Upload HTTP, persistência e autorização de rotas serão validados quando o fluxo estiver integrado.

## Persistência
Migration 021 e InvoiceDocumentService registram metadados por tenant/cartão, com FK composta e unicidade de hash por cartão. Duplicatas removem a nova cópia. Em erro de banco indeterminado, preservar o arquivo para futura reconciliação de órfãos. Não chamar upload dentro de transação externa. Download interno consulta UUID e tenant. Rotas, interface, limpeza de órfãos e testes de execução continuam pendentes. Nenhum lançamento é criado nesta fase.
