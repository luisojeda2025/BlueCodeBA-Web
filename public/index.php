<?php
declare(strict_types=1);

$rootDir = dirname(__DIR__);

// PSR-4 Autoloader for App\*
spl_autoload_register(function (string $class) use ($rootDir): void {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = $rootDir . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Core\Env;
use App\Services\SecurityService;
use App\Services\WatchDogService;
use App\Controllers\PublicController;
use App\Controllers\ApiController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;

Env::load($rootDir . '/.env');
SecurityService::startSecureSession();
SecurityService::sendSecurityHeaders();
WatchDogService::inspectRequest();

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Serve static files when using PHP built-in server
if (php_sapi_name() === 'cli-server') {
    $staticFile = __DIR__ . $uri;
    if ($uri !== '/' && is_file($staticFile)) {
        return false;
    }
}

// Routing
if ($uri === '/' || $uri === '/productos' || $uri === '/nosotros' || $uri === '/desarrollos') {
    (new PublicController())->home();
} elseif ($uri === '/demo/download') {
    (new PublicController())->downloadDemo();
} elseif (preg_match('#^/demo-preview/([a-zA-Z0-9\-]+)$#', $uri, $m)) {
    (new PublicController())->webDemoPreview($m[1]);
} elseif ($uri === '/sitemap.xml') {
    (new PublicController())->sitemap();
} elseif ($uri === '/robots.txt') {
    (new PublicController())->robots();
} elseif ($uri === '/api/analytics/track' && $method === 'POST') {
    (new ApiController())->trackAnalytics();
} elseif ($uri === '/api/demo/request' && $method === 'POST') {
    (new ApiController())->requestDemo();
} elseif ($uri === '/api/checkout' && $method === 'POST') {
    (new ApiController())->checkout();
} elseif ($uri === '/api/custom-request' && $method === 'POST') {
    (new ApiController())->submitCustomRequest();
} elseif ($uri === '/api/notifications/poll' && $method === 'GET') {
    (new ApiController())->pollNotifications();
} elseif ($uri === '/api/notifications/ack' && $method === 'POST') {
    (new ApiController())->ackNotification();
} elseif ($uri === '/api/client/messages' && $method === 'GET') {
    (new ApiController())->clientMessages();
} elseif ($uri === '/api/product/inquire' && $method === 'POST') {
    (new ApiController())->inquireProduct();
} elseif ($uri === '/ingresar' && $method === 'GET') {
    (new AuthController())->showAuth();
} elseif ($uri === '/ingresar' && $method === 'POST') {
    (new AuthController())->login();
} elseif ($uri === '/registro' && $method === 'POST') {
    (new AuthController())->register();
} elseif ($uri === '/salir') {
    (new AuthController())->logout();
} elseif ($uri === '/admin/login' && $method === 'GET') {
    (new AdminController())->loginForm();
} elseif ($uri === '/admin/login' && $method === 'POST') {
    (new AdminController())->loginSubmit();
} elseif ($uri === '/admin/logout') {
    (new AdminController())->logout();
} elseif ($uri === '/admin') {
    (new AdminController())->dashboard();
} elseif ($uri === '/admin/products/save' && $method === 'POST') {
    (new AdminController())->saveProduct();
} elseif ($uri === '/admin/products/delete' && $method === 'POST') {
    (new AdminController())->deleteProduct();
} elseif ($uri === '/admin/about/save' && $method === 'POST') {
    (new AdminController())->saveAbout();
} elseif ($uri === '/admin/clients/save' && $method === 'POST') {
    (new AdminController())->saveClient();
} elseif ($uri === '/admin/clients/delete' && $method === 'POST') {
    (new AdminController())->deleteClient();
} elseif ($uri === '/admin/users/save' && $method === 'POST') {
    (new AdminController())->saveUserAndPermissions();
} elseif ($uri === '/admin/seo/save' && $method === 'POST') {
    (new AdminController())->saveSeo();
} elseif ($uri === '/admin/requests/reply' && $method === 'POST') {
    (new AdminController())->replyCustomRequest();
} elseif ($uri === '/admin/watchdog/unblock' && $method === 'POST') {
    (new AdminController())->unblockIp();
} elseif ($uri === '/admin/orders/status' && $method === 'POST') {
    (new AdminController())->updateOrderStatus();
} else {
    http_response_code(404);
    echo '404 — Ruta no encontrada en Blue Code BA.';
}
