<?php
require __DIR__ . '/config.php';
$f = basename((string)($_GET['f'] ?? ''));
$ok = preg_match('/^loteria_\d{8}_\d{6}_[a-f0-9]{8}\.jpg$/', $f) && is_file(__DIR__ . '/downloads/' . $f);
if (isset($_GET['dl']) && $ok) {
    header('Content-Type: image/jpeg');
    header('Content-Disposition: attachment; filename="Loteria-Despecho-Kyndryl.jpg"');
    header('Content-Length: ' . filesize(__DIR__ . '/downloads/' . $f));
    readfile(__DIR__ . '/downloads/' . $f);
    exit;
}
if (!$ok) http_response_code(404);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tu carta · <?= htmlspecialchars(EVENTO_NOMBRE) ?></title>
<link rel="icon" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/brand.css?v=<?= filemtime(__DIR__ . '/assets/brand.css') ?>">
<style>main{max-width:460px;margin:0 auto;padding:0 16px 40px}.ph{border-radius:12px;box-shadow:0 18px 50px rgba(61,60,60,.25);width:100%}</style>
</head>
<body class="pattern">
<script src="assets/loader.js"></script>
<header class="topbar"><img class="logo" src="assets/kyndryl-logo-red.svg" alt="Kyndryl"><span class="eyebrow">Lotería del Despecho</span></header>
<main class="stack">
<?php if ($ok): ?>
  <img class="ph" src="downloads/<?= htmlspecialchars($f) ?>" alt="Tu carta de lotería">
  <a class="btn block" href="d.php?f=<?= urlencode($f) ?>&dl=1">⬇ Descargar imagen</a>
  <button class="btn ghost block" id="share" hidden>Compartir</button>
  <p class="muted" style="text-align:center;font-size:.85rem">En iPhone también puedes mantener presionada la imagen y elegir “Guardar en Fotos”.</p>
<?php else: ?>
  <div class="card" style="text-align:center"><h2>Imagen no encontrada</h2><p class="muted">Es posible que ya haya expirado.</p></div>
<?php endif; ?>
</main>
<script>
const b=document.getElementById('share');
if(b&&navigator.canShare){b.hidden=false;b.onclick=async()=>{try{const r=await fetch(document.querySelector('.ph').src);const file=new File([await r.blob()],'Loteria-Despecho-Kyndryl.jpg',{type:'image/jpeg'});
if(navigator.canShare({files:[file]}))await navigator.share({files:[file],title:'Mi carta de la Lotería del Despecho'});}catch(e){}}}
</script>
</body>
</html>
