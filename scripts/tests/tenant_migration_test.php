<?php

declare(strict_types=1);

echo "\nTenant migration (PostgreSQL)\n";

it('migra usuários existentes para BIGINT/UUID e cria a conta inicial', function (): void {
    $db = testDatabase();
    if ($db->driver() !== 'pgsql') {
        return;
    }

    runMigrationFixture($db, '001_create_users_table.sql');
    $db->execute(
        'INSERT INTO users (name, email, password) VALUES (:name, :email, :password)',
        ['name' => 'Usuário legado', 'email' => 'legado@example.test', 'password' => 'hash']
    );

    runMigrationFixture($db, '003_add_uuid_to_users.sql');
    runMigrationFixture($db, '010_create_refresh_tokens_table.sql');

    $user = $db->fetch('SELECT id, uuid FROM users WHERE email = :email', ['email' => 'legado@example.test']);
    $db->execute(
        'INSERT INTO refresh_tokens (user_id, token_hash, family_id, token_version, expires_at, created_at, updated_at)
         VALUES (:user_id, :token_hash, :family_id, 0, CURRENT_TIMESTAMP + INTERVAL \'1 day\', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
        [
            'user_id' => $user['id'],
            'token_hash' => str_repeat('a', 64),
            'family_id' => '44444444-4444-4444-8444-444444444444',
        ]
    );

    runMigrationFixture($db, '013_create_tenants_and_memberships.sql');

    $idType = $db->fetch(
        "SELECT data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'users' AND column_name = 'id'"
    );
    $identityMode = $db->fetch(
        "SELECT identity_generation FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'users' AND column_name = 'id'"
    );
    $uuidType = $db->fetch(
        "SELECT data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'users' AND column_name = 'uuid'"
    );
    $refreshUserIdType = $db->fetch(
        "SELECT data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'refresh_tokens' AND column_name = 'user_id'"
    );

    assertSame('bigint', $idType['data_type']);
    assertSame('ALWAYS', $identityMode['identity_generation']);
    assertSame('uuid', $uuidType['data_type']);
    assertSame('bigint', $refreshUserIdType['data_type']);
    assertSame(1, (int) $db->fetch('SELECT COUNT(*) AS total FROM tenants')['total']);
    assertSame(1, (int) $db->fetch('SELECT COUNT(*) AS total FROM tenant_users')['total']);
    assertSame('owner', $db->fetch('SELECT role FROM tenant_users')['role']);
    assertSame((string) $user['uuid'], (string) $db->fetch('SELECT uuid FROM users WHERE email = :email', ['email' => 'legado@example.test'])['uuid']);
});
