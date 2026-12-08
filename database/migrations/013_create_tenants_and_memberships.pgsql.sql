-- Padrao de identificadores do dominio: BIGINT interno + UUID publico.
-- A FK de refresh_tokens precisa ser recriada durante a alteracao do tipo.
ALTER TABLE refresh_tokens DROP CONSTRAINT refresh_tokens_user_id_fkey;

ALTER TABLE users ALTER COLUMN id TYPE BIGINT;
ALTER TABLE users ALTER COLUMN id SET GENERATED ALWAYS;
ALTER SEQUENCE IF EXISTS users_id_seq AS BIGINT;
ALTER TABLE refresh_tokens ALTER COLUMN user_id TYPE BIGINT;
ALTER TABLE refresh_tokens
    ADD CONSTRAINT refresh_tokens_user_id_fkey
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE users
    ALTER COLUMN uuid TYPE UUID USING uuid::uuid,
    ALTER COLUMN uuid SET DEFAULT gen_random_uuid();

CREATE TABLE tenants (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
    name VARCHAR(160) NOT NULL,
    created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tenant_users (
    tenant_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (tenant_id, user_id),
    CONSTRAINT tenant_users_role_check CHECK (role IN ('owner', 'admin', 'member')),
    CONSTRAINT tenant_users_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT tenant_users_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX tenant_users_user_id_index ON tenant_users (user_id, tenant_id);
CREATE UNIQUE INDEX tenant_users_single_owner_unique ON tenant_users (tenant_id) WHERE role = 'owner';

-- Instalações que já tinham usuários recebem uma conta inicial única.
-- O usuário mais antigo vira owner; os demais mantêm acesso administrativo.
INSERT INTO tenants (name)
SELECT 'Conta principal'
WHERE EXISTS (SELECT 1 FROM users);

INSERT INTO tenant_users (tenant_id, user_id, role)
SELECT
    (SELECT id FROM tenants ORDER BY id ASC LIMIT 1),
    users.id,
    CASE WHEN users.id = (SELECT MIN(id) FROM users) THEN 'owner' ELSE 'admin' END
FROM users
WHERE EXISTS (SELECT 1 FROM tenants)
ON CONFLICT (tenant_id, user_id) DO NOTHING;
