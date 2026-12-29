<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use PDO;

class WatchDogService
{
    private static $patterns = [
        'SQLI_INJECTION' => '/(\bunion\b.*\bselect\b|\bsleep\s*\(|\bbenchmark\s*\(|\bor\s+1\s*=\s*1\b|;\s*drop\s+table|\bwaitfor\s+delay\b)/i',
        'XSS_PAYLOAD'    => '/(<\s*script\b|javascript\s*:|onerror\s*=|onload\s*=|<\s*iframe\b)/i',
        'PATH_TRAVERSAL' => '/(\.\.\/|\.\.\\\\|\/etc\/passwd|boot\.ini|win\.ini)/i',
    ];

    public static function inspectRequest(): void
    {
        if (Env::get('WATCHDOG_ENABLED', 'true') !== 'true') {
            return;
        }

        $ip = SecurityService::getClientIp();
        $pdo = Database::getInstance();

        // 1. Check if IP is currently blocked
        $stmt = $pdo->prepare('SELECT reason, blocked_until FROM blocked_ips WHERE ip_address = ? LIMIT 1');
        $stmt->execute([$ip]);
        $blocked = $stmt->fetch();
        if ($blocked && strtotime($blocked['blocked_until']) > time()) {
            http_response_code(403);
            exit('Acceso bloqueado temporalmente por BlueCodeBA WatchDog.');
        }

        // 2. Inspect URI and GET/POST inputs (skip admin content editors for HTML if authenticated super admin)
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $isAdminPost = (strpos($uri, '/admin') === 0 && !empty($_SESSION['user_id']));
        $targets = ['URI' => $uri];
        foreach ($_GET as $k => $v) {
            if (is_string($v)) {
                $targets['GET.' . $k] = $v;
            }
        }
        if (!$isAdminPost) {
            foreach ($_POST as $k => $v) {
                if (is_string($v)) {
                    $targets['POST.' . $k] = $v;
                }
            }
        }

        foreach ($targets as $field => $val) {
            foreach (self::$patterns as $code => $regex) {
                if (preg_match($regex, $val)) {
                    self::logEvent('critical', 'WATCHDOG_' . $code, $ip, $_SESSION['user_id'] ?? null, $uri, "Patrón sospechoso en {$field}");
                    self::createAdminNotification('Alerta WatchDog: ' . $code, "Bloqueo preventivo a IP {$ip} por intento en {$field}.", 'security');
                    self::blockIp($ip, 'Detección automática: ' . $code, 15);
                    http_response_code(403);
                    exit('Petición rechazada por BlueCodeBA WatchDog.');
                }
            }
        }
    }

    public static function recordFailedLogin(string $email): void
    {
        $ip = SecurityService::getClientIp();
        $pdo = Database::getInstance();
        self::logEvent('warning', 'LOGIN_FAILED', $ip, null, '/admin/login', "Intento fallido para: {$email}");

        $max = (int) Env::get('WATCHDOG_MAX_FAILED_LOGINS', '5');
        $lockMins = (int) Env::get('WATCHDOG_LOCKOUT_MINUTES', '15');

        $since = date('Y-m-d H:i:s', time() - 900);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM security_logs WHERE event_code = 'LOGIN_FAILED' AND ip_address = ? AND created_at >= ?");
        $stmt->execute([$ip, $since]);
        $fails = (int) $stmt->fetchColumn();

        if ($fails >= $max) {
            self::blockIp($ip, "Exceso de intentos fallidos ({$fails})", $lockMins);
            self::logEvent('critical', 'WATCHDOG_BRUTEFORCE_LOCK', $ip, null, '/admin/login', "IP bloqueada {$lockMins} min por fuerza bruta.");
            self::createAdminNotification('Alerta Fuerza Bruta', "IP {$ip} bloqueada {$lockMins} min tras {$fails} intentos fallidos.", 'security');
        }
    }

    public static function blockIp(string $ip, string $reason, int $minutes = 15): void
    {
        $pdo = Database::getInstance();
        $until = date('Y-m-d H:i:s', time() + ($minutes * 60));
        $stmt = $pdo->prepare('SELECT id FROM blocked_ips WHERE ip_address = ?');
        $stmt->execute([$ip]);
        if ($stmt->fetch()) {
            $upd = $pdo->prepare('UPDATE blocked_ips SET reason = ?, blocked_until = ? WHERE ip_address = ?');
            $upd->execute([$reason, $until, $ip]);
        } else {
            $ins = $pdo->prepare('INSERT INTO blocked_ips (ip_address, reason, blocked_until) VALUES (?, ?, ?)');
            $ins->execute([$ip, $reason, $until]);
        }
    }

    public static function logEvent(string $severity, string $code, string $ip, ?int $userId, string $uri, string $details): void
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('INSERT INTO security_logs (severity, event_code, ip_address, user_id, request_uri, details) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$severity, $code, $ip, $userId, substr($uri, 0, 250), $details]);
        } catch (\Throwable $e) {
            // Fail-safe logging
        }
    }

    public static function createAdminNotification(string $title, string $body, string $category = 'system'): void
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("INSERT INTO notifications (target_role, title, body, category) VALUES ('admin', ?, ?, ?)");
            $stmt->execute([$title, $body, $category]);
        } catch (\Throwable $e) {
            // Fail-safe
        }
    }

    public static function getCoreIntegrity(): array
    {
        $root = dirname(__DIR__, 2);
        $files = [
            'public/index.php',
            'app/Services/SecurityService.php',
            'app/Services/WatchDogService.php',
            'app/Middleware/AuthMiddleware.php',
        ];
        $result = [];
        foreach ($files as $rel) {
            $full = $root . '/' . $rel;
            $result[] = [
                'file' => $rel,
                'exists' => is_file($full),
                'sha256' => is_file($full) ? substr(hash_file('sha256', $full), 0, 16) . '...' : 'N/A',
                'size' => is_file($full) ? filesize($full) : 0,
            ];
        }
        return $result;
    }
}
