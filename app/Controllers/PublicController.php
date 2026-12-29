<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\SecurityService;

class PublicController
{
    public function home(): void
    {
        $pdo = Database::getInstance();

        $products = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY is_featured DESC, id ASC')->fetchAll();
        $clients = $pdo->query('SELECT * FROM clients WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        $about = $pdo->query("SELECT * FROM about_sections WHERE section_key = 'main_about' LIMIT 1")->fetch();
        $socials = $pdo->query('SELECT * FROM social_links WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
        $seo = $pdo->query("SELECT * FROM seo_metadata WHERE page_slug = '/' LIMIT 1")->fetch();

        $settingsRows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
        $settings = [];
        foreach ($settingsRows as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }

        $csrf = SecurityService::csrfToken();
        $nonce = SecurityService::getCspNonce();

        require dirname(__DIR__) . '/Views/public/home.php';
    }

    public function downloadDemo(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        if ($token === '') {
            http_response_code(400);
            exit('Token de licencia requerido.');
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT dl.*, p.name, p.demo_type, p.demo_target
             FROM demo_licenses dl
             INNER JOIN products p ON p.id = dl.product_id
             WHERE dl.license_token = ? LIMIT 1'
        );
        $stmt->execute([$token]);
        $lic = $stmt->fetch();

        if (!$lic || $lic['status'] !== 'active' || strtotime($lic['expires_at']) < time()) {
            http_response_code(403);
            exit('Licencia trial inválida o expirada (validez 15 días).');
        }

        $pdo->prepare('UPDATE demo_licenses SET download_count = download_count + 1, last_ip = ? WHERE id = ?')
            ->execute([SecurityService::getClientIp(), (int) $lic['id']]);

        if ($lic['demo_type'] === 'web') {
            $target = $lic['demo_target'] ?: '/';
            header('Location: ' . $target . '?trial_token=' . urlencode($token));
            exit;
        }

        $filename = basename((string) $lic['demo_target']);
        $filePath = dirname(__DIR__, 2) . '/storage/demos/' . $filename;
        if ($filename === '' || !is_file($filePath)) {
            http_response_code(404);
            exit('El archivo de demo no se encuentra disponible en este momento.');
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($filePath);
        exit;
    }

    public function webDemoPreview(string $slug): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM products WHERE demo_target LIKE ? AND is_active = 1 LIMIT 1');
        $stmt->execute(['%/' . $slug]);
        $product = $stmt->fetch();
        $trialToken = SecurityService::e((string) ($_GET['trial_token'] ?? 'DEMO-WEB-15D'));
        require dirname(__DIR__) . '/Views/public/demo_preview.php';
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $pdo = Database::getInstance();
        $base = rtrim(\App\Core\Env::get('APP_URL', 'https://bluecodeba.com'), '/');
        $urls = $pdo->query('SELECT page_slug, updated_at FROM seo_metadata')->fetchAll();

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $loc = $base . ($u['page_slug'] === '/' ? '/' : $u['page_slug']);
            $lastmod = substr((string) $u['updated_at'], 0, 10);
            echo "  <url><loc>" . SecurityService::e($loc) . "</loc><lastmod>{$lastmod}</lastmod><priority>0.9</priority></url>\n";
        }
        echo '</urlset>';
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $base = rtrim(\App\Core\Env::get('APP_URL', 'https://bluecodeba.com'), '/');
        echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /storage/\nSitemap: {$base}/sitemap.xml\n";
        exit;
    }
}
