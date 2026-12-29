<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\SecurityService;
use App\Services\WatchDogService;

class ApiController
{
    private function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : [];
    }

    public function trackAnalytics(): void
    {
        $data = $this->readJsonBody();
        if (empty($data['event_type'])) {
            $this->json(['ok' => false], 400);
        }
        SecurityService::startSecureSession();
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO analytics_events (session_id, event_type, page_path, element_id, element_label, ip_address, user_agent, referrer)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            session_id() ?: bin2hex(random_bytes(8)),
            substr((string) $data['event_type'], 0, 40),
            substr((string) ($data['page_path'] ?? '/'), 0, 250),
            substr((string) ($data['element_id'] ?? ''), 0, 120),
            substr((string) ($data['element_label'] ?? ''), 0, 160),
            SecurityService::getClientIp(),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
            substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 250),
        ]);
        $this->json(['ok' => true]);
    }

    public function requestDemo(): void
    {
        $data = $this->readJsonBody();
        if (!SecurityService::verifyCsrf($data['_csrf'] ?? null)) {
            $this->json(['ok' => false, 'error' => 'Token CSRF inválido.'], 403);
        }

        $productId = (int) ($data['product_id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $email = filter_var(trim((string) ($data['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $company = trim((string) ($data['company'] ?? ''));

        if ($productId <= 0 || $name === '' || !$email) {
            $this->json(['ok' => false, 'error' => 'Completá nombre y un email válido.'], 422);
        }

        $pdo = Database::getInstance();
        $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();
        if (!$product) {
            $this->json(['ok' => false, 'error' => 'Producto no encontrado.'], 404);
        }

        $days = max(1, (int) $product['demo_days']);
        $token = 'BCBA-' . strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
        $expiresAt = date('Y-m-d H:i:s', time() + ($days * 86400));

        $ins = $pdo->prepare(
            'INSERT INTO demo_licenses (product_id, requester_name, requester_email, company, license_token, expires_at, last_ip)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$productId, $name, $email, $company, $token, $expiresAt, SecurityService::getClientIp()]);

        WatchDogService::createAdminNotification(
            'Nueva Demo 15 Días',
            "{$name} ({$email}) activó demo de {$product['name']}.",
            'demo'
        );

        $this->json([
            'ok' => true,
            'token' => $token,
            'expires_at' => $expiresAt,
            'demo_type' => $product['demo_type'],
            'download_url' => '/demo/download?token=' . urlencode($token),
        ]);
    }

    public function checkout(): void
    {
        $data = $this->readJsonBody();
        if (!SecurityService::verifyCsrf($data['_csrf'] ?? null)) {
            $this->json(['ok' => false, 'error' => 'Token CSRF inválido.'], 403);
        }

        $name = trim((string) ($data['customer_name'] ?? ''));
        $email = filter_var(trim((string) ($data['customer_email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $phone = trim((string) ($data['customer_phone'] ?? ''));
        $gateway = (string) ($data['payment_gateway'] ?? 'mercadopago');
        $items = $data['items'] ?? [];

        if ($name === '' || !$email || !is_array($items) || count($items) === 0) {
            $this->json(['ok' => false, 'error' => 'Datos de compra incompletos.'], 422);
        }
        if (!in_array($gateway, ['mercadopago', 'naranjax', 'transferencia'], true)) {
            $gateway = 'mercadopago';
        }

        $pdo = Database::getInstance();
        $gross = 0.0;
        $resolved = [];
        $pStmt = $pdo->prepare('SELECT id, name, price_ars FROM products WHERE id = ? AND is_active = 1 LIMIT 1');

        foreach ($items as $it) {
            $pid = (int) ($it['id'] ?? 0);
            $qty = max(1, (int) ($it['qty'] ?? 1));
            $pStmt->execute([$pid]);
            $prod = $pStmt->fetch();
            if ($prod) {
                $sub = (float) $prod['price_ars'] * $qty;
                $gross += $sub;
                $resolved[] = [
                    'product_id' => $pid,
                    'name' => $prod['name'],
                    'qty' => $qty,
                    'unit' => (float) $prod['price_ars'],
                    'sub' => $sub,
                ];
            }
        }

        if (count($resolved) === 0) {
            $this->json(['ok' => false, 'error' => 'No hay productos válidos en el carrito.'], 422);
        }

        $mpPct = (float) ($pdo->query("SELECT setting_value FROM system_settings WHERE setting_key='mp_commission_percent'")->fetchColumn() ?: 4.83);
        $nxAlias = (string) ($pdo->query("SELECT setting_value FROM system_settings WHERE setting_key='naranjax_alias'")->fetchColumn() ?: 'BLUECODEBA.NX');

        $fee = ($gateway === 'mercadopago') ? round($gross * ($mpPct / 100), 2) : 0.00;
        $net = round($gross - $fee, 2);
        $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $condition = $gateway === 'mercadopago'
            ? "Mercado Pago API (Comisión {$mpPct}%)"
            : ($gateway === 'naranjax' ? 'Naranja X Directo' : 'Transferencia Bancaria');

        $pdo->beginTransaction();
        try {
            $oStmt = $pdo->prepare(
                'INSERT INTO orders (order_code, customer_name, customer_email, customer_phone, payment_gateway, payment_condition, gross_amount, gateway_fee, net_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $oStmt->execute([$orderCode, $name, $email, $phone, $gateway, $condition, $gross, $fee, $net, 'pending']);
            $orderId = (int) $pdo->lastInsertId();

            $oiStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($resolved as $r) {
                $oiStmt->execute([$orderId, $r['product_id'], $r['name'], $r['qty'], $r['unit'], $r['sub']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $this->json(['ok' => false, 'error' => 'Error al registrar el pedido.'], 500);
        }

        WatchDogService::createAdminNotification(
            'Nuevo Pedido: ' . $orderCode,
            "{$name} generó compra por $" . number_format($gross, 2, ',', '.') . " ARS vía {$gateway}.",
            'order'
        );

        $instructions = $gateway === 'naranjax'
            ? "Transferí $" . number_format($gross, 2, ',', '.') . " ARS a tu cuenta Naranja X (Alias: {$nxAlias}) indicando código {$orderCode}. También podés abonar con tarjeta Naranja X vía Mercado Pago."
            : ($gateway === 'mercadopago'
                ? "Orden {$orderCode} lista para Checkout Pro Mercado Pago (Total: $" . number_format($gross, 2, ',', '.') . " ARS). Comisión estimada MP: $" . number_format($fee, 2, ',', '.') . " ARS."
                : "Orden {$orderCode} registrada para Transferencia Bancaria por $" . number_format($gross, 2, ',', '.') . " ARS.");

        $this->json([
            'ok' => true,
            'order_code' => $orderCode,
            'gross_amount' => $gross,
            'gateway_fee' => $fee,
            'net_amount' => $net,
            'payment_instructions' => $instructions,
        ]);
    }

    public function submitCustomRequest(): void
    {
        if (!SecurityService::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->json(['ok' => false, 'error' => 'Token CSRF inválido.'], 403);
        }

        $name = trim((string) ($_POST['client_name'] ?? ''));
        $email = filter_var(trim((string) ($_POST['client_email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $phone = trim((string) ($_POST['client_phone'] ?? ''));
        $org = trim((string) ($_POST['organization'] ?? ''));
        $type = trim((string) ($_POST['project_type'] ?? 'Sistema Web / Full Stack'));
        $budget = trim((string) ($_POST['budget_range'] ?? 'A definir'));
        $timeline = trim((string) ($_POST['timeline'] ?? 'A convenir'));
        $desc = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || !$email || $desc === '') {
            $this->json(['ok' => false, 'error' => 'Completá nombre, email y descripción del proyecto.'], 422);
        }

        $attachmentPath = null;
        if (!empty($_FILES['attachment']['tmp_name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['attachment']['tmp_name']);
            finfo_close($finfo);
            $allowed = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg', 'application/zip' => 'zip'];
            if (!isset($allowed[$mime]) || $_FILES['attachment']['size'] > 5 * 1024 * 1024) {
                $this->json(['ok' => false, 'error' => 'Adjunto inválido (solo PDF, PNG, JPG o ZIP hasta 5MB).'], 422);
            }
            $uploadDir = dirname(__DIR__, 2) . '/storage/uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $safeName = 'req_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadDir . '/' . $safeName);
            $attachmentPath = $safeName;
        }

        $ticket = 'DEV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO custom_requests (ticket_code, client_name, client_email, client_phone, organization, project_type, budget_range, timeline, description, attachment_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$ticket, $name, $email, $phone, $org, $type, $budget, $timeline, $desc, $attachmentPath]);

        WatchDogService::createAdminNotification(
            'Nuevo Desarrollo a Medida: ' . $ticket,
            "{$name} ({$org}) solicitó: {$type}.",
            'custom_request'
        );

        $this->json(['ok' => true, 'ticket_code' => $ticket]);
    }

    public function pollNotifications(): void
    {
        $role = ($_GET['role'] ?? 'client') === 'admin' ? 'admin' : 'client';
        $ref = trim((string) ($_GET['ref'] ?? ''));

        $pdo = Database::getInstance();
        if ($role === 'admin') {
            SecurityService::startSecureSession();
            if (empty($_SESSION['user_id'])) {
                $this->json(['notifications' => []]);
            }
            $stmt = $pdo->query("SELECT id, title, body, category, created_at FROM notifications WHERE target_role = 'admin' AND is_read = 0 ORDER BY id DESC LIMIT 10");
            $rows = $stmt->fetchAll();
            $this->json(['notifications' => $rows]);
        }

        SecurityService::startSecureSession();
        $clientEmail = (string) ($_SESSION['client_email'] ?? '');
        if ($ref === '' && $clientEmail === '') {
            $this->json(['notifications' => []]);
        }

        $sql = "SELECT id, title, body, category, target_ref, created_at
                FROM notifications
                WHERE target_role = 'client' AND is_read = 0
                  AND (target_ref = ? OR (? <> '' AND target_ref IN (SELECT ticket_code FROM custom_requests WHERE client_email = ?)))
                ORDER BY id DESC LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ref, $clientEmail, $clientEmail]);
        $rows = $stmt->fetchAll();
        $this->json(['notifications' => $rows]);
    }

    public function ackNotification(): void
    {
        SecurityService::startSecureSession();
        $data = $this->readJsonBody();
        $role = ($data['role'] ?? 'admin') === 'client' ? 'client' : 'admin';
        if ($role === 'admin' && empty($_SESSION['user_id'])) {
            $this->json(['ok' => false], 403);
        }
        $ids = $data['ids'] ?? [];
        if (!is_array($ids) || count($ids) === 0) {
            $this->json(['ok' => true]);
        }
        $clean = implode(',', array_map('intval', $ids));
        Database::getInstance()->exec("UPDATE notifications SET is_read = 1 WHERE target_role = '{$role}' AND id IN ({$clean})");
        $this->json(['ok' => true]);
    }

    public function clientMessages(): void
    {
        SecurityService::startSecureSession();
        $ticket = trim((string) ($_GET['ticket'] ?? ''));
        $email = (string) ($_SESSION['client_email'] ?? '');
        if ($ticket === '' && $email === '') {
            $this->json(['requests' => []]);
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "SELECT id, ticket_code, project_type, status, created_at
             FROM custom_requests
             WHERE ticket_code = ? OR (? <> '' AND client_email = ?)
             ORDER BY id DESC LIMIT 10"
        );
        $stmt->execute([$ticket, $email, $email]);
        $reqs = $stmt->fetchAll();

        $mStmt = $pdo->prepare('SELECT sender_type, sender_name, message, created_at FROM custom_request_messages WHERE request_id = ? ORDER BY id ASC');
        foreach ($reqs as &$r) {
            $mStmt->execute([(int) $r['id']]);
            $r['messages'] = $mStmt->fetchAll();
        }
        $this->json(['requests' => $reqs]);
    }

    public function inquireProduct(): void
    {
        $data = $this->readJsonBody();
        $productName = trim((string) ($data['product_name'] ?? ''));
        $userName = trim((string) ($data['user_name'] ?? 'Cliente'));
        if ($productName === '') {
            $this->json(['ok' => false], 400);
        }
        WatchDogService::createAdminNotification(
            'Consulta por Producto (WhatsApp)',
            "{$userName} solicitó información sobre: {$productName}.",
            'product_inquiry'
        );
        $this->json(['ok' => true]);
    }
}
