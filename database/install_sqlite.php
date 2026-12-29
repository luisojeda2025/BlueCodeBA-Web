<?php
declare(strict_types=1);

$dbFile = dirname(__DIR__) . '/storage/bluecodeba_web.sqlite';
if (is_file($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON;');

$ddl = <<<'SQL'
CREATE TABLE users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  full_name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  phone TEXT DEFAULT NULL,
  organization TEXT DEFAULT NULL,
  password_hash TEXT NOT NULL,
  role_label TEXT NOT NULL DEFAULT 'Operador',
  is_super_admin INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  two_factor_secret TEXT DEFAULT NULL,
  last_login_at TEXT DEFAULT NULL,
  last_login_ip TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE modules (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  description TEXT DEFAULT NULL,
  sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE user_permissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  module_id INTEGER NOT NULL,
  can_view INTEGER NOT NULL DEFAULT 0,
  can_create INTEGER NOT NULL DEFAULT 0,
  can_edit INTEGER NOT NULL DEFAULT 0,
  can_delete INTEGER NOT NULL DEFAULT 0,
  can_export INTEGER NOT NULL DEFAULT 0,
  UNIQUE(user_id, module_id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(module_id) REFERENCES modules(id) ON DELETE CASCADE
);

CREATE TABLE products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  sku TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  slug TEXT NOT NULL UNIQUE,
  category TEXT NOT NULL DEFAULT 'Software',
  short_description TEXT NOT NULL,
  description TEXT NOT NULL,
  tech_stack TEXT DEFAULT NULL,
  version TEXT NOT NULL DEFAULT '1.0.0',
  price_ars REAL NOT NULL DEFAULT 0.00,
  price_usd REAL NOT NULL DEFAULT 0.00,
  demo_type TEXT NOT NULL DEFAULT 'exe',
  demo_target TEXT DEFAULT NULL,
  demo_days INTEGER NOT NULL DEFAULT 15,
  image_url TEXT DEFAULT NULL,
  is_featured INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE demo_licenses (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INTEGER NOT NULL,
  requester_name TEXT NOT NULL,
  requester_email TEXT NOT NULL,
  company TEXT DEFAULT NULL,
  license_token TEXT NOT NULL UNIQUE,
  issued_at TEXT NOT NULL DEFAULT (datetime('now')),
  expires_at TEXT NOT NULL,
  download_count INTEGER NOT NULL DEFAULT 0,
  last_ip TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'active',
  FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE orders (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_code TEXT NOT NULL UNIQUE,
  customer_name TEXT NOT NULL,
  customer_email TEXT NOT NULL,
  customer_phone TEXT DEFAULT NULL,
  customer_doc TEXT DEFAULT NULL,
  payment_gateway TEXT NOT NULL DEFAULT 'mercadopago',
  payment_condition TEXT NOT NULL DEFAULT 'Contado / Digital',
  gross_amount REAL NOT NULL DEFAULT 0.00,
  gateway_fee REAL NOT NULL DEFAULT 0.00,
  net_amount REAL NOT NULL DEFAULT 0.00,
  currency TEXT NOT NULL DEFAULT 'ARS',
  status TEXT NOT NULL DEFAULT 'pending',
  external_ref TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE order_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL,
  product_id INTEGER NOT NULL,
  product_name TEXT NOT NULL,
  quantity INTEGER NOT NULL DEFAULT 1,
  unit_price REAL NOT NULL,
  subtotal REAL NOT NULL,
  FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY(product_id) REFERENCES products(id)
);

CREATE TABLE custom_requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ticket_code TEXT NOT NULL UNIQUE,
  client_name TEXT NOT NULL,
  client_email TEXT NOT NULL,
  client_phone TEXT DEFAULT NULL,
  organization TEXT DEFAULT NULL,
  project_type TEXT NOT NULL,
  budget_range TEXT DEFAULT NULL,
  timeline TEXT DEFAULT NULL,
  description TEXT NOT NULL,
  attachment_path TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'nuevo',
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE custom_request_messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  request_id INTEGER NOT NULL,
  sender_type TEXT NOT NULL,
  sender_name TEXT NOT NULL,
  message TEXT NOT NULL,
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY(request_id) REFERENCES custom_requests(id) ON DELETE CASCADE
);

CREATE TABLE clients (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  sector TEXT NOT NULL,
  location TEXT DEFAULT NULL,
  project_name TEXT NOT NULL,
  description TEXT NOT NULL,
  website_url TEXT DEFAULT NULL,
  badge_text TEXT DEFAULT NULL,
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE about_sections (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  section_key TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  subtitle TEXT DEFAULT NULL,
  content TEXT NOT NULL,
  highlights_json TEXT DEFAULT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE social_links (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  platform TEXT NOT NULL UNIQUE,
  label TEXT NOT NULL,
  url TEXT NOT NULL,
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE analytics_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  session_id TEXT NOT NULL,
  event_type TEXT NOT NULL,
  page_path TEXT NOT NULL,
  element_id TEXT DEFAULT NULL,
  element_label TEXT DEFAULT NULL,
  ip_address TEXT DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  referrer TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE seo_metadata (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  page_slug TEXT NOT NULL UNIQUE,
  meta_title TEXT NOT NULL,
  meta_description TEXT NOT NULL,
  meta_keywords TEXT DEFAULT NULL,
  focus_keyword TEXT DEFAULT NULL,
  canonical_url TEXT DEFAULT NULL,
  og_image TEXT DEFAULT NULL,
  schema_type TEXT NOT NULL DEFAULT 'WebPage',
  target_position INTEGER DEFAULT 1,
  current_position INTEGER DEFAULT NULL,
  seo_score INTEGER NOT NULL DEFAULT 85,
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE security_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  severity TEXT NOT NULL DEFAULT 'info',
  event_code TEXT NOT NULL,
  ip_address TEXT NOT NULL,
  user_id INTEGER DEFAULT NULL,
  request_uri TEXT DEFAULT NULL,
  details TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE blocked_ips (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ip_address TEXT NOT NULL UNIQUE,
  reason TEXT NOT NULL,
  blocked_until TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  target_role TEXT NOT NULL DEFAULT 'admin',
  target_ref TEXT DEFAULT NULL,
  title TEXT NOT NULL,
  body TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'system',
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE system_settings (
  setting_key TEXT PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
SQL;

$pdo->exec($ddl);

// Seed modules
$modules = [
    [1, 'dashboard', 'Dashboard & Métricas', 'Panel principal con KPIs de ventas, tráfico, clicks y pasarelas', 1],
    [2, 'products', 'Productos & Catálogo', 'CRUD autoajustable de productos, precios y demos', 2],
    [3, 'orders', 'Ventas & Pasarelas', 'Control de pedidos, Mercado Pago, Naranja X y comisiones', 3],
    [4, 'demos', 'Demos & Trials (15 días)', 'Licencias de prueba emitidas, descargas y expiración', 4],
    [5, 'custom_requests', 'Desarrollos a Medida', 'Pedidos personalizados, mensajería y estados', 5],
    [6, 'clients', 'Nuestros Clientes', 'CRUD de casos de éxito y clientes institucionales', 6],
    [7, 'about', 'Sección Nosotros', 'CRUD de contenido institucional y valores', 7],
    [8, 'users', 'Usuarios & Permisos', 'Creación de usuarios y matriz granular por módulo', 8],
    [9, 'seo', 'SEO & Posicionamiento', 'Meta tags, Schema.org, SEO Position y auditoría', 9],
    [10, 'watchdog', 'WatchDog & Seguridad', 'Monitoreo de intrusiones, IPs bloqueadas y logs forenses', 10],
];
$mStmt = $pdo->prepare('INSERT INTO modules (id, slug, name, description, sort_order) VALUES (?, ?, ?, ?, ?)');
foreach ($modules as $m) {
    $mStmt->execute($m);
}

// Seed Super Admin
$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
$hash = password_hash('BlueCodeBA@2027!', $algo);
$pdo->prepare('INSERT INTO users (id, full_name, email, password_hash, role_label, is_super_admin, is_active) VALUES (1, ?, ?, ?, ?, 1, 1)')
    ->execute(['Luis Ojeda (Super Admin)', 'admin@bluecodeba.com', $hash, 'Super Admin']);
$upStmt = $pdo->prepare('INSERT INTO user_permissions (user_id, module_id, can_view, can_create, can_edit, can_delete, can_export) VALUES (1, ?, 1, 1, 1, 1, 1)');
for ($i = 1; $i <= 10; $i++) {
    $upStmt->execute([$i]);
}

// Seed 10 Products
$products = [
    ['BC-BAR-01', 'BC-BAR Gestión Gastronómica', 'bc-bar-gestion-gastronomica', 'Escritorio (.EXE)', 'Sistema integral para bares, cervecerías y restaurantes con control de mesas, comandas, stock y facturación.', 'BC-BAR es la solución desktop de alto rendimiento para el rubro gastronómico. Incluye mapa de mesas en tiempo real, comandas a cocina/barra, control de insumos por receta, arqueo de caja blindado y reportes gerenciales. Instalador nativo para Windows con licencia Trial de 15 días.', 'C# / .NET / SQL Server / Crystal Reports', '3.4.0', 185000, 180, 'exe', 'BC-BAR_Setup_Trial_v3.4.exe', 15, 1, 1],
    ['BC-WEB-02', 'BlueCommerce Pro (Web Demo)', 'bluecommerce-pro-web', 'Plataforma Web', 'E-commerce Full Stack de alta conversión con carrito inteligente, pasarelas locales y panel analítico.', 'Plataforma de comercio electrónico lista para desplegar con arquitectura MVC, optimización SEO avanzada, integración con Mercado Pago y gestión de inventario en tiempo real. Probá la demo web interactiva durante 15 días.', 'HTML5, Tailwind CSS, JS ES2024, PHP 8.4, MySQL', '2.1.0', 290000, 280, 'web', '/demo-preview/bluecommerce-pro', 15, 1, 1],
    ['BC-MED-03', 'BioZ Analyzer Suite', 'bioz-analyzer-suite', 'Biomedicina & Lab', 'Software científico para adquisición, procesamiento y análisis de datos de bioimpedancia eléctrica.', 'Desarrollado bajo estándares de precisión electrónica y biomédica. Permite lectura en tiempo real de parámetros bioeléctricos, curvas de impedancia, exportación científica y trazabilidad de pacientes.', 'Python / C++ / Qt / SQLite', '1.8.2', 420000, 410, 'exe', 'BioZ_Analyzer_Trial_v1.8.exe', 15, 1, 1],
    ['BC-EDU-04', 'EduCongress Portal (Web Demo)', 'educongress-portal-web', 'Institucional Web', 'Sistema web institucional para congresos, eventos académicos, acreditaciones y ponencias.', 'Arquitectura probada en eventos gubernamentales y educativos masivos. Gestión de inscriptos, cronogramas dinámicos, generación de certificados con QR y panel de prensa.', 'PHP 8+, JS, Tailwind CSS, MySQL', '2.0.0', 340000, 330, 'web', '/demo-preview/educongress', 15, 1, 1],
    ['BC-HR-05', 'Impulso Talent ATS (Web Demo)', 'impulso-talent-ats', 'RRHH & Gestión', 'Plataforma de reclutamiento, selección de personal, evaluaciones psicotécnicas y pipeline de candidatos.', 'Diseñado para consultoras de RRHH y departamentos de talento. Centraliza CVs, entrevistas, scoring por competencias y comunicación automatizada con postulantes.', 'PHP 8+, Alpine.js, MySQL, REST API', '1.5.0', 260000, 250, 'web', '/demo-preview/impulso-ats', 15, 0, 1],
    ['BC-POS-06', 'BC-Retail Punto de Venta', 'bc-retail-punto-de-venta', 'Escritorio (.EXE)', 'POS ultrarrápido con lector de códigos de barra, control de sucursales y listas de precios múltiples.', 'Ideal para comercios minoristas y mayoristas. Funciona offline con sincronización automática a la nube y emisión de comprobantes.', '.NET / SQLite / Sync Engine', '2.6.1', 155000, 150, 'exe', 'BC-Retail_Trial_v2.6.exe', 15, 0, 1],
    ['BC-CLIN-07', 'MedCore Turnos & HCE (Web Demo)', 'medcore-turnos-hce', 'Salud & Clínicas', 'Historia clínica electrónica y turnero inteligente con recordatorios automáticos para consultorios.', 'Gestioná agendas médicas, historias clínicas cifradas, recetas digitales y liquidación de obras sociales desde cualquier dispositivo.', 'PHP 8.4, Tailwind, MySQL, Encryption AES-256', '1.9.0', 310000, 300, 'web', '/demo-preview/medcore', 15, 0, 1],
    ['BC-LOG-08', 'TrackFleet Logística', 'trackfleet-logistica', 'Escritorio / Web', 'Control de flotas, hojas de ruta, mantenimiento preventivo y consumo de combustible.', 'Optimiza costos operativos de transporte con alertas de vencimientos, VTV, seguros y rendimiento por unidad.', 'JS / PHP / MySQL / Leaflet Maps', '1.4.0', 275000, 265, 'zip', 'TrackFleet_Demo_v1.4.zip', 15, 0, 1],
    ['BC-SEC-09', 'BlueVault WatchDog Pro', 'bluevault-watchdog-pro', 'Ciberseguridad', 'Módulo WAF & WatchDog para aplicaciones PHP/Apache con detección de intrusiones y bloqueo automático.', 'Protege tus sistemas web contra SQLi, XSS, fuerza bruta y bots maliciosos con panel forense y alertas en tiempo real.', 'PHP 8+, GeoIP, HMAC Security', '1.2.0', 195000, 190, 'zip', 'BlueVault_WatchDog_v1.2.zip', 15, 0, 1],
    ['BC-API-10', 'BC-PayGateway Connector', 'bc-paygateway-connector', 'Integraciones', 'Conector unificado de pagos digitales (Mercado Pago, Naranja X, Transferencias) con cálculo de comisiones.', 'SDK y microservicio listo para integrar cobros en sistemas web y desktop con conciliación automática y webhooks firmados.', 'PHP 8+, REST JSON, Webhooks HMAC', '1.0.5', 145000, 140, 'zip', 'BC-PayGateway_SDK_v1.0.5.zip', 15, 0, 1],
];
$pStmt = $pdo->prepare('INSERT INTO products (sku, name, slug, category, short_description, description, tech_stack, version, price_ars, price_usd, demo_type, demo_target, demo_days, is_featured, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
foreach ($products as $p) {
    $pStmt->execute($p);
}

// Seed Clients
$clients = [
    ['LEAB — Laboratorio de Electrónica Aplicada y Biomedicina (IDEI)', 'Investigación & Biomedicina', 'Tierra del Fuego, Argentina', 'Software BioZ (Bioimpedancia)', 'Desarrollo de software científico de alta precisión para adquisición y análisis de bioimpedancia eléctrica aplicado a investigación biomédica.', null, 'Biomedicina', 1, 1],
    ['Congreso ETS 2026 — Ministerio de Educación GCBA', 'Sector Público & Educación', 'Ciudad Autónoma de Buenos Aires', 'Sistema Web Institucional Congreso ETS 2026', 'Arquitectura y desarrollo del portal web institucional oficial para el Congreso de Educación Técnica Superior 2026.', 'https://congresoets.bue.edu.ar/', 'Gobierno / Educación', 2, 1],
    ['Consultora de RRHH Impulso', 'Recursos Humanos & Empresas', 'San Miguel de Tucumán, Argentina', 'Plataforma Digital & Gestión de Talento', 'Soluciones de software a medida para optimización de procesos de selección, evaluación y gestión integral de capital humano.', null, 'RRHH', 3, 1],
];
$cStmt = $pdo->prepare('INSERT INTO clients (name, sector, location, project_name, description, website_url, badge_text, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ($clients as $c) {
    $cStmt->execute($c);
}

// Seed About
$pdo->prepare('INSERT INTO about_sections (section_key, title, subtitle, content, highlights_json, is_active) VALUES (?,?,?,?,?,1)')
    ->execute([
        'main_about',
        'Ingeniería de Software Full Stack con Rigor Académico y Visión Empresarial',
        'Desarrolladores Full Stack · Arquitectura Escalable · Seguridad by Design',
        "En Blue Code BA transformamos desafíos complejos en software de alta precisión. Somos un equipo de Desarrolladores Full Stack con sólida formación académica y trayectoria profesional comprobada en el diseño, arquitectura y despliegue de sistemas críticos.\n\nNo improvisamos código: aplicamos ingeniería de software rigurosa, estándares internacionales de ciberseguridad y arquitecturas escalables de extremo a extremo —desde interfaces modernas de alto impacto hasta motores backend robustos y bases de datos optimizadas.\n\nYa sea mediante nuestros productos listos para implementar o a través de desarrollos 100% a medida, acompañamos a personas, instituciones y empresas con soluciones confiables, mantenibles y pensadas para crecer.",
        json_encode(['Formación Académica & Profesional Sólida', 'Arquitectura Full Stack de Extremo a Extremo', 'Ciberseguridad Activa & WatchDog Integrado', 'Soporte Directo y Evolución Continua'])
    ]);

// Seed Socials
$socials = [
    ['instagram', 'Instagram', 'https://www.instagram.com/bluecodeba', 1, 1],
    ['facebook', 'Facebook', 'https://www.facebook.com/bluecodeba', 2, 1],
    ['tiktok', 'TikTok', 'https://www.tiktok.com/@bluecodeba', 3, 1],
    ['youtube', 'YouTube', 'https://www.youtube.com/@bluecodeba', 4, 1],
    ['linkedin', 'LinkedIn', 'https://www.linkedin.com/company/bluecodeba', 5, 1],
    ['github', 'GitHub', 'https://github.com/luisojeda2025', 6, 1],
];
$sStmt = $pdo->prepare('INSERT INTO social_links (platform, label, url, sort_order, is_active) VALUES (?,?,?,?,?)');
foreach ($socials as $s) {
    $sStmt->execute($s);
}

// Seed SEO
$seos = [
    ['/', 'Blue Code BA | Desarrollo de Software Full Stack, Sistemas y Soluciones a Medida', 'Blue Code BA: Desarrolladores Full Stack profesionales. Descargá demos trial de 15 días (BC-BAR, BioZ, sistemas web), comprá licencias o solicitá tu desarrollo a medida.', 'desarrollo de software, full stack argentina, blue code ba, bc-bar, sistemas a medida', 'desarrollo de software full stack', 'https://bluecodeba.com/', 'Organization', 1, 3, 94],
    ['/productos', 'Catálogo de Software y Demos Trial 15 Días | Blue Code BA', 'Explorá nuestros productos de software de escritorio (.exe) y web. Descargá tu demo con validez de 15 días o adquirí tu licencia con Mercado Pago y Naranja X.', 'software argentina, descargar demo 15 dias, bc-bar exe, sistemas web', 'catalogo software argentina', 'https://bluecodeba.com/productos', 'SoftwareApplication', 1, 4, 91],
    ['/desarrollos', 'Desarrollos de Software Personalizados a Medida | Blue Code BA', 'Creamos software 100% a medida para empresas, instituciones y emprendedores.', 'software a medida, desarrollo web personalizado', 'desarrollo de software a medida', 'https://bluecodeba.com/desarrollos', 'Service', 1, 5, 89],
];
$seoStmt = $pdo->prepare('INSERT INTO seo_metadata (page_slug, meta_title, meta_description, meta_keywords, focus_keyword, canonical_url, schema_type, target_position, current_position, seo_score) VALUES (?,?,?,?,?,?,?,?,?,?)');
foreach ($seos as $seo) {
    $seoStmt->execute($seo);
}

// Seed Settings
$settings = [
    ['app_version', 'v1.0.14'],
    ['copyright_year', '2027'],
    ['company_name', 'BlueCodeBA'],
    ['mp_commission_percent', '4.83'],
    ['naranjax_alias', 'BLUECODEBA.NX'],
    ['naranjax_api_status', 'manual_or_b2b'],
    ['watchdog_enabled', '1'],
    ['splash_duration_ms', '3000'],
];
$stStmt = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)');
foreach ($settings as $st) {
    $stStmt->execute($st);
}

// Create sample demo files
$demoDir = dirname(__DIR__) . '/storage/demos';
if (!is_dir($demoDir)) {
    mkdir($demoDir, 0755, true);
}
$samples = [
    'BC-BAR_Setup_Trial_v3.4.exe' => "BlueCodeBA BC-BAR v3.4.0 Trial Installer (15 Days Valid)\r\nBuild: 2027-Release-Candidate\r\n",
    'BioZ_Analyzer_Trial_v1.8.exe' => "BlueCodeBA BioZ Analyzer v1.8.2 Trial Installer (15 Days Valid)\r\n",
    'BC-Retail_Trial_v2.6.exe' => "BlueCodeBA BC-Retail POS v2.6.1 Trial Installer (15 Days Valid)\r\n",
    'TrackFleet_Demo_v1.4.zip' => "PK\x03\x04BlueCodeBA TrackFleet Demo Package",
    'BlueVault_WatchDog_v1.2.zip' => "PK\x03\x04BlueCodeBA BlueVault WatchDog Demo Package",
    'BC-PayGateway_SDK_v1.0.5.zip' => "PK\x03\x04BlueCodeBA BC-PayGateway SDK Demo Package",
];
foreach ($samples as $file => $content) {
    file_put_contents($demoDir . '/' . $file, $content);
}

echo "SQLite DB installed & seeded successfully.\n";
