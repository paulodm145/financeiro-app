<?php

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\Router;

final class RequireTenantAdmin implements MiddlewareInterface
{
    public function handle(array $routeParams): ?string
    {
        $tenant = Auth::tenant();
        if ($tenant === null || !in_array($tenant['role'] ?? '', ['owner', 'admin'], true)) {
            ErrorPage::forbidden();
            return Router::HALT;
        }
        return null;
    }
}
