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
    private ?int $tenantId;

    public function __construct(?UserRepository $users = null, ?int $tenantId = null, ?TenantRepository $tenants = null)
    {
        $this->users = $users ?? new UserRepository();
        $this->tenants = $tenants ?? new TenantRepository();
        $this->tenantId = $tenantId;
    }

    public function list(ListQuery $list): Page
    {
        return $this->users->paginate($list, $this->tenantId);
    }

    public function find(string $uuid): ?array
    {
        $user = $this->users->findByUuid($uuid, $this->tenantId);
        return $user === null ? null : $this->publicFields($user);
    }

    public function create(array $data): ServiceResult
    {
        if ($this->tenantId === null) {
            return ServiceResult::fail('tenant_required', 'É necessário selecionar uma conta.');
        }
        if ($this->users->findByEmail($data['email']) !== null) {
            return ServiceResult::fail('email_taken', 'Este e-mail já está em uso.');
        }

        Database::shared()->transaction(function () use ($data): void {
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
        $user = $this->users->findByUuid($uuid, $this->tenantId);
        if ($user === null) {
            return ServiceResult::fail('not_found');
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
        $user = $this->users->findByUuid($uuid, $this->tenantId);
        if ($user === null) {
            return ServiceResult::fail('not_found');
        }
        if (($actor['uuid'] ?? null) === $uuid) {
            return ServiceResult::fail('cannot_delete_self', 'Você não pode excluir o próprio usuário.');
        }

        // Remove apenas o vínculo deste tenant; a identidade global permanece
        // disponível se o usuário participar de outras contas.
        if ($this->tenantId !== null) {
            Database::shared()->execute(
                'DELETE FROM tenant_users WHERE tenant_id = :tenant_id AND user_id = :user_id',
                ['tenant_id' => $this->tenantId, 'user_id' => $user['id']]
            );
        } else {
            $this->users->delete((int) $user['id']);
        }

        return ServiceResult::ok();
    }

    private function publicFields(array $user): array
    {
        return array_intersect_key($user, array_flip(['uuid', 'name', 'email', 'created_at']));
    }
}
