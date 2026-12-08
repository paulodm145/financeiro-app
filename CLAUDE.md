# CLAUDE.md — Financeiro

## Contexto
Aplicação financeira pessoal e empresarial baseada no boilerplate PHP puro de https://github.com/paulodm145/boiler_plate_php.

## Regra principal: reutilizar o boilerplate
Antes de criar infraestrutura, inspecione e reutilize os componentes existentes. Não reimplemente Router, Container, Database/PDO, Migrator, autenticação, CSRF, validação, sessão, logs, cache, filas, agendamento, cliente HTTP, storage, helpers, componentes JS ou testes se já houver solução adequada.
Preserve MVC próprio, Services + Repositories, SQL puro nas migrations e ausência de framework/Composer, salvo decisão técnica documentada.

## Regras do projeto
- PostgreSQL é o banco principal e obrigatório para desenvolvimento.
- Multi-tenant single database desde a primeira migration.
- Entidades persistidas de domínio terão PK interna BIGINT IDENTITY e UUID público UNIQUE, salvo exceção técnica documentada.
- Nunca expor IDs incrementais em URLs ou respostas públicas.
- Toda consulta/mutação de domínio deve respeitar tenant ativo e autorizado.
- Não confiar em tenant_id enviado pelo cliente: derivar do contexto autenticado e validar associação/permissão.
- Usar FKs compostas com tenant_id quando aplicável.
- IA apenas sugere; não executa alterações financeiras.
- Conciliação/duplicidade é determinística, não delegada à IA.
- Segredos nunca entram no Git. Chave mestra de criptografia fica no ambiente.
- Documentação e mensagens em português brasileiro; código simples, sem abstrações desnecessárias.

## Fluxo incremental
1. Inspecionar boilerplate e documentar recursos a reutilizar.
2. Portar/adaptar fundação e validar PostgreSQL.
3. Implementar autenticação, tenants, membros e troca de contexto.
4. Depois implementar módulos financeiros, um por vez.
5. Testar cada mudança.

## Git
- Usar branches de feature após inicialização.
- Não fazer merge em main sem autorização explícita.
- Não publicar credenciais, .env, dumps ou extratos.
- Commits pequenos e semânticos. Não criar commits adicionais sem autorização específica.

## Verificações
Usar scripts e testes existentes. Não adicionar ferramentas antes de verificar as disponíveis. Documentar comandos e resultados reais; nunca afirmar que testes rodaram sem executá-los.
