<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\InstallState;
use App\Core\View;
use App\Database\Database;
use App\Http\Flash;
use App\Http\Redirect;
use App\Repositories\TenantRepository;

final class AdminTenantController
{
    private TenantRepository $tenants;

    public function __construct()
    {
        $this->tenants = new TenantRepository();
    }

    public function index(): void
    {
        $user = Auth::user();
        View::render('admin/tenants', [
            'title' => 'Minhas contas | Financeiro',
            'user' => $user,
            'tenant' => Auth::tenant(),
            'tenants' => $this->tenants->allForUser((int) $user['id']),
            'pendingCount' => (new InstallState(dirname(__DIR__, 2)))->pendingCount(),
        ]);
    }

    public function store(): void
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || preg_match('/^.{1,160}$/us', $name) !== 1) {
            Flash::error('Informe um nome de conta com até 160 caracteres.');
            Redirect::to('/admin/tenants');
            return;
        }

        $user = Auth::user();
        $tenant = Database::shared()->transaction(
            fn (): array => $this->tenants->createForOwner($name, (int) $user['id'])
        );
        Auth::setTenant($tenant);
        Flash::success('Conta criada. Você já está usando a nova conta.');
        Redirect::to('/admin');
    }

    public function changeActive(string $tenantUuid): void
    {
        $user = Auth::user();
        $tenant = $this->tenants->findForUserByUuid((string) $user['uuid'], $tenantUuid);
        if ($tenant === null) {
            ErrorPage::notFound();
            return;
        }

        Auth::setTenant($tenant);
        Redirect::to('/admin');
    }
}
