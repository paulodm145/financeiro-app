<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\InstallState;
use App\Core\View;
use App\Http\Flash;
use App\Http\ListQuery;
use App\Http\Redirect;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Repositories\UserRepository;
use App\Services\User\UserService;
use App\Validation\ValidationException;

class AdminUserController
{
    private UserService $users;

    public function __construct()
    {
        $this->users = new UserService(null, Auth::tenantId(), null, Auth::tenant()['role'] ?? null);
    }

    public function index(): void
    {
        $list = ListQuery::fromRequest(UserRepository::SORTABLE, 'name');
        $data = ['page' => $this->users->list($list), 'list' => $list];
        if ($list->isPartial()) {
            View::render('admin/partials/users-table', $data);
            return;
        }
        View::render('admin/users', $data + $this->shell('Usuários | Admin'));
    }

    public function create(): void
    {
        View::render('admin/user-form', [
            'adminUser' => ['uuid' => null, 'name' => '', 'email' => ''],
            'isNew' => true,
        ] + $this->shell('Novo usuário | Admin'));
    }

    public function store(): void
    {
        $data = StoreUserRequest::validate();
        $result = $this->users->create($data);
        if (!$result->isOk()) {
            throw ValidationException::withMessages(['email' => $result->message()], $data, '/admin/users/create');
        }
        Flash::success('Usuário adicionado à conta.');
        Redirect::to('/admin/users');
    }

    public function edit(string $userUuid): void
    {
        $user = $this->users->find($userUuid);
        if ($user === null) {
            ErrorPage::notFound();
            return;
        }
        View::render('admin/user-form', ['adminUser' => $user, 'isNew' => false] + $this->shell('Editar usuário | Admin'));
    }

    public function update(string $userUuid): void
    {
        $request = new UpdateUserRequest($userUuid);
        $result = $this->users->update($userUuid, $request->validated());
        if ($result->code() === 'not_found') {
            ErrorPage::notFound();
            return;
        }
        if (!$result->isOk()) {
            Flash::error((string) $result->message());
            Redirect::to($request->redirectTo());
            return;
        }
        Flash::success('Usuário atualizado.');
        Redirect::to('/admin/users');
    }

    public function delete(string $userUuid): void
    {
        $result = $this->users->delete($userUuid, (array) Auth::user());
        if ($result->code() === 'not_found') {
            ErrorPage::notFound();
            return;
        }
        if (!$result->isOk()) {
            Flash::error((string) $result->message());
            Redirect::to('/admin/users/' . $userUuid . '/edit');
            return;
        }
        Flash::success('Usuário removido desta conta.');
        Redirect::to('/admin/users');
    }

    private function shell(string $title): array
    {
        return [
            'title' => $title,
            'user' => Auth::user(),
            'tenant' => Auth::tenant(),
            'pendingCount' => (new InstallState(dirname(__DIR__, 2)))->pendingCount(),
        ];
    }
}
