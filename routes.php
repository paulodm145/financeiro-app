<?php

declare(strict_types=1);

use App\Controllers\AdminAuthController;
use App\Controllers\AdminDesignSystemController;
use App\Controllers\Api\V1\AuthController as ApiAuthController;
use App\Controllers\Api\V1\StatusController as ApiStatusController;
use App\Controllers\Api\V1\UserController as ApiUserController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminFinanceCatalogController;
use App\Controllers\AdminFinancialTransactionController;
use App\Controllers\AdminCreditCardInvoiceController;
use App\Controllers\AdminBankImportController;
use App\Controllers\AdminReconciliationController;
use App\Controllers\AdminFinanceReportController;
use App\Controllers\AdminInvestmentController;
use App\Controllers\AdminAiController;
use App\Controllers\AdminPasswordResetController;
use App\Controllers\AdminSettingController;
use App\Controllers\AdminTenantController;
use App\Controllers\AdminUpdateController;
use App\Controllers\AdminUserController;
use App\Controllers\ErrorController;
use App\Controllers\HomeController;
use App\Core\Middleware\Api\Authenticate as ApiAuthenticate;
use App\Core\Middleware\RequireAuth;
use App\Core\Middleware\RequireTenant;
use App\Core\Middleware\RequireTenantAdmin;
use App\Core\Middleware\RequireAuthJson;
use App\Core\Middleware\RequireDevelopment;
use App\Core\Middleware\VerifyCsrfToken;
use App\Core\Router;

