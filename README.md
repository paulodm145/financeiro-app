# Financeiro

Aplicação web de gestão financeira pessoal e empresarial, desenvolvida em PHP puro a partir do boilerplate [boiler_plate_php](https://github.com/paulodm145/boiler_plate_php), com PostgreSQL e arquitetura multi-tenant single database.

O sistema será desenvolvido incrementalmente. O objetivo inicial é organizar finanças pessoais; a arquitetura permitirá criar outras contas/empresas e alternar entre elas sem misturar dados.

## Stack e infraestrutura

- PHP 8.2+ sem framework e sem Composer.
- MVC próprio do boilerplate: Router, Container, Controllers, FormRequests, Services, Repositories e Models.
- PostgreSQL 16 como banco principal, PDO e migrations SQL versionadas.
- Docker Compose com Apache/PHP, PostgreSQL, worker e scheduler.
- Autenticação, sessão, CSRF, logs, validação, instalador e testes herdados do boilerplate.
- Recursos existentes de fila, cache, locks, armazenamento local, cliente HTTP e componentes JavaScript serão reaproveitados conforme as fases exigirem.

## Decisões fundamentais

- Multi-tenant single database.
- Um usuário pode participar de várias contas/empresas.
- IDs internos `BIGINT GENERATED ALWAYS AS IDENTITY` e UUIDs públicos.
- Isolamento obrigatório por tenant em consultas, gravações, relacionamentos, importações, jobs e arquivos.
- Lançamentos manuais e importação CSV/OFX.
- Investimentos cadastrados e atualizados manualmente.
- IA apenas consultiva: nenhuma alteração financeira sem confirmação explícita.
- Valores monetários em `NUMERIC`, nunca `FLOAT`.
- Desenvolvimento por fases, com testes e documentação.

## Começando com Docker

1. Copie `.env.install.example` para `.env.install`.
2. Gere uma chave de instalação com `openssl rand -hex 16` e substitua `INSTALL_KEY` em `.env.install`.
3. Suba o ambiente:

   ```bash
   docker compose up -d --build
   ```

4. Acesse `http://localhost:8002`, informe a chave de instalação e confirme a conexão PostgreSQL já preenchida para o ambiente Docker.
5. O instalador cria as tabelas, solicita o nome da primeira conta e cadastra o usuário proprietário.

O PostgreSQL fica disponível no host em `localhost:5434`; dentro da rede Docker, o host é `pgsql:5432`. O banco de testes `app_test` é criado pelo script de inicialização do container.

Para acompanhar logs:

```bash
docker compose logs -f app
```

Após entrar, acesse **Minhas contas** para criar outras contas pessoais ou empresariais e alternar entre elas.

Para executar migrations ou checagens via CLI:

```bash
docker compose exec app php scripts/migrate.php
docker compose exec app php scripts/doctor.php
```

Para executar os testes disponíveis:

```bash
docker compose exec app php scripts/test_install.php
```

**Atenção:** `docker compose down -v` remove os volumes e apaga os dados locais do banco.

## Documentação

- [Instruções para agentes](CLAUDE.md)
- [Arquitetura](docs/arquitetura.md)
- [Multi-tenancy e isolamento](docs/multi-tenancy.md)
- [Padrão de identificadores](docs/identificadores.md)
- [Regras financeiras](docs/regras-financeiras.md)
- [Importação e conciliação](docs/importacao-e-conciliacao.md)
- [Investimentos e patrimônio](docs/investimentos-e-patrimonio.md)
- [IA assistiva](docs/inteligencia-artificial.md)
- [Configuração OpenAI](docs/configuracao-openai.md)
- [Segurança](docs/seguranca.md)
- [Roadmap](docs/roadmap.md)
- [Decisões de arquitetura](docs/adr/)

## Licença

MIT. O núcleo herdado mantém os avisos de licença do projeto de origem.
