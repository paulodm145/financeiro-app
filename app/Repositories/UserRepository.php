<?php

namespace App\Repositories;

use App\Database\Page;
use App\Http\ListQuery;
use App\Models\User;

class UserRepository extends Repository
{
    public const SORTABLE = ['name' => 'name', 'email' => 'email', 'created' => 'created_at'];
    private const TOKEN_COLUMNS = ['id', 'uuid', 'name', 'email', 'token_version'];

    protected string $model = User::class;

    public function findByEmail(string $email): ?array
    {
        return $this->query()
            ->select('id', 'uuid', 'name', 'email', 'password')
            ->whereRaw($this->database->dialect()->lowerEquals('email', 'email'), ['email' => $email])
            ->first()?->toArray();
    }

    public function findByUuid(string $uuid, ?int $tenantId = null): ?array
    {
        $query = $this->query()->select('id', 'uuid', 'name', 'email')->where('uuid', $uuid);
        $this->scopeTenant($query, $tenantId);
        return $query->first()?->toArray();
    }

    public function all(): array
    {
        return $this->query()->select('id', 'uuid', 'name', 'email', 'created_at')->orderBy('name')->toArray();
    }

    public function paginate(ListQuery $list, ?int $tenantId = null): Page
    {
        $query = $this->query()->select('uuid', 'name', 'email', 'created_at');
        $this->scopeTenant($query, $tenantId);

        if ($list->search() !== '') {
            $like = $this->database->dialect()->like();
            $query->whereRaw(
                'name ' . $like . ' :q_name OR email ' . $like . ' :q_email',
                ['q_name' => '%' . $list->search() . '%', 'q_email' => '%' . $list->search() . '%']
            );
        }

        return $query->paginate($list, 'id ASC')->map(static fn (User $user): array => $user->toArray());
    }

    public function count(?int $tenantId = null): int
    {
        $query = $this->query();
        $this->scopeTenant($query, $tenantId);
        return $query->count();
    }

    public function find(int $id, ?int $tenantId = null): ?array
    {
        $query = $this->query()->select('id', 'uuid', 'name', 'email')->where('id', $id);
        $this->scopeTenant($query, $tenantId);
        return $query->first()?->toArray();
    }

    public function create(array $data): void
    {
        $this->query()->create([
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
        ]);
    }

    public function update(int $id, array $data): void
    {
        $values = ['name' => trim($data['name']), 'email' => trim($data['email']), 'updated_at' => gmdate('Y-m-d H:i:s')];

        if (trim((string) ($data['password'] ?? '')) === '') {
            $this->query()->where('id', $id)->update($values);
            return;
        }

        $values['password'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        $this->query()->where('id', $id)->increment('token_version', 1, $values);
    }

    public function delete(int $id): void
    {
        $this->query()->where('id', $id)->delete();
    }

    public function updatePassword(int $id, string $plainPassword): void
    {
        $this->query()->where('id', $id)->increment('token_version', 1, [
            'password' => password_hash($plainPassword, PASSWORD_DEFAULT),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function findForTokenByUuid(string $uuid): ?array
    {
        return $this->query()->select(...self::TOKEN_COLUMNS)->where('uuid', $uuid)->first()?->toArray();
    }

    public function findForTokenById(int $id): ?array
    {
        return $this->query()->select(...self::TOKEN_COLUMNS)->where('id', $id)->first()?->toArray();
    }

    public function incrementTokenVersion(int $id): void
    {
        $this->query()->where('id', $id)->increment('token_version', 1, ['updated_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function verifyPassword(string $plain, array $user): bool
    {
        $hash = (string) ($user['password'] ?? '');
        if ($hash === '') {
            return false;
        }
        if (password_verify($plain, $hash)) {
            return true;
        }
        if (strlen($hash) === 32 && hash_equals($hash, md5($plain))) {
            $this->query()->where('id', (int) $user['id'])->update([
                'password' => password_hash($plain, PASSWORD_DEFAULT),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            return true;
        }
        return false;
    }

    public function deleteByEmail(string $email): void
    {
        $this->query()->where('email', $email)->delete();
    }

    private function scopeTenant(\App\Core\QueryBuilder $query, ?int $tenantId): void
    {
        if ($tenantId !== null) {
            $query->whereRaw(
                'id IN (SELECT user_id FROM tenant_users WHERE tenant_id = :tenant_id)',
                ['tenant_id' => $tenantId]
            );
        }
    }
}
