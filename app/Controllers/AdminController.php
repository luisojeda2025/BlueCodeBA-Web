<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Middleware\AuthMiddleware;
use App\Services\SecurityService;
use App\Services\WatchDogService;

class AdminController
{
    public function loginForm(): void
    {
        SecurityService::startSecureSession();
        if (!empty($_SESSION['user_id'])) {
            header('Location: /admin');
            exit;
        }
        $csrf = SecurityService::csrfToken();
        $error = $_SESSION['_login_error'] ?? null;
        unset($_SESSION['_login_error']);
        require dirname(__DIR__) . '/Views/admin/login.php';
    }

    public function loginSubmit(): void
    {
        SecurityService::startSecureSession();
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) {
            $_SESSION['_login_error'] = 'Token CSRF inválido.';
            header('Location: /admin/login');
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
            $_SESSION['_login_error'] = 'Credenciales inválidas o usuario inactivo.';
            header('Location: /admin/login');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['is_super_admin'] = (int) $user['is_super_admin'];

        $ip = SecurityService::getClientIp();
        $pdo->prepare('UPDATE users SET last_login_at = ?, last_login_ip = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $ip, (int) $user['id']]);
        WatchDogService::logEvent('info', 'LOGIN_SUCCESS', $ip, (int) $user['id'], '/admin/login', 'Inicio de sesión exitoso');

        header('Location: /admin');
        exit;
    }

    public function logout(): void
    {
        SecurityService::startSecureSession();
        session_destroy();
        header('Location: /admin/login');
        exit;
    }

    public function dashboard(): void
    {
        $user = AuthMiddleware::requireAuth();
        $uid = (int) $user['id'];
        $pdo = Database::getInstance();
        $csrf = SecurityService::csrfToken();

        // Permissions map for current user
        $modules = $pdo->query('SELECT * FROM modules ORDER BY sort_order ASC')->fetchAll();
        $perms = [];
        foreach ($modules as $m) {
            $perms[$m['slug']] = [
                'view' => AuthMiddleware::can($uid, $m['slug'], 'view'),
                'create' => AuthMiddleware::can($uid, $m['slug'], 'create'),
                'edit' => AuthMiddleware::can($uid, $m['slug'], 'edit'),
                'delete' => AuthMiddleware::can($uid, $m['slug'], 'delete'),
            ];
        }

        // Exhaustive Metrics
        $metrics = [
            'page_views' => (int) $pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'page_view'")->fetchColumn(),
            'total_clicks' => (int) $pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click'")->fetchColumn(),
            'cart_adds' => (int) $pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'add_to_cart'")->fetchColumn(),
            'orders_count' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status != 'rejected'")->fetchColumn(),
            'orders_rejected' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'rejected'")->fetchColumn(),
            'gross_revenue' => (float) ($pdo->query("SELECT COALESCE(SUM(gross_amount), 0) FROM orders WHERE status != 'rejected'")->fetchColumn()),
            'gateway_fees' => (float) ($pdo->query("SELECT COALESCE(SUM(gateway_fee), 0) FROM orders WHERE status != 'rejected'")->fetchColumn()),
            'net_revenue' => (float) ($pdo->query("SELECT COALESCE(SUM(net_amount), 0) FROM orders WHERE status != 'rejected'")->fetchColumn()),
            'demos_total' => (int) $pdo->query("SELECT COUNT(*) FROM demo_licenses")->fetchColumn(),
            'demos_downloads' => (int) ($pdo->query("SELECT COALESCE(SUM(download_count), 0) FROM demo_licenses")->fetchColumn()),
            'custom_requests' => (int) $pdo->query("SELECT COUNT(*) FROM custom_requests")->fetchColumn(),
            'new_custom_requests' => (int) $pdo->query("SELECT COUNT(*) FROM custom_requests WHERE status = 'nuevo'")->fetchColumn(),
            'blocked_ips' => (int) $pdo->query("SELECT COUNT(*) FROM blocked_ips")->fetchColumn(),
        ];

        $topClicks = $pdo->query("SELECT element_id, element_label, COUNT(*) AS hits FROM analytics_events WHERE event_type = 'click' GROUP BY element_id, element_label ORDER BY hits DESC LIMIT 8")->fetchAll();
        $gatewayStats = $pdo->query("SELECT payment_gateway, COUNT(*) AS qty, COALESCE(SUM(gross_amount),0) AS gross, COALESCE(SUM(gateway_fee),0) AS fees, COALESCE(SUM(net_amount),0) AS net FROM orders WHERE status != 'rejected' GROUP BY payment_gateway")->fetchAll();

        $products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
        $orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 50')->fetchAll();
        $orderItemsMap = [];
        $oiRows = $pdo->query('SELECT * FROM order_items ORDER BY id ASC')->fetchAll();
        foreach ($oiRows as $oi) {
            $orderItemsMap[(int) $oi['order_id']][] = $oi;
        }
        $demos = $pdo->query('SELECT dl.*, p.name AS product_name FROM demo_licenses dl LEFT JOIN products p ON p.id = dl.product_id ORDER BY dl.id DESC LIMIT 50')->fetchAll();
        $customRequests = $pdo->query('SELECT * FROM custom_requests ORDER BY id DESC LIMIT 50')->fetchAll();
        $clients = $pdo->query('SELECT * FROM clients ORDER BY sort_order ASC, id DESC')->fetchAll();
        $about = $pdo->query("SELECT * FROM about_sections WHERE section_key = 'main_about' LIMIT 1")->fetch();
        $users = $pdo->query('SELECT id, full_name, email, role_label, is_super_admin, is_active, last_login_at, last_login_ip FROM users ORDER BY id ASC')->fetchAll();
        $seoList = $pdo->query('SELECT * FROM seo_metadata ORDER BY id ASC')->fetchAll();
        $securityLogs = $pdo->query('SELECT * FROM security_logs ORDER BY id DESC LIMIT 40')->fetchAll();
        $blockedList = $pdo->query('SELECT * FROM blocked_ips ORDER BY id DESC')->fetchAll();
        $integrity = WatchDogService::getCoreIntegrity();

        $userPermsMatrix = [];
        $upRows = $pdo->query('SELECT * FROM user_permissions')->fetchAll();
        foreach ($upRows as $r) {
            $userPermsMatrix[(int) $r['user_id']][(int) $r['module_id']] = $r;
        }

        require dirname(__DIR__) . '/Views/admin/dashboard.php';
    }

    public function saveProduct(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $user = AuthMiddleware::requirePermission('products', $id > 0 ? 'edit' : 'create');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) {
            exit('CSRF inválido');
        }
        $pdo = Database::getInstance();
        $name = trim((string) ($_POST['name'] ?? ''));
        $sku = trim((string) ($_POST['sku'] ?? 'BC-' . strtoupper(bin2hex(random_bytes(3)))));
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $cat = trim((string) ($_POST['category'] ?? 'Software'));
        $short = trim((string) ($_POST['short_description'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? $short));
        $stack = trim((string) ($_POST['tech_stack'] ?? ''));
        $ver = trim((string) ($_POST['version'] ?? '1.0.0'));
        $ars = (float) ($_POST['price_ars'] ?? 0);
        $usd = (float) ($_POST['price_usd'] ?? 0);
        $demoType = (string) ($_POST['demo_type'] ?? 'exe');
        $demoTarget = trim((string) ($_POST['demo_target'] ?? ''));
        $demoDays = max(1, (int) ($_POST['demo_days'] ?? 15));

        $imageUrl = trim((string) ($_POST['existing_image_url'] ?? ''));
        if (!empty($_FILES['product_image']['tmp_name']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['product_image']['tmp_name']);
            finfo_close($finfo);
            $allowedImg = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
            if (isset($allowedImg[$mime]) && $_FILES['product_image']['size'] <= 5 * 1024 * 1024) {
                $imgDir = dirname(__DIR__, 2) . '/public/assets/img/products';
                if (!is_dir($imgDir)) {
                    mkdir($imgDir, 0755, true);
                }
                $imgName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $allowedImg[$mime];
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $imgDir . '/' . $imgName)) {
                    $imageUrl = '/assets/img/products/' . $imgName;
                }
            }
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE products SET sku=?, name=?, slug=?, category=?, short_description=?, description=?, tech_stack=?, version=?, price_ars=?, price_usd=?, demo_type=?, demo_target=?, demo_days=?, image_url=? WHERE id=?');
            $stmt->execute([$sku, $name, $slug, $cat, $short, $desc, $stack, $ver, $ars, $usd, $demoType, $demoTarget, $demoDays, $imageUrl ?: null, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (sku, name, slug, category, short_description, description, tech_stack, version, price_ars, price_usd, demo_type, demo_target, demo_days, image_url, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)');
            $stmt->execute([$sku, $name, $slug . '-' . rand(10, 99), $cat, $short, $desc, $stack, $ver, $ars, $usd, $demoType, $demoTarget, $demoDays, $imageUrl ?: null]);
        }
        header('Location: /admin#tab-products');
        exit;
    }

    public function deleteProduct(): void
    {
        AuthMiddleware::requirePermission('products', 'delete');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $id = (int) ($_POST['id'] ?? 0);
        Database::getInstance()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        header('Location: /admin#tab-products');
        exit;
    }

    public function saveAbout(): void
    {
        AuthMiddleware::requirePermission('about', 'edit');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("UPDATE about_sections SET title = ?, subtitle = ?, content = ?, updated_at = ? WHERE section_key = 'main_about'");
        $stmt->execute([
            trim((string) $_POST['title']),
            trim((string) $_POST['subtitle']),
            trim((string) $_POST['content']),
            date('Y-m-d H:i:s'),
        ]);
        header('Location: /admin#tab-about');
        exit;
    }

    public function saveClient(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        AuthMiddleware::requirePermission('clients', $id > 0 ? 'edit' : 'create');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $pdo = Database::getInstance();
        $data = [
            trim((string) $_POST['name']),
            trim((string) $_POST['sector']),
            trim((string) $_POST['location']),
            trim((string) $_POST['project_name']),
            trim((string) $_POST['description']),
            trim((string) $_POST['website_url']) ?: null,
            trim((string) $_POST['badge_text']),
            (int) ($_POST['sort_order'] ?? 10),
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE clients SET name=?, sector=?, location=?, project_name=?, description=?, website_url=?, badge_text=?, sort_order=? WHERE id=?');
            $stmt->execute(array_merge($data, [$id]));
        } else {
            $stmt = $pdo->prepare('INSERT INTO clients (name, sector, location, project_name, description, website_url, badge_text, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,1)');
            $stmt->execute($data);
        }
        header('Location: /admin#tab-clients');
        exit;
    }

    public function deleteClient(): void
    {
        AuthMiddleware::requirePermission('clients', 'delete');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $id = (int) ($_POST['id'] ?? 0);
        Database::getInstance()->prepare('DELETE FROM clients WHERE id = ?')->execute([$id]);
        header('Location: /admin#tab-clients');
        exit;
    }

    public function saveUserAndPermissions(): void
    {
        $admin = AuthMiddleware::requirePermission('users', 'create');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $pdo = Database::getInstance();

        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId === 0) {
            $name = trim((string) ($_POST['full_name'] ?? ''));
            $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
            $pass = (string) ($_POST['password'] ?? '');
            $roleLabel = trim((string) ($_POST['role_label'] ?? 'Operador'));
            if ($name && $email && strlen($pass) >= 8) {
                $hash = SecurityService::hashPassword($pass);
                $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role_label, is_super_admin, is_active) VALUES (?,?,?,?,0,1)')
                    ->execute([$name, $email, $hash, $roleLabel]);
                $userId = (int) $pdo->lastInsertId();
            }
        }