return function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
    // Alvo do ErrorDocument 403 do .htaccess — ver App\Controllers\ErrorController.
    $router->get('/erro-acesso-negado', [ErrorController::class, 'forbidden']);

    $router->get('/admin/login', [AdminAuthController::class, 'loginForm']);
    $router->post('/admin/login', [AdminAuthController::class, 'login'], [VerifyCsrfToken::class]);
    $router->post('/admin/logout', [AdminAuthController::class, 'logout'], [VerifyCsrfToken::class]);
    $router->get('/admin/esqueci-senha', [AdminPasswordResetController::class, 'forgotForm']);
    $router->post('/admin/esqueci-senha', [AdminPasswordResetController::class, 'forgotSubmit'], [VerifyCsrfToken::class]);
    $router->get('/admin/redefinir-senha/{token}', [AdminPasswordResetController::class, 'resetForm']);
    $router->post('/admin/redefinir-senha/{token}', [AdminPasswordResetController::class, 'resetSubmit'], [VerifyCsrfToken::class]);
    $router->get('/admin', [AdminDashboardController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/cadastros', [AdminFinanceCatalogController::class, 'index'], [RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/cadastros', [AdminFinanceCatalogController::class, 'store'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->get('/admin/lancamentos', [AdminFinancialTransactionController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/lancamentos', [AdminFinancialTransactionController::class, 'store'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/lancamentos/{uuid}/edit', [AdminFinancialTransactionController::class, 'edit'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/lancamentos/{uuid}/confirm', [AdminFinancialTransactionController::class, 'confirm'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/lancamentos/{uuid}/cancel', [AdminFinancialTransactionController::class, 'cancel'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/faturas-pdf', [\App\Controllers\AdminInvoiceDocumentController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/faturas-pdf', [\App\Controllers\AdminInvoiceDocumentController::class, 'upload'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/faturas-pdf/{uuid}', [\App\Controllers\AdminInvoiceDocumentController::class, 'show'], [RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/faturas-pdf/{uuid}/download', [\App\Controllers\AdminInvoiceDocumentController::class, 'download'], [RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/faturas', [AdminCreditCardInvoiceController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/faturas/{uuid}/close', [AdminCreditCardInvoiceController::class, 'close'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/faturas/{uuid}/pay', [AdminCreditCardInvoiceController::class, 'pay'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/importacoes', [AdminBankImportController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/importacoes/preview', [AdminBankImportController::class, 'preview'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/importacoes/{uuid}', [AdminBankImportController::class, 'show'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/importacoes/{uuid}/confirm', [AdminBankImportController::class, 'confirm'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/conciliacao', [AdminReconciliationController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/relatorios', [AdminFinanceReportController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/investimentos', [AdminInvestmentController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/investimentos/ativos', [AdminInvestmentController::class, 'createAsset'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/investimentos/posicoes', [AdminInvestmentController::class, 'createPosition'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/investimentos/{uuid}/avaliar', [AdminInvestmentController::class, 'updatePosition'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/ia', [AdminAiController::class, 'index'], [RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/ia/configuracao', [AdminAiController::class, 'saveSettings'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/ia/testar', [AdminAiController::class, 'testConnection'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/ia/transacoes/{uuid}/sugerir', [AdminAiController::class, 'suggest'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/ia/sugestoes/{uuid}/aplicar', [AdminAiController::class, 'apply'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/ia/sugestoes/{uuid}/rejeitar', [AdminAiController::class, 'reject'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->post('/admin/conciliacao/{uuid}/review', [AdminReconciliationController::class, 'review'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class]);
    $router->get('/admin/tenants', [AdminTenantController::class, 'index'], [RequireAuth::class]);
    $router->post('/admin/tenants', [AdminTenantController::class, 'store'], [VerifyCsrfToken::class, RequireAuth::class]);
    $router->post('/admin/tenants/{tenantUuid}/switch', [AdminTenantController::class, 'changeActive'], [VerifyCsrfToken::class, RequireAuth::class]);
    $router->get('/admin/users', [AdminUserController::class, 'index'], [RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->get('/admin/users/create', [AdminUserController::class, 'create'], [RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/users', [AdminUserController::class, 'store'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->get('/admin/users/{userUuid}/edit', [AdminUserController::class, 'edit'], [RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/users/{userUuid}/edit', [AdminUserController::class, 'update'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/users/{userUuid}/delete', [AdminUserController::class, 'delete'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->get('/admin/settings', [AdminSettingController::class, 'edit'], [RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->post('/admin/settings', [AdminSettingController::class, 'update'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    $router->get('/admin/atualizar', [AdminUpdateController::class, 'show'], [RequireAuth::class, RequireTenant::class, RequireTenantAdmin::class]);
    // Chamada so via fetch() pelo polling de public/assets/js/migrate-progress.js:
    // RequireAuthJson devolve 401 JSON ("sessao expirou, faca login") em vez do
    // redirect HTML do RequireAuth, e vem antes do CSRF porque sessao expirada
    // tambem nao tem token.
    $router->post('/admin/atualizar/run', [AdminUpdateController::class, 'run'], [RequireAuthJson::class, RequireTenant::class, RequireTenantAdmin::class, VerifyCsrfToken::class]);

    // Design system: vitrine viva dos componentes, so fora de producao (APP_ENV != production).
    $router->get('/admin/design-system', [AdminDesignSystemController::class, 'show'], [RequireAuth::class, RequireTenant::class, RequireDevelopment::class]);
    $router->post('/admin/design-system/example', [AdminDesignSystemController::class, 'submitExample'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireDevelopment::class]);
    $router->post('/admin/design-system/classic', [AdminDesignSystemController::class, 'submitClassic'], [VerifyCsrfToken::class, RequireAuth::class, RequireTenant::class, RequireDevelopment::class]);

    // ---------------------------------------------------------------------
    // API REST (docs/api.md). Tudo sob /api: sem sessao, sem CSRF de sessao,
    // sempre JSON. A versao vai no caminho e e opcional: uma v2 e outro group()
    // ao lado deste, sem mexer na v1. Controllers em App\Controllers\Api\V1.
    // Rotas que exigem login ficam no grupo do ApiAuthenticate (JWT Bearer,
    // docs/adr/0001-autenticacao-jwt.md). Unico cookie: o refresh token do
    // cliente web, so em /api/v1/auth.
    // ---------------------------------------------------------------------
    $router->group('/api/v1', function (Router $api): void {
        $api->get('/status', [ApiStatusController::class, 'show']);

        $api->post('/auth/login', [ApiAuthController::class, 'login']);
        $api->post('/auth/refresh', [ApiAuthController::class, 'refresh']);

        $api->group('', function (Router $auth): void {
            $auth->post('/auth/logout', [ApiAuthController::class, 'logout']);
            $auth->post('/auth/logout-all', [ApiAuthController::class, 'logoutAll']);

            $auth->get('/users', [ApiUserController::class, 'index']);
            $auth->post('/users', [ApiUserController::class, 'store']);
            $auth->get('/users/{userUuid}', [ApiUserController::class, 'show']);
            $auth->match(['PUT', 'PATCH'], '/users/{userUuid}', [ApiUserController::class, 'update']);
            $auth->delete('/users/{userUuid}', [ApiUserController::class, 'destroy']);
        }, [ApiAuthenticate::class]);
    });
};
