<?php
use App\Services\SecurityService;
$e = [SecurityService::class, 'e'];
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Super Admin Login | Blue Code BA</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="hero-mesh min-h-screen flex items-center justify-center p-4">
  <div class="glass-card rounded-3xl max-w-md w-full p-8 space-y-6">
    <div class="text-center space-y-3">
      <img src="/assets/img/logo.png" alt="Blue Code BA" class="h-14 mx-auto">
      <h1 class="text-xl font-bold text-white">Acceso Super Admin</h1>
      <p class="text-xs text-cyan-400 font-mono">Protegido por BlueCodeBA WatchDog</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="p-3 rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs text-center">
        <?= $e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/admin/login" class="space-y-4" x-data="{ showUser: true, showPass: false }">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <div>
        <label class="block text-xs text-slate-300 mb-1">Email Institucional</label>
        <div class="relative">
          <input :type="showUser ? 'email' : 'password'" name="email" required class="w-full pl-4 pr-11 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
          <button type="button" @click="showUser = !showUser" title="Mostrar / ocultar usuario" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-cyan-400">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <div>
        <label class="block text-xs text-slate-300 mb-1">Contraseña</label>
        <div class="relative">
          <input :type="showPass ? 'text' : 'password'" name="password" required class="w-full pl-4 pr-11 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
          <button type="button" @click="showPass = !showPass" title="Mostrar / ocultar contraseña" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-cyan-400">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="w-full py-3 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC] shadow-lg shadow-cyan-500/25">
        Ingresar al Panel
      </button>
    </form>

    <div class="text-center">
      <a href="/" class="text-xs text-slate-400 hover:text-cyan-400">← Volver al sitio público</a>
    </div>
  </div>
</body>
</html>
