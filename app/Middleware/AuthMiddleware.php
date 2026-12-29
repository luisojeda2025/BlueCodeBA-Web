<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Services\SecurityService;

class AuthMiddleware
{
    public static function requireAuth(): array
    {
        SecurityService::startSecureSession();
        if (empty($_SESSION['user_id'])) {
            header('Location: /admin/login');
            exit;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, full_name, email, role_label, is_super_admin, is_active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user || (int) $user['is_active'] !== 1 || ($user['role_label'] === 'Cliente' && (int) $user['is_super_admin'] !== 1)) {
            unset($_SESSION['user_id'], $_SESSION['is_super_admin']);
            header('Location: /ingresar');
            exit;
        }
        return $user;
    }

    public static function can(int $userId, string $moduleSlug, string $action = 'view'): bool
    {
        $pdo = Database::getInstance();
        $stmtUser = $pdo->prepare('SELECT is_super_admin FROM users WHERE id = ? LIMIT 1');
        $stmtUser->execute([$userId]);
        $u = $stmtUser->fetch();
        if ($u && (int) $u['is_super_admin'] === 1) {
            return true;
        }

        $allowedCols = ['view' => 'can_view', 'create' => 'can_create', 'edit' => 'can_edit', 'delete' => 'can_delete', 'export' => 'can_export'];
        $col = $allowedCols[$action] ?? 'can_view';

        $sql = "SELECT up.{$col}
                FROM user_permissions up
                INNER JOIN modules m ON m.id = up.module_id
                WHERE up.user_id = ? AND m.slug = ?
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $moduleSlug]);
        $val = $stmt->fetchColumn();
        return (int) $val === 1;
    }

    public static function requirePermission(string $moduleSlug, string $action = 'view'): array
    {
        $user = self::requireAuth();
        if (!self::can((int) $user['id'], $moduleSlug, $action)) {
            http_response_code(403);
            echo '<div style="font-family:sans-serif;padding:40px;text-align:center;background:#060D1A;color:#fff;min-height:100vh;">'
               . '<h1 style="color:#38BDF8;">Acceso Denegado (RBAC)</h1>'
               . '<p>No tenés permisos asignados para el módulo <strong>' . SecurityService::e($moduleSlug) . '</strong> (' . SecurityService::e($action) . ').</p>'
               . '<a href="/admin" style="color:#0099CC;">Volver al Dashboard</a></div>';
            exit;
        }
        return $user;
    }
}
