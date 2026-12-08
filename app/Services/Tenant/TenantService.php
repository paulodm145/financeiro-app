<?php

namespace App\Services\Tenant;

use App\Database\Database;
use App\Repositories\TenantRepository;
use InvalidArgumentException;

final class TenantService
{
    private TenantRepository $tenants;
    private Database $database;

    public function __construct(?TenantRepository $tenants = null)
    {
        $this->tenants = $tenants ?? new TenantRepository();
        $this->database = $this->tenants->database();
    }

    public function listForUser(int $userId): array
    {
        return $this->tenants->allForUser($userId);
    }

    /** Cria uma conta e associa o usuário atual como owner, atomicamente. */
    public function createForOwner(string $name, int $userId): array
    {
        $name = trim($name);
        if ($name === '' || preg_match('/^.{1,160}$/us', $name) !== 1) {
            throw new InvalidArgumentException('O nome da conta deve ter entre 1 e 160 caracteres.');
        }

        return $this->database->transaction(
            fn (): array => $this->tenants->createForOwner($name, $userId)
        );
    }

    /** Retorna a conta somente se o usuário informado for membro dela. */
    public function findForUserByUuid(int $userId, string $tenantUuid): ?array
    {
        $user = (new \App\Repositories\UserRepository($this->database))->find($userId);
        if ($user === null) {
            return null;
        }

        return $this->tenants->findForUserByUuid((string) $user['uuid'], $tenantUuid);
    }
}
