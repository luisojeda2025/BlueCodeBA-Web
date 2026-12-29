<?php
use App\Services\SecurityService;
$e = [SecurityService::class, 'e'];
$name = $product['name'] ?? 'Demo Web Blue Code BA';
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Demo Web 15 Días — <?= $e($name) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="bg-[#060D1A] text-slate-200 min-h-screen flex flex-col items-center justify-center p-6">
  <div class="glass-card rounded-3xl max-w-2xl w-full p-8 space-y-6 text-center">
    <img src="/assets/img/logo.png" alt="Blue Code BA" class="h-12 mx-auto">
    <span class="inline-block px-3 py-1 rounded-full text-xs font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
      DEMO WEB ACTIVA · TRIAL 15 DÍAS · TOKEN <?= $trialToken ?>
    </span>
    <h1 class="text-2xl sm:text-3xl font-bold text-white"><?= $e($name) ?></h1>
    <p class="text-sm text-slate-300"><?= $e($product['description'] ?? 'Entorno de demostración web interactivo habilitado por 15 días.') ?></p>
    <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 text-xs text-slate-400">
      Entorno Sandbox de Demostración Web listo para pruebas funcionales y evaluación técnica.
    </div>
    <a href="/#productos" class="inline-flex px-6 py-3 rounded-xl font-semibold text-white bg-gradient-to-r from-[#0A3B75] to-[#0099CC]">
      Volver al Catálogo
    </a>
  </div>
</body>
</html>
