# Integração do boilerplate

## Origem
O núcleo inicial desta aplicação é baseado em `paulodm145/boiler_plate_php`, branch `master`. A intenção é manter a infraestrutura genérica herdada e adicionar somente o domínio financeiro.

## Componentes reaproveitados nesta etapa
- Autoloader e funções globais.
- Router com grupos e middlewares.
- Container de injeção de dependência e bindings.
- PDO Database, Connector, dialetos MySQL/PostgreSQL e Migrator.
- Models, QueryBuilder, Repositories e ServiceResult.
- Auth, CSRF, sessão, rate limiter e segurança HTTP.
- Instalador visual e gerenciamento de estado de instalação.
- Validação, FormRequest, Flash, Redirect, ListQuery e View.
- Configuração por ambiente, logs e ErrorHandler.
- UI administrativa, CSS/JS base, fila e agendador PostgreSQL.
- Cache, locks e armazenamento local.
- Testes próprios do boilerplate, adaptados para PostgreSQL no runner inicial.

## O que não deve ser duplicado
Antes de criar qualquer mecanismo de autenticação, roteamento, persistência, validação, fila, cache, storage, paginação, exportação ou UI, procure a implementação existente no boilerplate. Estenda-a com o menor número de mudanças possível.

## Adaptações específicas do Financeiro
- PostgreSQL é o banco padrão em `.env.example`, `.env.docker`, `config/database.php` e no instalador.
- Docker Compose sobe PostgreSQL por padrão; MySQL fica opcional no profile `mysql`.
- O domínio financeiro será adicionado em migrations próprias e sempre com isolamento por tenant.
- Configurações secretas de IA não serão armazenadas em texto puro na tabela `settings`.

## Verificação pendente
O código foi transferido via GitHub API em commits incrementais. A validação executável completa deve ser feita após clonar o branch e subir o ambiente Docker, pois este processo não executou Docker nem PHP localmente.
