<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\InstallState;
use App\Core\View;
use App\Http\Flash;
use App\Http\Redirect;
use App\Services\Tenant\TenantService;

final class AdminTenantController
{
    private TenantService $tenants;

    public function __construct()
    {
        $this->tenants = new TenantService();
    }

    public function index(): void
    {
        $user = Auth::user();
        View::render('admin/tenants', [
            'title' => 'Minhas contas | Financeiro',
            'user' => $user,
            'tenant' => Auth::tenant(),
            'tenants' => $this->tenants->listForUser((int) $user['id']),
            'pendingCount' => (new InstallState(dirname(__DIR__, 2)))->pendingCount(),
        ]);
    }

    public function store(): void
    {
        $user = Auth::user();
        try {
            $tenant = $this->tenants->createForOwner((string) ($_POST['name'] ?? ''), (int) $user['id']);
        } catch (\InvalidArgumentException $exception) {
            Flash::error($exception->getMessage());
            Redirect::to('/admin/tenants');
            return;
        }

        Auth::setTenant($tenant);
        Flash::success('Conta criada. Você já está usando a nova conta.');
        Redirect::to('/admin');
    }

    public function changeActive(string $tenantUuid): void
    {
        $user = Auth::user();
        $tenant = $this->tenants->findForUserByUuid((int) $user['id'], $tenantUuid);
        if ($tenant === null) {
            ErrorPage::notFound();
            return;
        }

        Auth::setTenant($tenant);
        Redirect::to('/admin');
    }
}
