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

    <form method="POST" action="/admin/login" class="space-y-4">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <div>
        <label class="block text-xs text-slate-300 mb-1">Email Institucional</label>
        <input type="email" name="email" required class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
      </div>
      <div>
        <label class="block text-xs text-slate-300 mb-1">Contraseña</label>
        <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white text-sm focus:border-cyan-400 outline-none">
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
