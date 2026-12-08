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

    public function findForUser(int $userId, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT t.id, t.uuid, t.name, tu.role
                FROM tenants t
                INNER JOIN tenant_users tu ON tu.tenant_id = t.id
                WHERE tu.user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($tenantId !== null) {
            $sql .= ' AND t.id = :tenant_id LIMIT 1';
            $params['tenant_id'] = $tenantId;
        } else {
            $sql .= " ORDER BY CASE tu.role WHEN 'owner' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END, t.id ASC LIMIT 1";
        }
        return $this->database->fetch($sql, $params);
    }

    public function findForUserByUuid(string $userUuid, ?string $tenantUuid = null): ?array
    {
        $sql = 'SELECT t.id, t.uuid, t.name, tu.role
                FROM tenants t
                INNER JOIN tenant_users tu ON tu.tenant_id = t.id
                INNER JOIN users u ON u.id = tu.user_id
                WHERE u.uuid = :user_uuid';
        $params = ['user_uuid' => $userUuid];

        if ($tenantUuid !== null) {
            $sql .= ' AND t.uuid = :tenant_uuid LIMIT 1';
            $params['tenant_uuid'] = $tenantUuid;
        } else {
            $sql .= " ORDER BY CASE tu.role WHEN 'owner' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END, t.id ASC LIMIT 1";
        }
        return $this->database->fetch($sql, $params);
    }

    public function findForUserByIdAndTenantUuid(int $userId, string $tenantUuid): ?array
    {
        return $this->database->fetch(
            'SELECT t.id, t.uuid, t.name, tu.role
             FROM tenants t
             INNER JOIN tenant_users tu ON tu.tenant_id = t.id
             WHERE tu.user_id = :user_id AND t.uuid = :tenant_uuid
             LIMIT 1',
            ['user_id' => $userId, 'tenant_uuid' => $tenantUuid]
        );
    }

    public function allForUser(int $userId): array
    {
        return $this->database->fetchAll(
            'SELECT t.id, t.uuid, t.name, tu.role
             FROM tenants t
             INNER JOIN tenant_users tu ON tu.tenant_id = t.id
             WHERE tu.user_id = :user_id
             ORDER BY t.name ASC, t.id ASC',
            ['user_id' => $userId]
        );
    }

    public function findFirst(): ?array
    {
        return $this->database->fetch('SELECT id, uuid, name FROM tenants ORDER BY id ASC LIMIT 1');
    }

    public function roleForMember(int $tenantId, int $userId): ?string
    {
        $row = $this->database->fetch(
            'SELECT role FROM tenant_users WHERE tenant_id = :tenant_id AND user_id = :user_id LIMIT 1',
            ['tenant_id' => $tenantId, 'user_id' => $userId]
        );
        return $row === null ? null : (string) $row['role'];
    }

    public function countMemberships(int $userId): int
    {
        $row = $this->database->fetch(
            'SELECT COUNT(*) AS aggregate FROM tenant_users WHERE user_id = :user_id',
            ['user_id' => $userId]
        );
        return (int) ($row['aggregate'] ?? 0);
    }
}
