<?php
use App\Services\SecurityService;
$e = [SecurityService::class, 'e'];
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Super Admin Dashboard | Blue Code BA</title>
  <meta name="csrf-token" content="<?= $e($csrf) ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="bg-[#060D1A] text-slate-200 min-h-screen" data-notif-role="admin" x-data="{ tab: (location.hash.replace('#tab-','') || 'dashboard') }">

  <!-- Top Glassmorphism Bar -->
  <header class="glass-nav sticky top-0 z-40 px-4 sm:px-8 h-16 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="/assets/img/logo.png" alt="Blue Code BA" class="h-8">
      <span class="hidden sm:inline-block px-3 py-1 rounded-md text-xs font-mono bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">
        <?= $e($user['full_name']) ?>
      </span>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="playBlueCodeChime(); requestNotificationPermission()" class="px-3 py-1.5 rounded-lg text-xs bg-slate-800 border border-slate-700 text-cyan-300 hover:text-white">
        🔔 Probar Alerta Sonora
      </button>
      <a href="/" target="_blank" class="text-xs text-slate-300 hover:text-cyan-400">Ver Sitio ↗</a>
      <a href="/admin/logout" class="px-3 py-1.5 rounded-lg text-xs bg-rose-500/20 text-rose-300 border border-rose-500/30">Salir</a>
    </div>
  </header>

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 grid lg:grid-cols-12 gap-6">
    <!-- Sidebar Navigation -->
    <aside class="lg:col-span-3 space-y-1.5">
      <?php
      $navItems = [
          ['dashboard', '📊 Dashboard & Métricas', 'dashboard'],
          ['products', '📦 Productos (CRUD)', 'products'],
          ['orders', '💳 Ventas & Pasarelas', 'orders'],
          ['demos', '⏱ Demos 15 Días', 'demos'],
          ['requests', '🛠 Desarrollos a Medida', 'custom_requests'],
          ['clients', '🏢 Nuestros Clientes', 'clients'],
          ['about', 'ℹ Sección Nosotros', 'about'],
          ['users', '🔐 Usuarios & RBAC', 'users'],
          ['seo', '🚀 SEO & Posición', 'seo'],
          ['watchdog', '🛡 WatchDog Seguridad', 'watchdog'],
      ];
      foreach ($navItems as [$tKey, $tLabel, $mSlug]):
          if (empty($perms[$mSlug]['view'])) continue;
      ?>
      <button @click="tab='<?= $tKey ?>'; location.hash='tab-<?= $tKey ?>'"
              :class="tab === '<?= $tKey ?>' ? 'bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white font-semibold shadow-lg shadow-cyan-500/15' : 'bg-slate-900/60 text-slate-300 hover:bg-slate-800/80'"
              class="w-full text-left px-4 py-2.5 rounded-xl text-sm transition flex items-center justify-between">
        <span><?= $tLabel ?></span>
        <?php if ($tKey === 'requests' && !empty($metrics['new_custom_requests'])): ?>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400 text-slate-950 animate-pulse"><?= (int) $metrics['new_custom_requests'] ?></span>
        <?php endif; ?>
      </button>
      <?php endforeach; ?>
    </aside>

    <!-- Main Panel -->
    <main class="lg:col-span-9 space-y-6">

      <!-- TAB: DASHBOARD -->
      <section x-show="tab === 'dashboard'" class="space-y-6">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
          <div class="glass-card rounded-2xl p-4">
            <div class="text-xs text-slate-400">Vistas de Página</div>
            <div class="text-2xl font-bold text-white mt-1"><?= number_format($metrics['page_views']) ?></div>
          </div>
          <div class="glass-card rounded-2xl p-4">
            <div class="text-xs text-slate-400">Clicks Totales Web</div>
            <div class="text-2xl font-bold text-cyan-400 mt-1"><?= number_format($metrics['total_clicks']) ?></div>
          </div>
          <div class="glass-card rounded-2xl p-4">
            <div class="text-xs text-slate-400">Ventas Netas (ARS)</div>
            <div class="text-2xl font-bold text-emerald-400 mt-1">$<?= number_format($metrics['net_revenue'], 0, ',', '.') ?></div>
          </div>
          <div @click="tab='requests'; location.hash='tab-requests'" class="glass-card rounded-2xl p-4 cursor-pointer border-amber-400/30">
            <div class="text-xs text-slate-400">Pedidos a Medida (Nuevos)</div>
            <div class="text-2xl font-bold text-amber-400 mt-1"><?= (int) $metrics['custom_requests'] ?> <span class="text-xs font-normal text-amber-300">(<?= (int) $metrics['new_custom_requests'] ?> nuevos)</span></div>
          </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
          <div class="glass-card rounded-2xl p-5">
            <h3 class="text-sm font-semibold text-white mb-3">Embudo de Conversión & Tráfico</h3>
            <div id="chart-funnel" class="h-64"></div>
          </div>
          <div class="glass-card rounded-2xl p-5">
            <h3 class="text-sm font-semibold text-white mb-3">Top Clicks en Elementos de la Web</h3>
            <div class="space-y-2 text-xs">
              <?php if (empty($topClicks)): ?>
                <p class="text-slate-400">Aún no hay clicks registrados. Navegá por el sitio público para ver el conteo en vivo.</p>
              <?php else: foreach ($topClicks as $tc): ?>
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-900/70">
                  <span class="font-mono text-cyan-300"><?= $e($tc['element_id']) ?></span>
                  <span class="font-bold text-white"><?= (int) $tc['hits'] ?> clicks</span>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- TAB: PRODUCTS CRUD -->
      <section x-show="tab === 'products'" class="space-y-6"
               x-data="{ prodForm: { id: 0, sku: '', name: '', category: 'Escritorio (.EXE)', price_ars: '', price_usd: '', demo_type: 'exe', demo_target: '', version: '1.0.0', short_description: '', tech_stack: '', demo_days: 15, image_url: '' }, resetProd() { this.prodForm = { id: 0, sku: '', name: '', category: 'Escritorio (.EXE)', price_ars: '', price_usd: '', demo_type: 'exe', demo_target: '', version: '1.0.0', short_description: '', tech_stack: '', demo_days: 15, image_url: '' }; } }">
        <div id="product-form-box" class="glass-card rounded-2xl p-6">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-white" x-text="prodForm.id > 0 ? 'Editando Producto: ' + prodForm.sku : 'Agregar Nuevo Producto (CRUD Autoajustable)'"></h2>
            <button type="button" x-show="prodForm.id > 0" @click="resetProd()" class="px-3 py-1 rounded-lg text-xs bg-slate-800 text-slate-300 hover:text-white border border-slate-700">
              Cancelar Edición
            </button>
          </div>
          <form method="POST" action="/admin/products/save" enctype="multipart/form-data" class="grid sm:grid-cols-3 gap-3 text-xs">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="id" x-model="prodForm.id">
            <input type="hidden" name="existing_image_url" x-model="prodForm.image_url">
            <input name="sku" x-model="prodForm.sku" placeholder="SKU (ej: BC-NEW-11)" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="name" x-model="prodForm.name" placeholder="Nombre del Producto" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="category" x-model="prodForm.category" placeholder="Categoría" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="price_ars" x-model="prodForm.price_ars" type="number" step="0.01" min="0" placeholder="Precio ARS (0 o vacío = Consultar)" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="price_usd" x-model="prodForm.price_usd" type="number" step="0.01" min="0" placeholder="Precio USD (0 o vacío = Consultar)" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <select name="demo_type" x-model="prodForm.demo_type" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
              <option value="exe">Archivo .EXE</option>
              <option value="zip">Archivo .ZIP</option>
              <option value="web">Acceso Web</option>
              <option value="none">Sin Demo</option>
            </select>
            <input name="demo_target" x-model="prodForm.demo_target" placeholder="Archivo en storage/demos o URL Web" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white sm:col-span-2">
            <input name="version" x-model="prodForm.version" placeholder="Versión" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="tech_stack" x-model="prodForm.tech_stack" placeholder="Stack Tecnológico (opcional)" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white sm:col-span-2">
            <input name="demo_days" x-model="prodForm.demo_days" type="number" min="1" placeholder="Días Trial" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <div class="sm:col-span-3 flex flex-wrap items-center gap-3 p-3 rounded-xl bg-slate-900/80 border border-slate-700/80">
              <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] text-slate-300 mb-1">Captura de pantalla del producto (PNG, JPG o WebP — máx. 5MB)</label>
                <input type="file" name="product_image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-500/20 file:text-cyan-300">
              </div>
              <template x-if="prodForm.image_url">
                <div class="flex items-center gap-2">
                  <img :src="prodForm.image_url" alt="Vista previa" class="h-12 w-20 object-contain bg-slate-950 p-0.5 rounded-lg border border-cyan-500/40">
                  <span class="text-[11px] text-emerald-400">Imagen actual</span>
                </div>
              </template>
            </div>
            <input name="short_description" x-model="prodForm.short_description" placeholder="Descripción corta" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white sm:col-span-3">
            <button type="submit" class="sm:col-span-3 py-2.5 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC]" x-text="prodForm.id > 0 ? 'Actualizar Producto' : 'Guardar Producto'"></button>
          </form>
        </div>

        <div class="glass-card rounded-2xl p-6 overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-slate-400 border-b border-slate-800">
              <tr><th class="py-2">Img</th><th>SKU</th><th>Producto</th><th>Demo</th><th>Precio ARS</th><th>Acciones</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
              <?php foreach ($products as $p):
                $prodJson = htmlspecialchars(json_encode([
                    'id' => (int) $p['id'],
                    'sku' => $p['sku'],
                    'name' => $p['name'],
                    'category' => $p['category'],
                    'price_ars' => (float) $p['price_ars'],
                    'price_usd' => (float) $p['price_usd'],
                    'demo_type' => $p['demo_type'],
                    'demo_target' => (string) ($p['demo_target'] ?? ''),
                    'version' => $p['version'],
                    'tech_stack' => (string) ($p['tech_stack'] ?? ''),
                    'demo_days' => (int) $p['demo_days'],
                    'short_description' => $p['short_description'],
                    'image_url' => (string) ($p['image_url'] ?? ''),
                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
              ?>
              <tr>
                <td class="py-2">
                  <?php if (!empty($p['image_url'])): ?>
                    <img src="<?= $e($p['image_url']) ?>" alt="" class="w-12 h-8 object-contain bg-slate-950 p-0.5 rounded-md border border-slate-700">
                  <?php else: ?>
                    <div class="w-12 h-8 rounded-md bg-slate-800 border border-slate-700 flex items-center justify-center text-[10px] text-slate-500">—</div>
                  <?php endif; ?>
                </td>
                <td class="py-2.5 font-mono text-cyan-400"><?= $e($p['sku']) ?></td>
                <td class="font-semibold text-white"><?= $e($p['name']) ?></td>
                <td><?= $e($p['demo_type']) ?> (<?= (int) $p['demo_days'] ?>d)</td>
                <td><?= (float) $p['price_ars'] > 0 ? '$' . number_format((float) $p['price_ars'], 0, ',', '.') : '<span class="text-cyan-400 font-semibold">Consultar</span>' ?></td>
                <td class="space-x-3 whitespace-nowrap">
                  <button type="button" @click='prodForm = <?= $prodJson ?>; document.getElementById("product-form-box").scrollIntoView({behavior:"smooth"})' class="text-cyan-400 hover:underline font-semibold">
                    Editar
                  </button>
                  <form method="POST" action="/admin/products/delete" class="inline">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button class="text-rose-400 hover:underline">Eliminar</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- TAB: ORDERS & GATEWAYS -->
      <section x-show="tab === 'orders'" class="glass-card rounded-2xl p-6 space-y-5">
        <h2 class="text-lg font-bold text-white">Ventas, Detalle de Compras y Pasarelas</h2>
        <div class="grid sm:grid-cols-4 gap-4 text-xs">
          <div class="p-3 rounded-xl bg-slate-900/70">Bruto: <strong class="text-white">$<?= number_format($metrics['gross_revenue'], 2, ',', '.') ?></strong></div>
          <div class="p-3 rounded-xl bg-slate-900/70">Comisiones Pasarela: <strong class="text-amber-400">$<?= number_format($metrics['gateway_fees'], 2, ',', '.') ?></strong></div>
          <div class="p-3 rounded-xl bg-slate-900/70">Neto Real: <strong class="text-emerald-400">$<?= number_format($metrics['net_revenue'], 2, ',', '.') ?></strong></div>
          <div class="p-3 rounded-xl bg-slate-900/70">Rechazadas (excluidas): <strong class="text-rose-400"><?= (int) ($metrics['orders_rejected'] ?? 0) ?></strong></div>
        </div>
        <div class="space-y-4">
          <?php if (empty($orders)): ?>
            <p class="text-xs text-slate-400">Aún no hay compras registradas.</p>
          <?php else: foreach ($orders as $o):
            $items = $orderItemsMap[(int) $o['id']] ?? [];
            $oBadge = $o['status'] === 'approved'
                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40'
                : ($o['status'] === 'rejected' ? 'bg-rose-500/20 text-rose-300 border-rose-400/40' : 'bg-amber-500/20 text-amber-300 border-amber-400/40');
            $oLabel = $o['status'] === 'approved' ? 'Aprobada' : ($o['status'] === 'rejected' ? 'Rechazada' : 'Pendiente');
          ?>
          <div class="p-4 rounded-xl bg-slate-900/75 border border-slate-800 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <strong class="font-mono text-cyan-300 text-sm"><?= $e($o['order_code']) ?></strong>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $oBadge ?>"><?= $oLabel ?></span>
              </div>
              <span class="text-slate-400"><?= $e($o['created_at']) ?></span>
            </div>

            <div class="grid sm:grid-cols-2 gap-3 p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
              <div>
                <div class="text-slate-400 text-[11px]">Cliente</div>
                <div class="text-white font-semibold"><?= $e($o['customer_name']) ?></div>
                <div class="text-slate-300"><?= $e($o['customer_email']) ?><?= !empty($o['customer_phone']) ? ' · ' . $e($o['customer_phone']) : '' ?></div>
              </div>
              <div>
                <div class="text-slate-400 text-[11px]">Pago & Totales</div>
                <div class="text-white"><?= $e($o['payment_condition']) ?></div>
                <div>Bruto: <strong>$<?= number_format((float) $o['gross_amount'], 0, ',', '.') ?></strong> · Comisión: <span class="text-amber-400">$<?= number_format((float) $o['gateway_fee'], 0, ',', '.') ?></span> · Neto: <strong class="text-emerald-400">$<?= number_format((float) $o['net_amount'], 0, ',', '.') ?></strong></div>
              </div>
            </div>

            <?php if ($items): ?>
            <div class="space-y-1">
              <div class="text-[11px] text-slate-400">Productos incluidos:</div>
              <?php foreach ($items as $it): ?>
                <div class="flex justify-between text-slate-200 bg-slate-800/50 px-3 py-1.5 rounded-md">
                  <span><?= (int) $it['quantity'] ?>× <?= $e($it['product_name']) ?></span>
                  <span class="font-mono">$<?= number_format((float) $it['subtotal'], 0, ',', '.') ?> ARS</span>
                </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="flex flex-wrap gap-2 pt-1">
              <form method="POST" action="/admin/orders/status" class="inline">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                <input type="hidden" name="status" value="approved">
                <button class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition">✓ Aceptar Compra</button>
              </form>
              <form method="POST" action="/admin/orders/status" class="inline">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                <input type="hidden" name="status" value="rejected">
                <button class="px-3.5 py-1.5 rounded-lg bg-rose-600/80 hover:bg-rose-500 text-white font-semibold transition">✕ Rechazar Compra</button>
              </form>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </section>

      <!-- TAB: DEMOS 15 DIAS -->
      <section x-show="tab === 'demos'" class="glass-card rounded-2xl p-6 overflow-x-auto">
        <h2 class="text-lg font-bold text-white mb-4">Licencias Demo Emitidas (Validez 15 Días)</h2>
        <table class="w-full text-xs text-left">
          <thead class="text-slate-400 border-b border-slate-800">
            <tr><th class="py-2">Token</th><th>Producto</th><th>Solicitante</th><th>Vence</th><th>Descargas</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-800/70">
            <?php foreach ($demos as $d): ?>
            <tr>
              <td class="py-2 font-mono text-cyan-300"><?= $e($d['license_token']) ?></td>
              <td><?= $e($d['product_name']) ?></td>
              <td><?= $e($d['requester_name']) ?> (<?= $e($d['requester_email']) ?>)</td>
              <td><?= $e($d['expires_at']) ?></td>
              <td><?= (int) $d['download_count'] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>

      <!-- TAB: CUSTOM REQUESTS -->
      <section x-show="tab === 'requests'" class="glass-card rounded-2xl p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-lg font-bold text-white">Pedidos de Desarrollos Personalizados</h2>
          <span class="text-xs text-slate-400">Sin leer (Nuevos): <strong class="text-amber-400"><?= (int) $metrics['new_custom_requests'] ?></strong></span>
        </div>
        <?php
        $statusMap = [
            'nuevo'         => ['label' => 'Nuevo (Sin leer)', 'badge' => 'bg-amber-500/20 text-amber-300 border-amber-400/50', 'bg' => '#78350F'],
            'respondido'    => ['label' => 'Respondido',       'badge' => 'bg-cyan-500/20 text-cyan-300 border-cyan-400/50',     'bg' => '#164E63'],
            'comunicarse'   => ['label' => 'Comunicarse',      'badge' => 'bg-rose-500/20 text-rose-300 border-rose-400/50',     'bg' => '#881337'],
            'en_analisis'   => ['label' => 'En Análisis',      'badge' => 'bg-indigo-500/20 text-indigo-300 border-indigo-400/50','bg' => '#312E81'],
            'presupuestado' => ['label' => 'Presupuestado',    'badge' => 'bg-orange-500/20 text-orange-300 border-orange-400/50','bg' => '#7C2D12'],
            'aprobado'      => ['label' => 'Aprobado',         'badge' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/50','bg' => '#064E3B'],
            'en_desarrollo' => ['label' => 'En Desarrollo',    'badge' => 'bg-blue-500/20 text-blue-300 border-blue-400/50',     'bg' => '#1E3A8A'],
            'entregado'     => ['label' => 'Entregado',        'badge' => 'bg-teal-500/20 text-teal-300 border-teal-400/50',     'bg' => '#134E4A'],
            'desestimar'    => ['label' => 'Desestimar',       'badge' => 'bg-slate-500/25 text-slate-300 border-slate-400/50',  'bg' => '#334155'],
        ];
        foreach ($customRequests as $cr):
            $stMeta = $statusMap[$cr['status']] ?? $statusMap['nuevo'];
        ?>
        <form method="POST" action="/admin/requests/reply" class="p-4 rounded-xl bg-slate-900/70 border border-slate-800 space-y-2 text-xs">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="request_id" value="<?= (int) $cr['id'] ?>">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <strong class="text-cyan-300 font-mono"><?= $e($cr['ticket_code']) ?> — <?= $e($cr['client_name']) ?> (<?= $e($cr['organization']) ?>)</strong>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $stMeta['badge'] ?>">
                <?= $e($stMeta['label']) ?>
              </span>
            </div>
            <span class="text-slate-400"><?= $e($cr['project_type']) ?> · <?= $e($cr['budget_range']) ?></span>
          </div>
          <p class="text-slate-300"><?= $e($cr['description']) ?></p>
          <div class="flex flex-wrap gap-2 pt-2">
            <select name="status" class="px-3 py-1.5 rounded-lg font-semibold border <?= $stMeta['badge'] ?> outline-none">
              <?php foreach ($statusMap as $stKey => $stInfo): ?>
                <option value="<?= $stKey ?>" style="background-color: <?= $stInfo['bg'] ?>; color: #FFFFFF;" <?= $cr['status'] === $stKey ? 'selected' : '' ?>>
                  <?= $e($stInfo['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input name="reply_message" placeholder="Enviar mensaje al cliente (dispara alerta sonora)..." class="flex-1 min-w-[200px] px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white">
            <button class="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-semibold transition">Actualizar / Notificar</button>
          </div>
        </form>
        <?php endforeach; ?>
      </section>

      <!-- TAB: CLIENTS -->
      <section x-show="tab === 'clients'" class="space-y-6"
               x-data="{
                 clientQuery: '',
                 selectedClient: null,
                 clientForm: { id: 0, name: '', sector: '', location: '', project_name: '', website_url: '', badge_text: '', sort_order: 10, description: '' },
                 resetClient() { this.clientForm = { id: 0, name: '', sector: '', location: '', project_name: '', website_url: '', badge_text: '', sort_order: 10, description: '' }; },
                 matchesClient(txt) {
                   const q = this.clientQuery.trim().toLowerCase();
                   return !q || txt.toLowerCase().includes(q);
                 }
               }">
        <div id="client-form-box" class="glass-card rounded-2xl p-6 space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-white" x-text="clientForm.id > 0 ? 'Editando Cliente: ' + clientForm.name : 'Nuestros Clientes (Alta / Edición)'"></h2>
            <button type="button" x-show="clientForm.id > 0" @click="resetClient()" class="px-3 py-1 rounded-lg text-xs bg-slate-800 text-slate-300 hover:text-white border border-slate-700">
              Cancelar Edición
            </button>
          </div>
          <form method="POST" action="/admin/clients/save" class="grid sm:grid-cols-3 gap-3 text-xs">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="id" x-model="clientForm.id">
            <input name="name" x-model="clientForm.name" placeholder="Nombre Institución / Empresa" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="sector" x-model="clientForm.sector" placeholder="Rubro / Sector" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="location" x-model="clientForm.location" placeholder="Ubicación" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="project_name" x-model="clientForm.project_name" placeholder="Proyecto / Software" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="website_url" x-model="clientForm.website_url" placeholder="URL (opcional)" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="badge_text" x-model="clientForm.badge_text" placeholder="Etiqueta" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <textarea name="description" x-model="clientForm.description" placeholder="Descripción del caso de éxito" required class="sm:col-span-3 px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white"></textarea>
            <button type="submit" class="sm:col-span-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-semibold transition" x-text="clientForm.id > 0 ? 'Actualizar Cliente' : 'Agregar Cliente'"></button>
          </form>
        </div>

        <div class="glass-card rounded-2xl p-6 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-bold text-white">Directorio y Búsqueda de Clientes</h3>
              <p class="text-xs text-slate-400">Total registrados: <strong class="text-cyan-400"><?= count($clients) ?></strong></p>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-80">
              <input type="search" x-model="clientQuery" placeholder="Buscar por nombre, rubro, proyecto o ciudad..." class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white focus:border-cyan-400 outline-none">
              <button type="button" x-show="clientQuery" @click="clientQuery = ''" class="px-2.5 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs">✕</button>
            </div>
          </div>

          <template x-if="selectedClient">
            <div class="p-4 rounded-xl bg-slate-950/80 border border-cyan-500/40 space-y-2 text-xs">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30" x-text="selectedClient.badge_text || selectedClient.sector"></span>
                  <h4 class="text-sm font-bold text-white mt-1.5" x-text="selectedClient.name"></h4>
                  <p class="text-slate-400" x-text="selectedClient.sector + (selectedClient.location ? ' · ' + selectedClient.location : '')"></p>
                </div>
                <button type="button" @click="selectedClient = null" class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 hover:text-white">Cerrar</button>
              </div>
              <div class="grid sm:grid-cols-2 gap-2 pt-2 border-t border-slate-800">
                <div><span class="text-slate-400">Proyecto / Software:</span> <strong class="text-white" x-text="selectedClient.project_name"></strong></div>
                <div>
                  <span class="text-slate-400">Sitio Web:</span>
                  <template x-if="selectedClient.website_url">
                    <a :href="selectedClient.website_url" target="_blank" class="text-cyan-400 hover:underline break-all" x-text="selectedClient.website_url"></a>
                  </template>
                  <template x-if="!selectedClient.website_url">
                    <span class="text-slate-500">No informado</span>
                  </template>
                </div>
              </div>
              <p class="text-slate-300 leading-relaxed pt-1" x-text="selectedClient.description"></p>
            </div>
          </template>

          <?php if (empty($clients)): ?>
            <p class="text-xs text-slate-400">Aún no hay clientes cargados.</p>
          <?php else: ?>
          <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
              <thead class="text-slate-400 border-b border-slate-800">
                <tr>
                  <th class="py-2">Cliente / Institución</th>
                  <th>Sector</th>
                  <th>Ubicación</th>
                  <th>Proyecto</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php foreach ($clients as $c):
                  $cJson = htmlspecialchars(json_encode([
                      'id' => (int) $c['id'],
                      'name' => $c['name'],
                      'sector' => $c['sector'],
                      'location' => (string) ($c['location'] ?? ''),
                      'project_name' => $c['project_name'],
                      'website_url' => (string) ($c['website_url'] ?? ''),
                      'badge_text' => (string) ($c['badge_text'] ?? ''),
                      'sort_order' => (int) ($c['sort_order'] ?? 10),
                      'description' => $c['description'],
                  ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                  $searchBlob = htmlspecialchars(
                      $c['name'] . ' ' . $c['sector'] . ' ' . ($c['location'] ?? '') . ' ' . $c['project_name'] . ' ' . ($c['badge_text'] ?? '') . ' ' . $c['description'],
                      ENT_QUOTES,
                      'UTF-8'
                  );
                ?>
                <tr x-show="matchesClient('<?= $searchBlob ?>')">
                  <td class="py-2.5 font-semibold text-white">
                    <?= $e($c['name']) ?>
                    <?php if (!empty($c['badge_text'])): ?>
                      <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-cyan-500/15 text-cyan-300 border border-cyan-500/30"><?= $e($c['badge_text']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-slate-300"><?= $e($c['sector']) ?></td>
                  <td class="text-slate-400"><?= $e($c['location'] ?: '—') ?></td>
                  <td class="text-cyan-300"><?= $e($c['project_name']) ?></td>
                  <td class="space-x-3 whitespace-nowrap">
                    <button type="button" @click='selectedClient = <?= $cJson ?>' class="text-emerald-400 hover:underline font-semibold">Ver</button>
                    <button type="button" @click='clientForm = <?= $cJson ?>; document.getElementById("client-form-box").scrollIntoView({behavior:"smooth"})' class="text-cyan-400 hover:underline font-semibold">Editar</button>
                    <form method="POST" action="/admin/clients/delete" class="inline" onsubmit="return confirm('¿Eliminar este cliente?');">
                      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button class="text-rose-400 hover:underline">Eliminar</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- TAB: ABOUT CRUD -->
      <section x-show="tab === 'about'" class="glass-card rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white mb-4">Editar Sección "Nosotros"</h2>
        <form method="POST" action="/admin/about/save" class="space-y-3 text-xs">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input name="title" value="<?= $e($about['title'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
          <input name="subtitle" value="<?= $e($about['subtitle'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
          <textarea name="content" rows="7" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white"><?= $e($about['content'] ?? '') ?></textarea>
          <button class="px-6 py-2.5 rounded-xl bg-cyan-600 text-white font-semibold">Guardar Sección Nosotros</button>
        </form>
      </section>

      <!-- TAB: USERS & RBAC -->
      <section x-show="tab === 'users'" class="glass-card rounded-2xl p-6 space-y-6">
        <h2 class="text-lg font-bold text-white">Crear Usuario y Asignar Permisos por Módulo (RBAC)</h2>
        <form method="POST" action="/admin/users/save" class="space-y-4 text-xs">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <div class="grid sm:grid-cols-4 gap-3">
            <input name="full_name" placeholder="Nombre Completo" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="email" type="email" placeholder="Email" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="password" type="password" placeholder="Contraseña (min 8)" required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
            <input name="role_label" placeholder="Rol (ej: Ventas)" value="Operador" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white">
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left">
              <thead class="text-slate-400 border-b border-slate-800">
                <tr><th class="py-2">Módulo</th><th>Ver</th><th>Crear</th><th>Editar</th><th>Eliminar</th><th>Exportar</th></tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php foreach ($modules as $m): $mid = (int) $m['id']; ?>
                <tr>
                  <td class="py-2 font-semibold text-white"><?= $e($m['name']) ?></td>
                  <td><input type="checkbox" name="perms[<?= $mid ?>][view]" value="1" checked></td>
                  <td><input type="checkbox" name="perms[<?= $mid ?>][create]" value="1"></td>
                  <td><input type="checkbox" name="perms[<?= $mid ?>][edit]" value="1"></td>
                  <td><input type="checkbox" name="perms[<?= $mid ?>][delete]" value="1"></td>
                  <td><input type="checkbox" name="perms[<?= $mid ?>][export]" value="1"></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <button class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white font-semibold">Crear Usuario con Permisos</button>
        </form>
      </section>

      <!-- TAB: SEO & POSITION -->
      <section x-show="tab === 'seo'" class="glass-card rounded-2xl p-6 space-y-4">
        <h2 class="text-lg font-bold text-white">SEO Position, Meta Descriptions & Score</h2>
        <?php foreach ($seoList as $seo): ?>
        <form method="POST" action="/admin/seo/save" class="p-4 rounded-xl bg-slate-900/70 border border-slate-800 space-y-2 text-xs">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="id" value="<?= (int) $seo['id'] ?>">
          <div class="flex justify-between items-center">
            <strong class="text-cyan-400 font-mono">URL: <?= $e($seo['page_slug']) ?></strong>
            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300">SEO Score: <?= (int) $seo['seo_score'] ?>/100 · Posición Google #<?= (int) $seo['current_position'] ?></span>
          </div>
          <input name="meta_title" value="<?= $e($seo['meta_title']) ?>" class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white">
          <textarea name="meta_description" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white"><?= $e($seo['meta_description']) ?></textarea>
          <div class="grid sm:grid-cols-3 gap-2">
            <input name="focus_keyword" value="<?= $e($seo['focus_keyword']) ?>" placeholder="Focus Keyword" class="px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white">
            <input name="meta_keywords" value="<?= $e($seo['meta_keywords']) ?>" placeholder="Keywords" class="px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white">
            <input name="current_position" type="number" value="<?= (int) $seo['current_position'] ?>" placeholder="Posición" class="px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white">
          </div>
          <button class="px-4 py-1.5 rounded-lg bg-cyan-600 text-white font-semibold">Recalcular Score & Guardar</button>
        </form>
        <?php endforeach; ?>
      </section>

      <!-- TAB: WATCHDOG SECURITY -->
      <section x-show="tab === 'watchdog'" class="space-y-6">
        <div class="glass-card rounded-2xl p-6">
          <h2 class="text-lg font-bold text-white mb-3">WatchDog — Integridad de Archivos Core (SHA-256)</h2>
          <div class="grid sm:grid-cols-2 gap-3 text-xs">
            <?php foreach ($integrity as $f): ?>
            <div class="p-3 rounded-xl bg-slate-900/70 border border-slate-800 flex justify-between">
              <span class="font-mono text-white"><?= $e($f['file']) ?></span>
              <span class="text-emerald-400 font-mono"><?= $e($f['sha256']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="glass-card rounded-2xl p-6">
          <h3 class="text-sm font-bold text-white mb-3">IPs Bloqueadas por WatchDog</h3>
          <?php if (empty($blockedList)): ?>
            <p class="text-xs text-emerald-400">Sin amenazas activas. Ninguna IP bloqueada actualmente.</p>
          <?php else: foreach ($blockedList as $b): ?>
            <div class="flex items-center justify-between p-2.5 rounded-lg bg-rose-950/30 border border-rose-500/30 text-xs mb-2">
              <span><strong><?= $e($b['ip_address']) ?></strong> — <?= $e($b['reason']) ?> (hasta <?= $e($b['blocked_until']) ?>)</span>
              <form method="POST" action="/admin/watchdog/unblock">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <button class="text-cyan-400 hover:underline">Desbloquear</button>
              </form>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <div class="glass-card rounded-2xl p-6 overflow-x-auto">
          <h3 class="text-sm font-bold text-white mb-3">Logs Forenses Recientes</h3>
          <table class="w-full text-xs text-left">
            <thead class="text-slate-400 border-b border-slate-800">
              <tr><th class="py-2">Severidad</th><th>Evento</th><th>IP</th><th>Detalle</th><th>Fecha</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
              <?php foreach ($securityLogs as $sl): ?>
              <tr>
                <td class="py-2 font-mono <?= $sl['severity'] === 'critical' ? 'text-rose-400' : 'text-cyan-300' ?>"><?= $e($sl['severity']) ?></td>
                <td class="font-mono"><?= $e($sl['event_code']) ?></td>
                <td><?= $e($sl['ip_address']) ?></td>
                <td><?= $e($sl['details']) ?></td>
                <td class="text-slate-400"><?= $e($sl['created_at']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

    </main>
  </div>

  <script src="/assets/js/bluecode-app.js"></script>
  <script>
    if (window.ApexCharts) {
      new ApexCharts(document.querySelector('#chart-funnel'), {
        chart: { type: 'bar', height: 240, toolbar: { show: false }, foreColor: '#94A3B8' },
        series: [{ name: 'Eventos', data: [<?= $metrics['page_views'] ?>, <?= $metrics['total_clicks'] ?>, <?= $metrics['cart_adds'] ?>, <?= $metrics['orders_count'] ?>, <?= $metrics['demos_total'] ?>] }],
        xaxis: { categories: ['Vistas', 'Clicks', 'Carrito', 'Ventas', 'Demos 15d'] },
        colors: ['#0099CC'],
        plotOptions: { bar: { borderRadius: 6 } },
        grid: { borderColor: '#1E293B' }
      }).render();
    }
  </script>
</body>
</html>
