<?php
use App\Services\SecurityService;
$e = [SecurityService::class, 'e'];
$tab = ($activeTab === 'register') ? 'register' : 'login';
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ingresar o Crear Cuenta | Blue Code BA</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="hero-mesh min-h-screen flex items-center justify-center p-4" x-data="{ tab: '<?= $e($tab) ?>' }">
  <div class="glass-card rounded-3xl max-w-md w-full p-8 space-y-6">
    <div class="text-center space-y-2">
      <a href="/"><img src="/assets/img/logo.png" alt="Blue Code BA" class="h-12 mx-auto"></a>
      <h1 class="text-xl font-bold text-white">Portal de Acceso Blue Code BA</h1>
      <p class="text-xs text-slate-400">Ingresá con tu cuenta o registrate para comprar y gestionar tus pedidos</p>
    </div>

    <!-- Switch Login / Registro -->
    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-900/90 border border-slate-800 text-xs font-semibold">
      <button type="button" @click="tab='login'" :class="tab==='login' ? 'bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white' : 'text-slate-400 hover:text-white'" class="py-2 rounded-lg transition">
        Ya tengo cuenta
      </button>
      <button type="button" @click="tab='register'" :class="tab==='register' ? 'bg-gradient-to-r from-[#0A3B75] to-[#0099CC] text-white' : 'text-slate-400 hover:text-white'" class="py-2 rounded-lg transition">
        Crear nuevo usuario
      </button>
    </div>

    <?php if (!empty($error)): ?>
      <div class="p-3 rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs text-center">
        <?= $e($error) ?>
      </div>
    <?php endif; ?>

    <!-- Form Login -->
    <form x-show="tab==='login'" method="POST" action="/ingresar" class="space-y-4">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <div>
        <label class="block text-xs text-slate-300 mb-1">Email</label>
        <input type="email" name="email" required placeholder="tu@email.com" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
      </div>
      <div>
        <label class="block text-xs text-slate-300 mb-1">Contraseña</label>
        <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
      </div>
      <button type="submit" class="w-full py-3 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] shadow-lg shadow-cyan-500/25">
        Ingresar
      </button>
    </form>

    <!-- Form Registro Cliente -->
    <form x-show="tab==='register'" method="POST" action="/registro" class="space-y-3" style="display:none;">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs text-slate-300 mb-1">Nombre *</label>
          <input type="text" name="first_name" required placeholder="Ej: Juan" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
        </div>
        <div>
          <label class="block text-xs text-slate-300 mb-1">Apellido *</label>
          <input type="text" name="last_name" required placeholder="Ej: Pérez" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs text-slate-300 mb-1">Teléfono *</label>
          <input type="text" name="phone" required placeholder="+54 9 11..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
        </div>
        <div>
          <label class="block text-xs text-slate-300 mb-1">Empresa / Ciudad</label>
          <input type="text" name="organization" placeholder="Opcional" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
        </div>
      </div>
      <div>
        <label class="block text-xs text-slate-300 mb-1">Email *</label>
        <input type="email" name="email" required placeholder="tu@email.com" class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs text-slate-300 mb-1">Contraseña (mín. 8) *</label>
          <input type="password" name="password" minlength="8" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
        </div>
        <div>
          <label class="block text-xs text-slate-300 mb-1">Confirmar *</label>
          <input type="password" name="password_confirm" minlength="8" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
        </div>
      </div>
      <button type="submit" class="w-full py-3 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] shadow-lg shadow-cyan-500/25">
        Registrarme e Ingresar
      </button>
    </form>

    <div class="text-center">
      <a href="/" class="text-xs text-slate-400 hover:text-cyan-400">← Volver al sitio</a>
    </div>
  </div>
</body>
</html>
