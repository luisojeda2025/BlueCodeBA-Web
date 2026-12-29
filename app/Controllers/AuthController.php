<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\SecurityService;
use App\Services\WatchDogService;

class AuthController
{
    public function showAuth(): void
    {
        SecurityService::startSecureSession();
        if (!empty($_SESSION['user_id'])) {
            $isClient = (($_SESSION['role_label'] ?? '') === 'Cliente' && empty($_SESSION['is_super_admin']));
            header('Location: ' . ($isClient ? '/' : '/admin'));
            exit;
        }
        $csrf = SecurityService::csrfToken();
        $error = $_SESSION['_auth_error'] ?? null;
        $success = $_SESSION['_auth_success'] ?? null;
        $activeTab = $_GET['tab'] ?? ($_SESSION['_auth_tab'] ?? 'login');
        unset($_SESSION['_auth_error'], $_SESSION['_auth_success'], $_SESSION['_auth_tab']);
        require dirname(__DIR__) . '/Views/public/auth.php';
    }

    public function login(): void
    {
        SecurityService::startSecureSession();
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['_auth_error'] = 'Token de seguridad CSRF inválido.';
            header('Location: /ingresar');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['is_active'] !== 1 || !password_verify($pass, $user['password_hash'])) {
            WatchDogService::recordFailedLogin($email);
            $_SESSION['_auth_error'] = 'Email o contraseña incorrectos.';
            header('Location: /ingresar');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role_label'] = $user['role_label'];
        $_SESSION['is_super_admin'] = (int) $user['is_super_admin'];

        $ip = SecurityService::getClientIp();
        $pdo->prepare('UPDATE users SET last_login_at = ?, last_login_ip = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $ip, (int) $user['id']]);
        WatchDogService::logEvent('info', 'LOGIN_SUCCESS', $ip, (int) $user['id'], '/ingresar', 'Inicio de sesión: ' . $user['role_label']);

        $isClient = ($user['role_label'] === 'Cliente' && (int) $user['is_super_admin'] !== 1);
        header('Location: ' . ($isClient ? '/#productos' : '/admin'));
        exit;
    }

    public function register(): void
    {
        SecurityService::startSecureSession();
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['_auth_error'] = 'Token de seguridad CSRF inválido.';
            $_SESSION['_auth_tab'] = 'register';
            header('Location: /ingresar?tab=register');
            exit;
        }

        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $pass = (string) ($_POST['password'] ?? '');
        $passConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($name === '' || !$email) {
            $_SESSION['_auth_error'] = 'Ingresá tu nombre completo y un email válido.';
            $_SESSION['_auth_tab'] = 'register';
            header('Location: /ingresar?tab=register');
            exit;
        }
        if (strlen($pass) < 8 || $pass !== $passConfirm) {
            $_SESSION['_auth_error'] = 'La contraseña debe tener al menos 8 caracteres y coincidir.';
            $_SESSION['_auth_tab'] = 'register';
            header('Location: /ingresar?tab=register');
            exit;
        }

        $pdo = Database::getInstance();
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $_SESSION['_auth_error'] = 'Ya existe una cuenta registrada con ese email.';
            $_SESSION['_auth_tab'] = 'register';
            header('Location: /ingresar?tab=register');
            exit;
        }

        $hash = SecurityService::hashPassword($pass);
        $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role_label, is_super_admin, is_active) VALUES (?,?,?,?,0,1)')
            ->execute([$name, $email, $hash, 'Cliente']);
        $newId = (int) $pdo->lastInsertId();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $newId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['role_label'] = 'Cliente';
        $_SESSION['is_super_admin'] = 0;

        WatchDogService::logEvent('info', 'CLIENT_REGISTERED', SecurityService::getClientIp(), $newId, '/registro', "Nuevo cliente registrado: {$email}");
        WatchDogService::createAdminNotification('Nuevo Usuario Registrado', "{$name} ({$email}) creó una cuenta en Blue Code BA.", 'user');

        header('Location: /#productos');
        exit;
    }

    public function logout(): void
    {
        SecurityService::startSecureSession();
        session_destroy();
        header('Location: /');
        exit;
    }
}
