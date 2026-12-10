# Extração de texto PDF

Componente App\Services\Pdf\PdfTextExtractor, sem dependência Composer. Usa Poppler (pdftotext) instalado no Docker. Em Debian/Ubuntu fora do Docker: instalar poppler-utils e habilitar proc_open. Rebuild: docker compose build app.

Recebe caminho local controlado pelo servidor, não URL ou nome de upload fornecido diretamente pelo usuário. Retorna texto UTF-8 com layout preservado. Limites: 10 MiB de arquivo, 2 MiB de texto e 15 segundos de processamento. Não usa shell, não registra stderr, não envia conteúdo a terceiros. Arquivos protegidos, inválidos e sem texto geram erro. OCR e senhas não suportados.

A assinatura PDF é uma verificação preliminar, não uma garantia de segurança. Manter Poppler atualizado, executar sem privilégios elevados e validar upload, isolamento por tenant e armazenamento fora do docroot na etapa seguinte. Não expor o extrator diretamente ao público. Limites de memória/CPU do ambiente são defesa adicional.

Testes: scripts/test_install.php inclui documento sintético e entradas inválidas. Execução Docker pendente. Parsers bancários serão separados e desenvolvidos sob demanda com amostras anonimizadas.