        if ($userId > 0) {
            $modules = $pdo->query('SELECT id FROM modules')->fetchAll();
            $postedPerms = $_POST['perms'] ?? [];
            foreach ($modules as $m) {
                $mid = (int) $m['id'];
                $p = $postedPerms[$mid] ?? [];
                $v = !empty($p['view']) ? 1 : 0;
                $c = !empty($p['create']) ? 1 : 0;
                $e = !empty($p['edit']) ? 1 : 0;
                $d = !empty($p['delete']) ? 1 : 0;
                $x = !empty($p['export']) ? 1 : 0;

                $chk = $pdo->prepare('SELECT id FROM user_permissions WHERE user_id = ? AND module_id = ?');
                $chk->execute([$userId, $mid]);
                if ($chk->fetch()) {
                    $pdo->prepare('UPDATE user_permissions SET can_view=?, can_create=?, can_edit=?, can_delete=?, can_export=? WHERE user_id=? AND module_id=?')
                        ->execute([$v, $c, $e, $d, $x, $userId, $mid]);
                } else {
                    $pdo->prepare('INSERT INTO user_permissions (user_id, module_id, can_view, can_create, can_edit, can_delete, can_export) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$userId, $mid, $v, $c, $e, $d, $x]);
                }
            }
            WatchDogService::logEvent('info', 'RBAC_UPDATED', SecurityService::getClientIp(), (int) $admin['id'], '/admin/users/save', "Permisos actualizados para user_id={$userId}");
        }

        header('Location: /admin#tab-users');
        exit;
    }

