<?php
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/cartas.php';
admin_gate('Foto IA');
$files = glob(__DIR__ . '/downloads/loteria_*.jpg') ?: [];
usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
$stats = [];
if (USAR_DB) {
    try { $stats = db()->query("SELECT carta, COUNT(*) n FROM foto_generaciones GROUP BY carta ORDER BY n DESC")->fetchAll(PDO::FETCH_KEY_PAIR); } catch (Throwable $e) {}
}
$cartas = cartas();
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Galería · <?= h(EVENTO_NOMBRE) ?></title>
<link rel="icon" href="assets/favicon.svg"><link rel="stylesheet" href="assets/brand.css?v=<?= filemtime(__DIR__ . '/assets/brand.css') ?>">
<style>main{max-width:1200px;margin:0 auto;padding:0 16px 60px}.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}.g a{display:block}.g img{border-radius:8px;width:100%}.g span{font-size:.8rem;color:var(--muted)}</style>
</head>
<body>
<header class="topbar"><img class="logo" src="assets/kyndryl-logo-red.svg" alt="Kyndryl"><div class="row"><a class="btn ghost sm" href="index.php">Kiosco</a><a class="btn ghost sm" href="?salir=1">Salir</a></div></header>
<main class="stack">
  <div><p class="eyebrow">Administrador</p><h1>Galería · <?= count($files) ?> cartas</h1></div>
  <?php if ($stats): ?><div class="row"><?php foreach ($stats as $n => $c): ?><span class="pill"><?= h($cartas[$n]['titulo'] ?? $n) ?>: <?= (int)$c ?></span><?php endforeach; ?></div><?php endif; ?>
  <div class="g">
    <?php foreach (array_slice($files, 0, 300) as $f): $b = basename($f); ?>
      <a href="d.php?f=<?= urlencode($b) ?>" target="_blank"><img loading="lazy" src="downloads/<?= h($b) ?>" alt=""><span><?= date('d/m H:i', filemtime($f)) ?></span></a>
    <?php endforeach; ?>
  </div>
</main>
</body>
</html>
