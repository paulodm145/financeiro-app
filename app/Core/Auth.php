<?php

namespace App\Core;

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function check(): bool
    {
        self::start();
        return isset($_SESSION['user']);
    }

    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function login(array $user): void
    {
        self::start();
        $_SESSION['user'] = [
            'id' => $user['id'],
            'uuid' => $user['uuid'] ?? null,
            'name' => $user['name'],
            'email' => $user['email'],
            'is_admin' => (bool) ($user['is_admin'] ?? true),
        ];
        unset($_SESSION['tenant']);
    }

    public static function tenant(): ?array
    {
        self::start();
        return $_SESSION['tenant'] ?? null;
    }

    public static function tenantId(): ?int
    {
        $tenant = self::tenant();
        return isset($tenant['id']) ? (int) $tenant['id'] : null;
    }

    public static function setTenant(array $tenant): void
    {
        self::start();
        $_SESSION['tenant'] = [
            'id' => (int) $tenant['id'],
            'uuid' => (string) $tenant['uuid'],
            'name' => (string) $tenant['name'],
            'role' => (string) $tenant['role'],
        ];
    }

    public static function clearTenant(): void
    {
        self::start();
        unset($_SESSION['tenant']);
    }

    public static function logout(): void
    {
        self::start();
        unset($_SESSION['user'], $_SESSION['tenant']);
        session_regenerate_id(true);
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