    public function saveSeo(): void
    {
        AuthMiddleware::requirePermission('seo', 'edit');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $pdo = Database::getInstance();
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) $_POST['meta_title']);
        $desc = trim((string) $_POST['meta_description']);
        $kw = trim((string) $_POST['meta_keywords']);
        $focus = trim((string) $_POST['focus_keyword']);
        $pos = (int) ($_POST['current_position'] ?? 1);

        // Simple real-time On-Page SEO Score calculation
        $score = 60;
        if (mb_strlen($title) >= 35 && mb_strlen($title) <= 65) $score += 15;
        if (mb_strlen($desc) >= 110 && mb_strlen($desc) <= 165) $score += 15;
        if ($focus !== '' && stripos($title . ' ' . $desc, $focus) !== false) $score += 10;

        $pdo->prepare('UPDATE seo_metadata SET meta_title=?, meta_description=?, meta_keywords=?, focus_keyword=?, current_position=?, seo_score=?, updated_at=? WHERE id=?')
            ->execute([$title, $desc, $kw, $focus, $pos, min(100, $score), date('Y-m-d H:i:s'), $id]);

        header('Location: /admin#tab-seo');
        exit;
    }

    public function replyCustomRequest(): void
    {
        $admin = AuthMiddleware::requirePermission('custom_requests', 'edit');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $pdo = Database::getInstance();
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'en_analisis');
        $reply = trim((string) ($_POST['reply_message'] ?? ''));

        $stmt = $pdo->prepare('SELECT ticket_code, status FROM custom_requests WHERE id = ?');
        $stmt->execute([$reqId]);
        $row = $stmt->fetch();

        if ($row) {
            $ticket = $row['ticket_code'];
            if ($reply !== '' && $status === 'nuevo') {
                $status = 'respondido';
            }
            $pdo->prepare('UPDATE custom_requests SET status = ?, updated_at = ? WHERE id = ?')
                ->execute([$status, date('Y-m-d H:i:s'), $reqId]);
            $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE target_role = 'admin' AND body LIKE ?")
                ->execute(['%' . $ticket . '%']);

            if ($reply !== '') {
                $pdo->prepare("INSERT INTO custom_request_messages (request_id, sender_type, sender_name, message) VALUES (?, 'admin', ?, ?)")
                    ->execute([$reqId, $admin['full_name'], $reply]);
                $pdo->prepare("INSERT INTO notifications (target_role, target_ref, title, body, category) VALUES ('client', ?, ?, ?, 'reply')")
                    ->execute([$ticket, "Respuesta de Blue Code BA ({$ticket})", $reply]);
            }
        }
        header('Location: /admin#tab-requests');
        exit;
    }

    public function unblockIp(): void
    {
        AuthMiddleware::requirePermission('watchdog', 'delete');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $id = (int) ($_POST['id'] ?? 0);
        Database::getInstance()->prepare('DELETE FROM blocked_ips WHERE id = ?')->execute([$id]);
        header('Location: /admin#tab-watchdog');
        exit;
    }

    public function updateOrderStatus(): void
    {
        $admin = AuthMiddleware::requirePermission('orders', 'edit');
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) exit('CSRF inválido');
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['approved', 'rejected', 'pending'], true)) {
            header('Location: /admin#tab-orders');
            exit;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT order_code FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        $code = $stmt->fetchColumn();
        if ($code) {
            $pdo->prepare('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?')
                ->execute([$status, date('Y-m-d H:i:s'), $orderId]);
            $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE target_role = 'admin' AND title LIKE ?")
                ->execute(['%' . $code . '%']);
            WatchDogService::logEvent('info', 'ORDER_' . strtoupper($status), SecurityService::getClientIp(), (int) $admin['id'], '/admin/orders/status', "Orden {$code} marcada como {$status}");
        }
        header('Location: /admin#tab-orders');
        exit;
    }
}
