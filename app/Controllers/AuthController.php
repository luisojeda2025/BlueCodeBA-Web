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
        if (!empty($_SESSION['client_id'])) {
            header('Location: /');
            exit;
        }
        $csrf = SecurityService::csrfToken();
        $error = $_SESSION['_auth_error'] ?? null;
        $activeTab = $_GET['tab'] ?? ($_SESSION['_auth_tab'] ?? 'login');
        unset($_SESSION['_auth_error'], $_SESSION['_auth_tab']);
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
        $ip = SecurityService::getClientIp();
        $pdo->prepare('UPDATE users SET last_login_at = ?, last_login_ip = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $ip, (int) $user['id']]);

        $isAdmin = ((int) $user['is_super_admin'] === 1 || $user['role_label'] !== 'Cliente');
        if ($isAdmin) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['is_super_admin'] = (int) $user['is_super_admin'];
            WatchDogService::logEvent('info', 'ADMIN_LOGIN_SUCCESS', $ip, (int) $user['id'], '/ingresar', 'Acceso Super Admin / Staff');
            header('Location: /admin');
            exit;
        }

        // Common Client Login -> Public site only
        $firstName = explode(' ', trim((string) $user['full_name']))[0];
        $_SESSION['client_id'] = (int) $user['id'];
        $_SESSION['client_first_name'] = $firstName;
        $_SESSION['client_name'] = $user['full_name'];
        $_SESSION['client_email'] = $user['email'];
        $_SESSION['client_phone'] = $user['phone'] ?? '';

        WatchDogService::logEvent('info', 'CLIENT_LOGIN_SUCCESS', $ip, (int) $user['id'], '/ingresar', 'Acceso cliente web pública');
        header('Location: /#productos');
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

        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $org = trim((string) ($_POST['organization'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $pass = (string) ($_POST['password'] ?? '');
        $passConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($firstName === '' || $lastName === '' || $phone === '' || !$email) {
            $_SESSION['_auth_error'] = 'Completá nombre, apellido, teléfono y un email válido.';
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

        $fullName = $firstName . ' ' . $lastName;
        $hash = SecurityService::hashPassword($pass);
        $pdo->prepare('INSERT INTO users (full_name, email, phone, organization, password_hash, role_label, is_super_admin, is_active) VALUES (?,?,?,?,?,?,0,1)')
            ->execute([$fullName, $email, $phone, $org ?: null, $hash, 'Cliente']);
        $newId = (int) $pdo->lastInsertId();

        session_regenerate_id(true);
        $_SESSION['client_id'] = $newId;
        $_SESSION['client_first_name'] = $firstName;
        $_SESSION['client_name'] = $fullName;
        $_SESSION['client_email'] = $email;
        $_SESSION['client_phone'] = $phone;

        WatchDogService::logEvent('info', 'CLIENT_REGISTERED', SecurityService::getClientIp(), $newId, '/registro', "Nuevo cliente registrado: {$email}");
        WatchDogService::createAdminNotification('Nuevo Cliente Registrado', "{$fullName} ({$email}) se registró en la web.", 'user');

        header('Location: /#productos');
        exit;
    }

    public function logout(): void
    {
        SecurityService::startSecureSession();
        unset(
            $_SESSION['client_id'],
            $_SESSION['client_first_name'],
            $_SESSION['client_name'],
            $_SESSION['client_email'],
            $_SESSION['client_phone']
        );
        header('Location: /');
        exit;
    }
}
