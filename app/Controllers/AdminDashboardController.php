<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Migrator;
use App\Core\View;
use App\Database\Database;
use App\Repositories\UserRepository;

class AdminDashboardController
{
    public function index(): void
    {
        $pendingMigrationNames = [];
        try {
            $pendingMigrationNames = (new Migrator(Database::shared(), dirname(__DIR__, 2) . '/database/migrations'))->pending();
        } catch (\Throwable $exception) {
            $pendingMigrationNames = [];
        }

        View::render('admin/dashboard', [
            'title' => 'Painel | Admin',
            'user' => Auth::user(),
            'tenant' => Auth::tenant(),
            'userCount' => (new UserRepository())->count(Auth::tenantId()),
            'pendingMigrationNames' => $pendingMigrationNames,
            'pendingCount' => count($pendingMigrationNames),
        ]);
    }
}
