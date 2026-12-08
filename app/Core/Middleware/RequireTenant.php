<?php

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\Router;
use App\Repositories\TenantRepository;

final class RequireTenant implements MiddlewareInterface
{
    public function handle(array $routeParams): ?string
    {
        $user = Auth::user();
        if ($user === null) {
            return '/admin/login';
        }

        $repository = new TenantRepository();
        $selected = Auth::tenant();
        $tenantId = isset($selected['id']) ? (int) $selected['id'] : null;
        $tenant = $repository->findForUser((int) $user['id'], $tenantId);

        if ($tenant === null && $tenantId !== null) {
            $tenant = $repository->findForUser((int) $user['id']);
        }

        if ($tenant === null) {
            Auth::clearTenant();
            ErrorPage::forbidden();
            return Router::HALT;
        }

        Auth::setTenant($tenant);
        return null;
    }
}
