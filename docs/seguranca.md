# Segurança

- Senhas com `password_hash()` e verificação segura; sessão protegida, CSRF e headers do boilerplate.
- Autorização validada em cada ação e sempre dentro do tenant ativo.
- UUIDs públicos não dispensam controle de acesso.
- Dados financeiros, tokens e chaves nunca devem aparecer em logs.
- Segredos somente em ambiente/secret manager; não versionar `.env`.
- Chave OpenAI criptografada com chave mestra do ambiente; nunca usar `settings` em texto puro para esse segredo.
- Importações tratadas como entrada não confiável: validar extensão, tamanho, MIME, encoding e conteúdo; armazenar fora do diretório público.
- Operações compostas dentro de transações e trilha de auditoria para alterações relevantes.
- Jobs e arquivos sempre escopados por tenant.
- RLS é opcional e somente após revisão do papel/owner da conexão e testes de isolamento.
