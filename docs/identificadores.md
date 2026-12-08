# Padrão de identificadores

## Entidades de domínio
```sql
id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
uuid UUID NOT NULL DEFAULT gen_random_uuid(),
CONSTRAINT tabela_uuid_unique UNIQUE (uuid),
CONSTRAINT tabela_id_tenant_unique UNIQUE (tenant_id, id)
```
A constraint composta aplica-se às tabelas tenant-scoped e permite FKs compostas de integridade.

## Uso
- id: relações internas, joins e integridade referencial.
- uuid: rotas públicas, referências externas e segunda chave de busca.
- Nunca expor id em URLs, HTML, logs acessíveis ao usuário ou APIs públicas.
- Toda busca por UUID tenant-scoped também filtra tenant autorizado.
- UUID não é autorização: validar usuário, tenant e permissão.

## Geração
Preferir gen_random_uuid() no PostgreSQL, verificando versão mínima no instalador. Reutilizar helper UUID do boilerplate quando necessário, sem duplicar utilitário.

## Exceções
Tabelas técnicas internas (migrations/filas) podem manter apenas chave técnica se não forem recursos expostos e a exceção for documentada.
