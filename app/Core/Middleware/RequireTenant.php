<?php

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Repositories\TenantRepository;

/**
 * Resolve e valida o tenant ativo em toda rota administrativa autenticada.
 * O tenant guardado na sessão nunca é confiado sem conferir a associação no banco.
 */
final class RequireTenant implements MiddlewareInterface
{
    public function handle(array $routeParams): ?string
    {
        $user = Auth::user();

        if ($user === null) {
            return '/admin/login';
        }

        $selected = Auth::tenant();
        $tenantId = isset($selected['id']) ? (int) $selected['id'] : null;
        $tenant = (new TenantRepository())->findForUser((int) $user['id'], $tenantId);

        if ($tenant === null && $tenantId !== null) {
            $tenant = (new TenantRepository())->findForUser((int) $user['id']);
        }

        if ($tenant === null) {
            Auth::clearTenant();

            return '/admin/login';
        }

        Auth::setTenant($tenant);

        return null;
    }
}
