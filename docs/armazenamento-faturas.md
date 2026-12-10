# Armazenamento de faturas PDF

InvoiceDocumentStorage reutiliza UploadService e LocalDisk. Disco local privado obrigatório nesta fase, fora de public. Upload real validado pelo mover existente, MIME por finfo, limite 10 MiB, assinatura PDF e SHA-256. Caminho gerado pelo servidor: tenants/{id}/invoice-pdfs/AAAA/MM/uuid.pdf. Download como anexo, não inline.

O serviço é interno: não há rota pública nem tela nesta etapa. O chamador deve obter tenant da sessão autorizada e buscar documento por UUID e tenant no banco antes de ler ou descartar. Nunca aceitar caminho de arquivo do formulário. Na etapa de persistência, gravar metadados e hash, aplicar unicidade e remover arquivo em falha de gravação; prever limpeza de órfãos e retenção. Não registrar texto ou nomes sensíveis. Armazenamento local não implica criptografia em repouso; proteger volume e backups.

Teste de isolamento de caminhos adicionado ao runner, execução pendente. Upload HTTP, persistência e autorização de rotas serão validados quando o fluxo estiver integrado.
