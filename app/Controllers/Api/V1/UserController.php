<?php

namespace App\Controllers\Api\V1;

use App\Core\Middleware\Api\Authenticate;
use App\Http\Api\ApiRequest;
use App\Http\Api\ApiResponse;
use App\Http\FormRequest;
use App\Http\ListQuery;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Repositories\TenantRepository;
use App\Repositories\UserRepository;
use App\Services\User\UserService;

class UserController
{
    public const STATUS_BY_CODE = [
        'email_taken' => 409,
        'cannot_delete_self' => 422,
        'tenant_required' => 403,
        'forbidden' => 403,
        'owner_protected' => 422,
        'shared_identity' => 409,
    ];

    protected UserService $users;

    public function __construct()
    {
        $apiUser = Authenticate::user() ?? [];
        $tenant = isset($apiUser['uuid'])
            ? (new TenantRepository())->findForUserByUuid((string) $apiUser['uuid'])
            : null;
        $this->users = new UserService(
            null,
            $tenant === null ? null : (int) $tenant['id'],
            null,
            $tenant['role'] ?? null
        );
    }

    public function index(): void
    {
        $list = ListQuery::fromRequest(UserRepository::SORTABLE, 'name');
        ApiResponse::paginated($this->users->list($list), $list);
    }

    public function show(string $userUuid): void
    {
        $user = $this->users->find($userUuid);
        if ($user === null) {
            ApiResponse::error('not_found', 404);
            return;
        }
        ApiResponse::ok($user);
    }

    public function store(): void
    {
        $result = $this->users->create($this->storeRequest()->validated($this->input()));
        if (!$result->isOk()) {
            ApiResponse::fromResult($result, self::STATUS_BY_CODE);
            return;
        }
        ApiResponse::created($result->data(), '/api/v1/users/' . $result->data()['uuid']);
    }

    public function update(string $userUuid): void
    {
        $input = $this->input();
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'PATCH') {
            $current = $this->users->find($userUuid);
            if ($current === null) {
                ApiResponse::error('not_found', 404);
                return;
            }
            $input += ['name' => $current['name'], 'email' => $current['email']];
        }
        $result = $this->users->update($userUuid, $this->updateRequest($userUuid)->validated($input));
        ApiResponse::fromResult($result, self::STATUS_BY_CODE);
    }

    public function destroy(string $userUuid): void
    {
        $result = $this->users->delete($userUuid, Authenticate::user() ?? []);
        if (!$result->isOk()) {
            ApiResponse::fromResult($result, self::STATUS_BY_CODE);
            return;
        }
        ApiResponse::noContent();
    }

    protected function input(): array
    {
        return ApiRequest::json();
    }

    protected function storeRequest(): FormRequest
    {
        return new StoreUserRequest();
    }

    protected function updateRequest(string $userUuid): FormRequest
    {
        return new UpdateUserRequest($userUuid);
    }
}
