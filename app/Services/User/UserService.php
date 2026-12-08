<?php

namespace App\Services\User;

use App\Database\Database;
use App\Database\Page;
use App\Http\ListQuery;
use App\Repositories\TenantRepository;
use App\Repositories\UserRepository;
use App\Services\ServiceResult;
use RuntimeException;

final class UserService
{
    private UserRepository $users;
    private TenantRepository $tenants;
    private Database $database;
    private ?int $tenantId;
    private ?string $tenantRole;

    public function __construct(
        ?UserRepository $users = null,
        ?int $tenantId = null,
        ?TenantRepository $tenants = null,
        ?string $tenantRole = null
    ) {
        $this->database = $users?->database() ?? $tenants?->database() ?? Database::shared();
        $this->users = $users ?? new UserRepository($this->database);
        $this->tenants = $tenants ?? new TenantRepository($this->database);
        $this->tenantId = $tenantId;
        $this->tenantRole = $tenantRole;
    }

    public function list(ListQuery $list): Page
    {
        if ($this->tenantId === null) {
            return new Page([], 0, 1, $list->perPage());
        }
        return $this->users->paginate($list, $this->tenantId);
    }

    public function find(string $uuid): ?array
    {
        if ($this->tenantId === null) {
            return null;
        }
        $user = $this->users->findByUuid($uuid, $this->tenantId);
        return $user === null ? null : $this->publicFields($user);
    }

    public function create(array $data): ServiceResult
    {
        if ($this->tenantId === null) {
            return ServiceResult::fail('tenant_required', 'É necessário selecionar uma conta.');
        }
        if (!$this->canManageMembers()) {
            return ServiceResult::fail('forbidden', 'Você não tem permissão para gerenciar membros.');
        }
        if ($this->users->findByEmail($data['email']) !== null) {
            return ServiceResult::fail('email_taken', 'Este e-mail já está em uso.');
        }

        $this->database->transaction(function () use ($data): void {
            $this->users->create($data);
            $created = $this->users->findByEmail($data['email']);
            if ($created === null) {
                throw new RuntimeException('Usuário não encontrado após a criação.');
            }
            $this->tenants->addMember($this->tenantId, (int) $created['id'], 'member');
        });

        $created = $this->users->findByEmail($data['email']);
        return ServiceResult::ok($this->find((string) $created['uuid']));
    }

    public function update(string $uuid, array $data): ServiceResult
    {
        if (!$this->canManageMembers()) {
            return ServiceResult::fail('forbidden', 'Você não tem permissão para gerenciar membros.');
        }

        $user = $this->users->findByUuid($uuid, $this->tenantId);
        if ($user === null) {
            return ServiceResult::fail('not_found');
        }

        $targetRole = $this->tenants->roleForMember($this->tenantId, (int) $user['id']);
        if ($targetRole === 'owner' && $this->tenantRole !== 'owner') {
            return ServiceResult::fail('owner_protected', 'Somente o proprietário pode alterar os dados do proprietário.');
        }
        if ($targetRole === 'admin' && $this->tenantRole !== 'owner') {
            return ServiceResult::fail('forbidden', 'Somente o proprietário pode alterar outro administrador.');
        }
        if ($this->tenants->countMemberships((int) $user['id']) > 1) {
            return ServiceResult::fail('shared_identity', 'Este usuário participa de outras contas. Alterar seus dados afetaria todas elas.');
        }

        $owner = $this->users->findByEmail($data['email']);
        if ($owner !== null && (int) $owner['id'] !== (int) $user['id']) {
            return ServiceResult::fail('email_taken', 'Este e-mail já está em uso.');
        }

        $this->users->update((int) $user['id'], $data);
        return ServiceResult::ok($this->find($uuid));
    }

    public function delete(string $uuid, array $actor): ServiceResult
    {
        if (!$this->canManageMembers()) {
            return ServiceResult::fail('forbidden', 'Você não tem permissão para gerenciar membros.');
        }

        $user = $this->users->findByUuid($uuid, $this->tenantId);
        if ($user === null) {
            return ServiceResult::fail('not_found');
        }
        if (($actor['uuid'] ?? null) === $uuid) {
            return ServiceResult::fail('cannot_delete_self', 'Você não pode excluir o próprio usuário.');
        }

        $targetRole = $this->tenants->roleForMember($this->tenantId, (int) $user['id']);
        if ($targetRole === 'owner') {
            return ServiceResult::fail('owner_protected', 'O proprietário não pode ser removido da conta.');
        }
        if ($targetRole === 'admin' && $this->tenantRole !== 'owner') {
            return ServiceResult::fail('forbidden', 'Somente o proprietário pode remover outro administrador.');
        }

        $this->database->transaction(function () use ($user): void {
            $this->databaseDeleteMembership((int) $user['id']);
            if ($this->tenants->countMemberships((int) $user['id']) === 0) {
                $this->users->delete((int) $user['id']);
            }
        });

        return ServiceResult::ok();
    }

    private function databaseDeleteMembership(int $userId): void
    {
        $this->database->execute(
            'DELETE FROM tenant_users WHERE tenant_id = :tenant_id AND user_id = :user_id',
            ['tenant_id' => $this->tenantId, 'user_id' => $userId]
        );
    }

    private function canManageMembers(): bool
    {
        return $this->tenantId !== null && in_array($this->tenantRole, ['owner', 'admin'], true);
    }

    private function publicFields(array $user): array
    {
        return array_intersect_key($user, array_flip(['uuid', 'name', 'email', 'created_at']));
    }
}
