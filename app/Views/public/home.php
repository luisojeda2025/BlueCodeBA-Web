<?php
use App\Services\SecurityService;
$e = [SecurityService::class, 'e'];
$appVersion = $settings['app_version'] ?? 'v1.0.0';
$copyrightYear = $settings['copyright_year'] ?? '2027';
$splashMs = (int) ($settings['splash_duration_ms'] ?? 3000);
$mpFee = $settings['mp_commission_percent'] ?? '4.83';
$nxAlias = $settings['naranjax_alias'] ?? 'BLUECODEBA.NX';
$highlights = json_decode((string) ($about['highlights_json'] ?? '[]'), true) ?: [];
$metaTitle = $seo['meta_title'] ?? 'Blue Code BA | Desarrollo de Software Full Stack';
$metaDesc = $seo['meta_description'] ?? 'Blue Code BA: Desarrollo de software profesional, demos trial 15 días y sistemas a medida.';
$metaKeys = $seo['meta_keywords'] ?? 'blue code ba, software full stack, bc-bar';
$canonical = $seo['canonical_url'] ?? 'https://bluecodeba.com/';

function bc_social_svg(string $platform): string {
    switch (strtolower($platform)) {
        case 'instagram':
            return '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>';
        case 'facebook':
            return '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 4v2.2H8v3h2.4V21h3.1z"/></svg>';
        case 'tiktok':
            return '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M19.3 6.4a4.5 4.5 0 0 1-3.3-3.4h-2.7v11.6a2.6 2.6 0 1 1-1.9-2.5V9.3a5.4 5.4 0 1 0 4.6 5.3V8.9a7.2 7.2 0 0 0 4.2 1.3V7.5c-.3 0-.6-.1-.9-1.1z"/></svg>';
        case 'youtube':
            return '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5A2.7 2.7 0 0 0 2.4 7.2 28 28 0 0 0 2 12a28 28 0 0 0 .4 4.8 2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9A28 28 0 0 0 22 12a28 28 0 0 0-.4-4.8zM10 15.2V8.8l5.5 3.2-5.5 3.2z"/></svg>';
        case 'linkedin':
            return '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M6.5 8.5A1.8 1.8 0 1 1 6.5 5a1.8 1.8 0 0 1 0 3.5zM5 10h3v9H5v-9zm5 0h2.9v1.3h.1c.4-.8 1.4-1.6 2.9-1.6 3.1 0 3.7 2 3.7 4.7V19h-3v-4.1c0-1 0-2.3-1.4-2.3s-1.6 1.1-1.6 2.2V19h-3v-9z"/></svg>';
        default:
            return '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.8c-2.8.6-3.4-1.2-3.4-1.2-.5-1.1-1.1-1.4-1.1-1.4-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.5 2.3 1.1 2.9.8.1-.6.3-1.1.6-1.3-2.2-.3-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .8-.3 2.7 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.7-1 2.7-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.9-2.4 4.7-4.6 5 .4.3.7.9.7 1.9V21c0 .3.2.6.7.5A10 10 0 0 0 12 2z"/></svg>';
    }
}
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($metaTitle) ?></title>
  <meta name="description" content="<?= $e($metaDesc) ?>">
  <meta name="keywords" content="<?= $e($metaKeys) ?>">
  <meta name="robots" content="index, follow">
  <meta name="csrf-token" content="<?= $e($csrf) ?>">
  <meta name="theme-color" content="#0A3B75">
  <link rel="canonical" href="<?= $e($canonical) ?>">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="icon" type="image/png" href="/assets/img/icon-192.png">
  <link rel="apple-touch-icon" href="/assets/img/icon-192.png">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= $e($metaTitle) ?>">
  <meta property="og:description" content="<?= $e($metaDesc) ?>">
  <meta property="og:url" content="<?= $e($canonical) ?>">
  <meta property="og:image" content="/assets/img/icon-512.png">

  <!-- Schema.org JSON-LD -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "Blue Code BA",
    "url": "<?= $e($canonical) ?>",
    "description": "<?= $e($metaDesc) ?>",
    "sameAs": [
      <?php echo implode(',', array_map(function($s){ return '"' . SecurityService::e($s['url']) . '"'; }, $socials)); ?>
    ]
  }
  </script>

  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="antialiased selection:bg-cyan-500/30" data-notif-role="client" x-data="{ category: 'Todos', viewMode: 'cards', mobileMenu: false }">

  <!-- 3-Second Brand Splash Screen -->
  <div id="bc-splash" data-duration="<?= $splashMs ?>">
    <img src="/assets/img/logo.png" alt="Blue Code BA" class="w-64 md:w-80 splash-logo-pulse">
    <div class="splash-progress-bar">
      <div class="splash-progress-fill"></div>
    </div>
    <p class="text-xs tracking-[0.25em] uppercase text-cyan-300/80 mt-4 font-mono">Inicializando Ingeniería Full Stack...</p>
  </div>

  <!-- Glassmorphism Header / Navbar -->
  <header class="glass-nav fixed top-0 inset-x-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
      <a href="#inicio" class="flex items-center gap-3" data-track="nav_logo">
        <img src="/assets/img/logo.png" alt="Blue Code BA Logo" class="h-11 w-auto">
      </a>

      <nav class="hidden lg:flex items-center gap-7 text-sm font-medium text-slate-200">
        <a href="#inicio" class="hover:text-cyan-400 transition" data-track="nav_inicio">Inicio</a>
        <a href="#productos" class="hover:text-cyan-400 transition" data-track="nav_productos">Productos & Demos</a>
        <a href="#clientes" class="hover:text-cyan-400 transition" data-track="nav_clientes">Nuestros Clientes</a>
        <a href="#desarrollos" class="hover:text-cyan-400 transition" data-track="nav_desarrollos">Desarrollos a Medida</a>
        <a href="#nosotros" class="hover:text-cyan-400 transition" data-track="nav_nosotros">Nosotros</a>
      </nav>

      <div class="flex items-center gap-2.5">
        <button id="btn-install-pwa" onclick="installBlueCodePWA()" class="hidden px-3 py-1.5 rounded-lg text-xs font-semibold bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 hover:bg-cyan-500/30 transition" data-track="btn_pwa_install">
          Instalar App
        </button>

        <button onclick="requestNotificationPermission()" title="Activar notificaciones sonoras" class="p-2 rounded-xl bg-slate-800/70 border border-slate-700/70 text-cyan-400 hover:text-white transition" data-track="btn_notif_bell">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0h6z"/></svg>
        </button>

        <button onclick="toggleCartDrawer()" class="relative p-2.5 rounded-xl bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white shadow-lg shadow-cyan-500/20 hover:opacity-95 transition" data-track="btn_cart">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13l-1.5 6h13M9 21a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>
          <span id="cart-count" class="hidden absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-cyan-400 text-slate-950 text-[11px] font-bold flex items-center justify-center">0</span>
        </button>

        <?php if (!empty($_SESSION['client_id'])): ?>
          <span class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-medium bg-slate-800/80 border border-slate-700 text-cyan-300">
            Hola, <?= $e($_SESSION['client_first_name'] ?? 'Usuario') ?>
          </span>
          <a href="/salir" class="hidden sm:inline-flex px-3 py-2 rounded-xl text-xs font-medium bg-rose-500/15 border border-rose-500/30 text-rose-300 hover:bg-rose-500/25 transition" data-track="nav_logout">
            Salir
          </a>
        <?php else: ?>
          <a href="/ingresar" class="hidden sm:inline-flex px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800/80 border border-slate-700 hover:border-cyan-400/50 text-slate-200 transition" data-track="nav_ingresar">
            Ingresar
          </a>
        <?php endif; ?>

        <button @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 rounded-lg text-slate-300 hover:text-white">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div x-show="mobileMenu" x-transition class="lg:hidden px-6 pb-5 pt-2 space-y-2 border-t border-slate-800/80 bg-[#060D1A]/95">
      <a href="#inicio" @click="mobileMenu=false" class="block py-2 text-sm text-slate-200">Inicio</a>
      <a href="#productos" @click="mobileMenu=false" class="block py-2 text-sm text-slate-200">Productos & Demos</a>
      <a href="#clientes" @click="mobileMenu=false" class="block py-2 text-sm text-slate-200">Nuestros Clientes</a>
      <a href="#desarrollos" @click="mobileMenu=false" class="block py-2 text-sm text-slate-200">Desarrollos a Medida</a>
      <a href="#nosotros" @click="mobileMenu=false" class="block py-2 text-sm text-slate-200">Nosotros</a>
      <?php if (!empty($_SESSION['client_id'])): ?>
        <span class="block py-2 text-sm text-cyan-300 font-medium">Hola, <?= $e($_SESSION['client_first_name'] ?? 'Usuario') ?></span>
        <a href="/salir" class="block py-2 text-sm text-rose-400 font-semibold">Salir</a>
      <?php else: ?>
        <a href="/ingresar" class="block py-2 text-sm text-cyan-400 font-semibold">Ingresar / Crear Cuenta</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Hero Section -->
  <section id="inicio" class="hero-mesh pt-32 pb-20 border-b border-slate-800/60">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6">
      <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-cyan-500/10 text-cyan-300 border border-cyan-400/25">
        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
        Ingeniería Full Stack · Soluciones Profesionales
      </span>
      <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white leading-tight tracking-tight">
        Software de <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-blue-500">Alto Impacto</span> para Empresas y Profesionales
      </h1>
      <p class="text-lg text-slate-300 max-w-2xl mx-auto leading-relaxed">
        Desarrollamos sistemas web, aplicaciones de escritorio (<code class="text-cyan-300">.exe</code>) y plataformas críticas a medida. Probá nuestras demos con licencia <strong>Trial de 15 días</strong> o solicitá tu proyecto personalizado.
      </p>
      <div class="flex flex-wrap justify-center gap-4 pt-2">
        <a href="#productos" class="px-6 py-3.5 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] shadow-lg shadow-cyan-500/25 hover:opacity-95 transition" data-track="hero_ver_productos">
          Explorar Productos y Demos
        </a>
        <a href="#desarrollos" class="px-6 py-3.5 rounded-xl font-semibold text-cyan-300 bg-slate-900/70 border border-cyan-400/30 hover:bg-slate-800 transition" data-track="hero_desarrollo_medida">
          Pedir Desarrollo a Medida
        </a>
      </div>
    </div>
  </section>

  <!-- Catálogo de Productos & Demos -->
  <section id="productos" class="py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-6">
      <div>
        <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Catálogo & Trials 15 Días</span>
        <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Nuestros Productos de Software</h2>
      </div>
      <!-- Selector Cards / Lista -->
      <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-900/90 border border-slate-700/70 self-start md:self-auto">
        <button type="button" @click="viewMode = 'cards'"
                :class="viewMode === 'cards' ? 'bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white font-semibold' : 'text-slate-400 hover:text-white'"
                class="px-3.5 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition" data-track="view_cards">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
          Cards
        </button>
        <button type="button" @click="viewMode = 'list'"
                :class="viewMode === 'list' ? 'bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white font-semibold' : 'text-slate-400 hover:text-white'"
                class="px-3.5 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition" data-track="view_list">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
          Lista
        </button>
      </div>
    </div>

    <div class="flex flex-wrap gap-2 mb-8">
      <?php
      $cats = ['Todos'];
      foreach ($products as $p) {
          if (!in_array($p['category'], $cats, true)) $cats[] = $p['category'];
      }
      foreach ($cats as $cat): ?>
        <button @click="category = '<?= $e($cat) ?>'"
                :class="category === '<?= $e($cat) ?>' ? 'bg-cyan-500 text-slate-950 font-semibold' : 'bg-slate-900 text-slate-300 border border-slate-700/70'"
                class="px-3.5 py-1.5 rounded-full text-xs transition">
          <?= $e($cat) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Vista CARDS -->
    <div x-show="viewMode === 'cards'" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($products as $p):
        $pJson = htmlspecialchars(json_encode([
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'price_ars' => (float) $p['price_ars'],
            'demo_type' => $p['demo_type'],
        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
      ?>
      <article x-show="category === 'Todos' || category === '<?= $e($p['category']) ?>'" class="glass-card rounded-2xl p-6 flex flex-col justify-between">
        <div>
          <div class="mb-4 rounded-xl overflow-hidden border border-slate-800 bg-slate-950/90 aspect-video w-full flex items-center justify-center p-2">
            <?php if (!empty($p['image_url'])): ?>
              <img src="<?= $e($p['image_url']) ?>" alt="<?= $e($p['name']) ?>" loading="lazy" class="max-w-full max-h-full w-auto h-auto object-contain rounded-lg">
            <?php else: ?>
              <div class="text-center p-4 space-y-2">
                <img src="/assets/img/logo.png" alt="Blue Code BA" class="h-8 mx-auto opacity-60">
                <div class="text-[11px] font-mono text-cyan-400/70"><?= $e($p['sku']) ?></div>
              </div>
            <?php endif; ?>
          </div>
          <div class="flex items-center justify-between gap-2 mb-3">
            <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-cyan-500/15 text-cyan-300 border border-cyan-500/25">
              <?= $e($p['category']) ?>
            </span>
            <span class="text-xs font-mono text-slate-400">v<?= $e($p['version']) ?></span>
          </div>
          <h3 class="text-xl font-bold text-white"><?= $e($p['name']) ?></h3>
          <p class="text-sm text-slate-300 mt-2 leading-relaxed"><?= $e($p['short_description']) ?></p>
          <p class="text-[11px] font-mono text-slate-400 mt-3"><?= $e($p['tech_stack']) ?></p>
        </div>

        <div class="mt-6 pt-4 border-t border-slate-800/80 space-y-3">
          <?php $hasPrice = ((float) $p['price_ars'] > 0); $loggedUserJs = htmlspecialchars(json_encode((string) ($_SESSION['client_name'] ?? ''), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); $prodNameJs = htmlspecialchars(json_encode((string) $p['name'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
          <div class="flex items-baseline justify-between">
            <?php if ($hasPrice): ?>
              <span class="text-2xl font-extrabold text-white">$<?= number_format((float) $p['price_ars'], 0, ',', '.') ?> <span class="text-xs font-normal text-slate-400">ARS</span></span>
              <span class="text-xs text-slate-400">USD $<?= number_format((float) $p['price_usd'], 0, ',', '.') ?></span>
            <?php else: ?>
              <span class="text-xl font-extrabold text-cyan-400">Consultar</span>
              <span class="text-xs text-slate-400">Cotización Directa</span>
            <?php endif; ?>
          </div>
          <div class="grid grid-cols-2 gap-2.5">
            <?php if ($hasPrice): ?>
              <button onclick='addToCart(<?= $pJson ?>)' class="px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] hover:opacity-95 transition" data-track="buy_<?= $e($p['sku']) ?>">
                Agregar al Carrito
              </button>
            <?php else: ?>
              <button onclick='inquireProductWhatsApp(<?= $prodNameJs ?>, <?= $loggedUserJs ?>)' class="px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-500 transition" data-track="inquire_<?= $e($p['sku']) ?>">
                Consultar
              </button>
            <?php endif; ?>
            <?php if ($p['demo_type'] !== 'none'): ?>
            <button onclick='openDemoModal(<?= $pJson ?>)' class="px-3 py-2.5 rounded-xl text-xs font-semibold text-cyan-300 bg-slate-900/80 border border-cyan-500/35 hover:bg-cyan-500/15 transition" data-track="demo_<?= $e($p['sku']) ?>">
              <?= $p['demo_type'] === 'web' ? 'Demo Web 15d' : 'Descargar Demo 15d' ?>
            </button>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <!-- Vista LISTA (con miniatura) -->
    <div x-show="viewMode === 'list'" class="space-y-4" style="display:none;">
      <?php foreach ($products as $p):
        $pJson = htmlspecialchars(json_encode([
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'price_ars' => (float) $p['price_ars'],
            'demo_type' => $p['demo_type'],
        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
      ?>
      <article x-show="category === 'Todos' || category === '<?= $e($p['category']) ?>'" class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col md:flex-row items-start md:items-center gap-5">
        <div class="w-full md:w-36 h-24 shrink-0 rounded-xl overflow-hidden border border-slate-800 bg-slate-950/90 flex items-center justify-center p-1.5">
          <?php if (!empty($p['image_url'])): ?>
            <img src="<?= $e($p['image_url']) ?>" alt="<?= $e($p['name']) ?>" loading="lazy" class="max-w-full max-h-full w-auto h-auto object-contain rounded-md">
          <?php else: ?>
            <img src="/assets/img/logo.png" alt="Blue Code BA" class="h-6 opacity-60">
          <?php endif; ?>
        </div>
        <div class="flex-1 min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-2">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-cyan-500/15 text-cyan-300 border border-cyan-500/25"><?= $e($p['category']) ?></span>
            <span class="text-xs font-mono text-slate-400">v<?= $e($p['version']) ?></span>
          </div>
          <h3 class="text-lg font-bold text-white"><?= $e($p['name']) ?></h3>
          <p class="text-xs text-slate-300"><?= $e($p['short_description']) ?></p>
        </div>
        <?php $hasPrice = ((float) $p['price_ars'] > 0); $loggedUserJs = htmlspecialchars(json_encode((string) ($_SESSION['client_name'] ?? ''), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); $prodNameJs = htmlspecialchars(json_encode((string) $p['name'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
        <div class="w-full md:w-auto flex flex-col sm:flex-row md:flex-col items-start sm:items-center md:items-end gap-3 shrink-0">
          <div class="text-right">
            <?php if ($hasPrice): ?>
              <div class="text-xl font-extrabold text-white">$<?= number_format((float) $p['price_ars'], 0, ',', '.') ?> <span class="text-xs font-normal text-slate-400">ARS</span></div>
              <div class="text-[11px] text-slate-400">USD $<?= number_format((float) $p['price_usd'], 0, ',', '.') ?></div>
            <?php else: ?>
              <div class="text-lg font-extrabold text-cyan-400">Consultar</div>
            <?php endif; ?>
          </div>
          <div class="flex gap-2">
            <?php if ($hasPrice): ?>
              <button onclick='addToCart(<?= $pJson ?>)' class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] hover:opacity-95 transition">
                Agregar al Carrito
              </button>
            <?php else: ?>
              <button onclick='inquireProductWhatsApp(<?= $prodNameJs ?>, <?= $loggedUserJs ?>)' class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-500 transition">
                Consultar
              </button>
            <?php endif; ?>
            <?php if ($p['demo_type'] !== 'none'): ?>
            <button onclick='openDemoModal(<?= $pJson ?>)' class="px-3.5 py-2 rounded-xl text-xs font-semibold text-cyan-300 bg-slate-900/80 border border-cyan-500/35 hover:bg-cyan-500/15 transition">
              <?= $p['demo_type'] === 'web' ? 'Demo Web' : 'Demo 15d' ?>
            </button>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Nuestros Clientes -->
  <section id="clientes" class="py-20 bg-slate-950/60 border-y border-slate-800/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Casos de Éxito Reales</span>
        <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Nuestros Clientes</h2>
        <p class="text-slate-400 mt-3 text-sm">Instituciones científicas, organismos gubernamentales y empresas privadas confían en la ingeniería de Blue Code BA.</p>
      </div>
      <div class="grid md:grid-cols-3 gap-6">
        <?php foreach ($clients as $c): ?>
        <div class="glass-card rounded-2xl p-6 flex flex-col justify-between">
          <div>
            <span class="inline-block px-2.5 py-1 rounded-md text-[11px] font-semibold bg-blue-500/15 text-cyan-300 border border-cyan-500/25 mb-3">
              <?= $e($c['badge_text'] ?: $c['sector']) ?>
            </span>
            <h3 class="text-lg font-bold text-white"><?= $e($c['name']) ?></h3>
            <p class="text-xs text-cyan-400 font-medium mt-1"><?= $e($c['project_name']) ?></p>
            <p class="text-sm text-slate-300 mt-3 leading-relaxed"><?= $e($c['description']) ?></p>
          </div>
          <div class="mt-5 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
            <span><?= $e($c['location']) ?></span>
            <?php if (!empty($c['website_url'])): ?>
              <a href="<?= $e($c['website_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-cyan-400 hover:underline font-semibold" data-track="client_link">Visitar Sitio →</a>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Sección Especial: Pedidos de Desarrollos Personalizados -->
  <section id="desarrollos" class="py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-10 items-start">
      <div class="lg:col-span-5 space-y-4">
        <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Soluciones 100% a Medida</span>
        <h2 class="text-3xl sm:text-4xl font-bold text-white">Pedidos de Desarrollos Personalizados</h2>
        <p class="text-slate-300 leading-relaxed text-sm">
          ¿Tu empresa, institución o emprendimiento necesita un sistema único? Diseñamos y programamos soluciones web, escritorio, APIs, automatizaciones y plataformas críticas adaptadas a tu flujo operativo.
        </p>
        <div class="glass-card rounded-2xl p-5 space-y-2 text-xs text-slate-300">
          <div class="font-semibold text-white">¿Qué sucede al enviar tu pedido?</div>
          <p>1. Se genera un código de ticket único y se notifica en tiempo real a nuestro equipo.</p>
          <p>2. Recibirás alertas sonoras y visuales cuando te respondamos desde la plataforma.</p>
          <button type="button" onclick="openClientMessagesModal()" class="mt-2 inline-flex px-3.5 py-2 rounded-xl font-semibold bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 hover:bg-cyan-500/30 transition" data-track="btn_mis_solicitudes">
            Ver Respuestas / Mis Solicitudes
          </button>
        </div>
      </div>

      <div class="lg:col-span-7">
        <form id="custom-request-form" class="glass-card rounded-3xl p-6 sm:p-8 space-y-4" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs text-slate-300 mb-1">Nombre y Apellido *</label>
              <input name="client_name" value="<?= $e($_SESSION['client_name'] ?? '') ?>" required class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
            </div>
            <div>
              <label class="block text-xs text-slate-300 mb-1">Email *</label>
              <input name="client_email" type="email" value="<?= $e($_SESSION['client_email'] ?? '') ?>" required class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
            </div>
            <div>
              <label class="block text-xs text-slate-300 mb-1">Teléfono / WhatsApp</label>
              <input name="client_phone" value="<?= $e($_SESSION['client_phone'] ?? '') ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
            </div>
            <div>
              <label class="block text-xs text-slate-300 mb-1">Empresa / Institución / Particular</label>
              <input name="organization" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
            </div>
            <div>
              <label class="block text-xs text-slate-300 mb-1">Tipo de Desarrollo</label>
              <select name="project_type" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
                <option>Sistema Web Full Stack / Portal</option>
                <option>Aplicación de Escritorio (.EXE)</option>
                <option>E-Commerce / Pasarelas de Pago</option>
                <option>API / Integración de Sistemas</option>
                <option>Software Científico / Biomédico</option>
              </select>
            </div>
            <div>
              <label class="block text-xs text-slate-300 mb-1">Presupuesto Estimado</label>
              <select name="budget_range" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
                <option>A definir tras análisis</option>
                <option>USD 500 - 1.500</option>
                <option>USD 1.500 - 4.000</option>
                <option>+ USD 4.000 (Corporativo)</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs text-slate-300 mb-1">Descripción del Proyecto *</label>
            <textarea name="description" rows="4" required placeholder="Contanos los objetivos, usuarios y funcionalidades clave..." class="w-full px-4 py-2.5 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none"></textarea>
          </div>
          <div>
            <label class="block text-xs text-slate-300 mb-1">Adjuntar Especificación (PDF, JPG, PNG o ZIP — máx. 5MB)</label>
            <input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.zip" class="w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-cyan-500/20 file:text-cyan-300">
          </div>
          <button type="submit" class="w-full py-3.5 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] shadow-lg shadow-cyan-500/20 hover:opacity-95 transition" data-track="submit_custom_request">
            Enviar Solicitud de Desarrollo
          </button>
        </form>
      </div>
    </div>
  </section>

  <!-- Sección Nosotros (Administrable desde Super Admin) -->
  <section id="nosotros" class="py-20 bg-slate-950/70 border-t border-slate-800/60">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="glass-card rounded-3xl p-8 sm:p-12 space-y-6">
        <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Sobre Nosotros</span>
        <h2 class="text-3xl font-bold text-white"><?= $e($about['title'] ?? 'Blue Code BA') ?></h2>
        <p class="text-sm font-medium text-cyan-300"><?= $e($about['subtitle'] ?? '') ?></p>
        <div class="text-slate-300 leading-relaxed space-y-4 text-sm sm:text-base">
          <?= nl2br($e($about['content'] ?? '')) ?>
        </div>
        <?php if ($highlights): ?>
        <div class="grid sm:grid-cols-2 gap-3 pt-4">
          <?php foreach ($highlights as $hl): ?>
            <div class="flex items-center gap-2.5 text-sm text-white bg-slate-900/70 px-4 py-3 rounded-xl border border-slate-800">
              <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
              <span><?= $e($hl) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Footer Institucional -->
  <footer class="bg-[#040914] border-t border-slate-800/80 py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
      <!-- Redes Sociales con Logos Originales -->
      <div class="flex flex-col sm:flex-row items-center justify-between gap-6">
        <div class="flex items-center gap-3">
          <img src="/assets/img/logo.png" alt="Blue Code BA" class="h-9 w-auto">
          <span class="text-xs text-slate-400">Ingeniería de Software Full Stack</span>
        </div>
        <div class="flex items-center gap-3">
          <?php foreach ($socials as $s): ?>
            <a href="<?= $e($s['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= $e($s['label']) ?>"
               class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-cyan-400 hover:border-cyan-400/40 transition"
               data-track="social_<?= $e($s['platform']) ?>">
              <?= bc_social_svg($s['platform']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Copyright Centrado + Versión en Margen Derecho -->
      <div class="pt-6 border-t border-slate-800/70 grid grid-cols-1 sm:grid-cols-3 items-center gap-3 text-xs text-slate-400">
        <div class="hidden sm:block"></div>
        <div class="text-center font-medium text-slate-300">
          © <?= $e($copyrightYear) ?> BlueCodeBA. Todos los derechos reservados.
        </div>
        <div class="text-center sm:text-right font-mono text-cyan-400">
          <?= $e($appVersion) ?>
        </div>
      </div>
    </div>
  </footer>

  <!-- Shopping Cart Drawer -->
  <div id="cart-drawer" class="fixed top-0 right-0 h-full w-full max-w-md z-[60] bg-[#081224]/95 backdrop-blur-xl border-l border-cyan-500/25 transform translate-x-full transition-transform duration-300 flex flex-col justify-between p-6">
    <div>
      <div class="flex items-center justify-between pb-4 border-b border-slate-800">
        <h3 class="text-lg font-bold text-white">Carrito de Compras</h3>
        <button onclick="toggleCartDrawer()" class="text-slate-400 hover:text-white text-sm">Cerrar ✕</button>
      </div>
      <div id="cart-items" class="mt-4 space-y-3 max-h-[42vh] overflow-y-auto"></div>
    </div>

    <form onsubmit="submitCheckout(event)" class="pt-4 border-t border-slate-800 space-y-3">
      <div class="flex items-center justify-between text-base font-bold text-white">
        <span>Total</span>
        <span id="cart-total" class="text-cyan-400">$0 ARS</span>
      </div>
      <input name="customer_name" value="<?= $e($_SESSION['client_name'] ?? '') ?>" required placeholder="Tu Nombre y Apellido" class="w-full px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs">
      <input name="customer_email" type="email" value="<?= $e($_SESSION['client_email'] ?? '') ?>" required placeholder="Tu Email para recibir licencia" class="w-full px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs">
      <input name="customer_phone" value="<?= $e($_SESSION['client_phone'] ?? '') ?>" placeholder="Teléfono / WhatsApp" class="w-full px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs">
      <div>
        <label class="block text-[11px] text-slate-400 mb-1">Pasarela de Pago</label>
        <select name="payment_gateway" class="w-full px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs">
          <option value="mercadopago">Mercado Pago (Comisión <?= $e($mpFee) ?>% · Acepta Naranja X)</option>
          <option value="naranjax">Naranja X Directo (Alias: <?= $e($nxAlias) ?>)</option>
          <option value="transferencia">Transferencia Bancaria Directa</option>
        </select>
      </div>
      <button type="submit" class="w-full py-3 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-sm">
        Finalizar Compra
      </button>
    </form>
  </div>

  <script src="/assets/js/bluecode-app.js"></script>
  <script>
    document.getElementById('custom-request-form')?.addEventListener('submit', async function (e) {
      e.preventDefault();
      const fd = new FormData(this);
      const res = await fetch('/api/custom-request', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        localStorage.setItem('bcba_last_ticket', data.ticket_code);
        this.reset();
        window.bcAlert('¡Solicitud Recibida!', 'Tu ticket es ' + data.ticket_code + '. Te notificaremos por aquí apenas respondamos.', 'success');
      } else {
        window.bcAlert('Error', data.error || 'Verificá los datos.', 'error');
      }
    });
  </script>
</body>
</html>
