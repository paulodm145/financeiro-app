<?php

namespace App\Repositories;

use App\Database\Database;
use App\Models\Tenant;
use RuntimeException;

final class TenantRepository extends Repository
{
    protected string $model = Tenant::class;

    public function __construct(?Database $database = null)
    {
        parent::__construct($database);
    }

    /** Cria a conta e torna o usuário seu owner na mesma transação. */
    public function createForOwner(string $name, int $userId): array
    {
        return $this->database->transaction(function () use ($name, $userId): array {
            $tenant = $this->database->fetch(
                'INSERT INTO tenants (name) VALUES (:name) RETURNING id, uuid, name',
                ['name' => trim($name)]
            );

            if ($tenant === null) {
                throw new RuntimeException('Não foi possível criar a conta.');
            }

            $this->database->execute(
                "INSERT INTO tenant_users (tenant_id, user_id, role) VALUES (:tenant_id, :user_id, 'owner')",
                ['tenant_id' => $tenant['id'], 'user_id' => $userId]
            );

            return $tenant + ['role' => 'owner'];
        });
    }

    /** Associa usuário a uma conta; repetição é idempotente. */
    public function addMember(int $tenantId, int $userId, string $role = 'member'): void
    {
        if (!in_array($role, ['owner', 'admin', 'member'], true)) {
            throw new RuntimeException('Papel de membro inválido.');
        }

        $this->database->execute(
            'INSERT INTO tenant_users (tenant_id, user_id, role)
             VALUES (:tenant_id, :user_id, :role)
             ON CONFLICT (tenant_id, user_id) DO NOTHING',
            ['tenant_id' => $tenantId, 'user_id' => $userId, 'role' => $role]
        );
    }

    /** Primeiro tenant de um usuário, ou o tenant explicitamente selecionado se ainda for membro. */
    public function findForUser(int $userId, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT t.id, t.uuid, t.name, tu.role
                FROM tenants t
                INNER JOIN tenant_users tu ON tu.tenant_id = t.id
                WHERE tu.user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($tenantId !== null) {
            $sql .= ' AND t.id = :tenant_id';
            $params['tenant_id'] = $tenantId;
            $sql .= ' LIMIT 1';
        } else {
            $sql .= " ORDER BY CASE tu.role WHEN 'owner' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END, t.id ASC LIMIT 1";
        }

        return $this->database->fetch($sql, $params);
    }

    public function findFirst(): ?array
    {
        return $this->database->fetch('SELECT id, uuid, name FROM tenants ORDER BY id ASC LIMIT 1');
    }

    public function existsForUser(int $userId, int $tenantId): bool
    {
        return $this->database->fetch(
            'SELECT 1 AS found FROM tenant_users WHERE user_id = :user_id AND tenant_id = :tenant_id LIMIT 1',
            ['user_id' => $userId, 'tenant_id' => $tenantId]
        ) !== null;
    }
}
