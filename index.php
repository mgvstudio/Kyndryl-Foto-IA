<?php
require __DIR__ . '/config.php';
require __DIR__ . '/inc/cartas.php';
$cartas = cartas();
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars(EVENTO_NOMBRE) ?> · Kyndryl</title>
<link rel="icon" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/brand.css?v=<?= filemtime(__DIR__ . '/assets/brand.css') ?>">
<script src="assets/qrious.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<style>
.screen{display:none;min-height:calc(100vh - 70px);padding:10px 16px 40px;flex-direction:column;align-items:center;justify-content:center;text-align:center}
.screen.active{display:flex}
.display span{color:var(--rojo)}
.lead{max-width:620px;color:var(--muted);font-size:1.1rem;margin:16px auto 28px}
.cards{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;width:100%;max-width:1100px;margin:22px 0}
.lcard{background:var(--blanco);color:var(--bosque);border:6px solid var(--blanco);outline:3px solid var(--bosque);outline-offset:-9px;border-radius:10px;
  aspect-ratio:2/3;display:flex;flex-direction:column;cursor:pointer;transition:transform .15s,box-shadow .15s;position:relative;padding:12px 8px 8px;user-select:none}
.lcard:hover{transform:translateY(-4px)}
.lcard{box-shadow:0 8px 24px rgba(61,60,60,.14)}
.lcard .num{position:absolute;top:12px;left:12px;font-weight:500;color:var(--rojo);font-size:1.05rem;border:2px solid var(--bosque);padding:0 7px;background:#fff}
.lcard .art{flex:1;display:grid;place-items:center;font-size:clamp(2.2rem,4.4vw,3.4rem);background:var(--acento-suave);margin:4px 4px 0;border:2px solid var(--bosque)}
.lcard .tt{font-size:clamp(.78rem,1.2vw,.98rem);font-weight:500;padding:8px 2px 4px;line-height:1.1;min-height:2.6em;display:grid;place-items:center}
.lcard.sel{box-shadow:0 0 0 5px var(--acento),0 14px 40px rgba(255,70,45,.3);transform:scale(1.04)}
.lcard.sel:after{content:'✓';position:absolute;top:-12px;right:-12px;width:34px;height:34px;border-radius:50%;background:var(--acento);color:#fff;display:grid;place-items:center;font-weight:500}
.preview{position:relative;margin:18px auto}
.preview img{max-height:42vh;border-radius:16px}
.preview button{position:absolute;top:-12px;right:-12px;width:34px;height:34px;border-radius:50%;border:0;background:var(--rojo);color:#fff;font-size:1.2rem;cursor:pointer}
.result{display:flex;gap:40px;align-items:center;justify-content:center;flex-wrap:wrap;margin-top:18px}
.result img{max-height:74vh;max-width:min(92vw,470px);border-radius:12px;box-shadow:0 24px 60px rgba(61,60,60,.28)}
.qrbox{background:#fff;border:1px solid var(--line);box-shadow:var(--sombra);color:var(--text);border-radius:20px;padding:22px;max-width:280px}
.qrbox canvas{width:220px;height:220px;display:block;margin:12px auto}
.modal{position:fixed;inset:0;background:rgba(31,30,30,.6);z-index:100;display:none;align-items:center;justify-content:center;padding:16px}
.modal.open{display:flex}
.modal .card{max-width:680px;max-height:90vh;overflow:auto;text-align:left}
.modal li{margin:0 0 10px 18px;color:var(--muted)}
#camBox{position:relative;text-align:center}
#camVideo{max-width:92vw;max-height:70vh;border-radius:16px;background:#000;transform:scaleX(-1)}
#count{color:#fff;position:absolute;inset:0;display:none;place-items:center;font-size:9rem;font-weight:300;text-shadow:0 0 30px rgba(0,0,0,.7);pointer-events:none}
#loading{position:fixed;inset:0;background:rgba(255,255,255,.97);z-index:200;display:none;flex-direction:column;gap:22px;align-items:center;justify-content:center;text-align:center;padding:16px}
#loading .flip{width:150px;height:225px;perspective:800px}
#loading .flip div{box-shadow:0 14px 40px rgba(255,70,45,.25);width:100%;height:100%;background:var(--blanco);border:6px solid var(--blanco);outline:3px solid var(--bosque);outline-offset:-9px;border-radius:10px;display:grid;place-items:center;font-size:4rem;animation:flip 1.4s ease-in-out infinite}
@keyframes flip{0%{transform:rotateY(0)}50%{transform:rotateY(180deg)}100%{transform:rotateY(360deg)}}
#loadMsg{font-size:1.4rem;font-weight:300}
.foot{position:fixed;bottom:14px;left:0;right:0;text-align:center;font-size:.75rem;color:var(--muted);pointer-events:none}
@media(max-width:900px){.cards{grid-template-columns:repeat(4,1fr)}}
@media(max-width:560px){.cards{grid-template-columns:repeat(3,1fr);gap:10px}}
</style>
</head>
<body class="pattern" oncontextmenu="return false">
<script src="assets/loader.js"></script>
<header class="topbar"><img class="logo" src="assets/kyndryl-logo-red.svg" alt="Kyndryl"><span class="eyebrow">Foto con IA</span></header>

<!-- 1. Bienvenida -->
<section class="screen active" id="s-welcome">
  <img class="banner" src="assets/banner.jpg" alt="La Última y Nos Vamos · End of Year 2026" style="max-width:600px;margin-bottom:24px">
  <p class="eyebrow">Activación Kyndryl</p>
  <h1 class="display" style="margin-top:10px">Lotería del <span>Despecho</span></h1>
  <p class="lead">Elige tu carta, tómate una foto y la inteligencia artificial te convertirá en una carta de lotería despechada. Al final escanea el código QR para descargarla.</p>
  <div class="card stack" style="max-width:460px;width:100%">
    <label class="check" style="justify-content:center"><input type="checkbox" id="terms"><span>Acepto los <a href="#" id="openTerms">términos y condiciones</a></span></label>
    <button class="btn block" id="bStart" disabled>Comenzar</button>
  </div>
</section>

<!-- 2. Carta -->
<section class="screen" id="s-card">
  <p class="eyebrow">Paso 1 de 2</p>
  <h1>¿Qué carta <span class="accent">eres hoy</span>?</h1>
  <div class="cards" id="cards">
    <?php foreach ($cartas as $n => $c): ?>
      <div class="lcard" data-n="<?= $n ?>"><span class="num"><?= $n ?></span><div class="art"><?= $c['emoji'] ?></div><div class="tt"><?= htmlspecialchars($c['titulo']) ?></div></div>
    <?php endforeach; ?>
  </div>
  <div class="row center"><button class="btn ghost" data-go="s-welcome">← Atrás</button><button class="btn" id="bCardNext" disabled>Continuar</button></div>
</section>

<!-- 3. Foto -->
<section class="screen" id="s-photo">
  <p class="eyebrow">Paso 2 de 2</p>
  <h1>Tu <span class="accent">foto</span></h1>
  <p class="muted" style="margin-top:8px">De frente, con buena luz y sin lentes oscuros.</p>
  <div class="preview" id="prevBox" style="display:none"><img id="prevImg" alt=""><button id="bRemove" title="Quitar">×</button></div>
  <div class="row center" style="margin-top:18px">
    <button class="btn" id="bCam">📷 Usar cámara</button>
    <button class="btn ghost" id="bUpload">📁 Subir foto</button>
    <input type="file" id="file" accept="image/*" hidden>
  </div>
  <div class="row center" style="margin-top:22px">
    <button class="btn ghost" data-go="s-card">← Cambiar carta</button>
    <button class="btn verde" id="bGen" disabled>✨ Crear mi carta</button>
  </div>
</section>

<!-- 4. Resultado -->
<section class="screen" id="s-result">
  <h1>¡Ya eres <span class="accent" id="resTitle">carta</span>!</h1>
  <div class="result">
    <img id="resImg" alt="Tu carta de lotería">
    <div class="stack">
      <div class="qrbox"><h3>Escanea para descargar</h3><canvas id="qr"></canvas><p style="font-size:.9rem">Guárdala y compártela desde tu celular</p></div>
      <a class="btn block" id="bDown" download>⬇ Descargar</a>
      <button class="btn ghost block" id="bNew">Crear otra</button>
    </div>
  </div>
</section>

<div class="modal" id="mTerms"><div class="card stack">
  <h2>Términos y condiciones</h2>
  <ol>
    <li><b>Consentimiento.</b> Autorizas que se tome tu fotografía y que sea procesada por un modelo de inteligencia artificial generativa para crear una ilustración recreativa.</li>
    <li><b>Uso.</b> La imagen resultante es para uso personal y recreativo dentro de esta activación. Las imágenes se almacenan temporalmente para permitir su descarga y se eliminan al concluir el evento.</li>
    <li><b>Exhibición.</b> Las imágenes generadas podrán mostrarse en pantallas dentro del espacio del evento.</li>
    <li><b>Aceptación.</b> Si no estás de acuerdo, por favor no participes.</li>
  </ol>
  <button class="btn" id="bCloseTerms">Cerrar</button>
</div></div>

<div class="modal" id="mCam"><div class="card" id="camBox" style="text-align:center">
  <video id="camVideo" autoplay playsinline muted></video><div id="count">3</div>
  <div class="row center" style="margin-top:16px"><button class="btn verde" id="bShot">Tomar foto</button><button class="btn ghost" id="bCamClose">Cerrar</button></div>
</div></div>

<div id="loading"><div class="flip"><div id="loadEmoji">🎴</div></div><div id="loadMsg">Barajeando tu carta…</div><small class="muted">Esto toma unos segundos</small></div>
<div id="toast"></div>
<p class="foot">Imagen recreativa generada con IA · © Kyndryl</p>

<script>
const CARTAS = <?= json_encode(array_map(fn($c) => ['titulo' => $c['titulo'], 'emoji' => $c['emoji']], $cartas), JSON_UNESCAPED_UNICODE) ?>;
const $ = s => document.querySelector(s);
let carta = null, stream = null, inactivity;
function toast(m, err){const t=$('#toast');t.textContent=m;t.className=err?'show err':'show';clearTimeout(t._t);t._t=setTimeout(()=>t.className='',4200)}
function show(id){document.querySelectorAll('.screen').forEach(s=>s.classList.toggle('active',s.id===id));scrollTo(0,0)}
document.querySelectorAll('[data-go]').forEach(b=>b.addEventListener('click',()=>show(b.dataset.go)));

// 1. Términos
$('#terms').addEventListener('change',e=>$('#bStart').disabled=!e.target.checked);
$('#bStart').addEventListener('click',()=>show('s-card'));
$('#openTerms').addEventListener('click',e=>{e.preventDefault();$('#mTerms').classList.add('open')});
$('#bCloseTerms').addEventListener('click',()=>$('#mTerms').classList.remove('open'));

// 2. Cartas
document.querySelectorAll('.lcard').forEach(c=>c.addEventListener('click',()=>{
  document.querySelectorAll('.lcard').forEach(x=>x.classList.toggle('sel',x===c));
  carta=+c.dataset.n; $('#bCardNext').disabled=false;
}));
$('#bCardNext').addEventListener('click',()=>show('s-photo'));

// 3. Foto
function setPreview(src){$('#prevImg').src=src||'';$('#prevBox').style.display=src?'inline-block':'none';$('#bGen').disabled=!src}
$('#bRemove').addEventListener('click',()=>{setPreview('');$('#file').value=''});
$('#bUpload').addEventListener('click',()=>$('#file').click());
$('#file').addEventListener('change',e=>{const f=e.target.files[0];if(!f)return;const img=new Image();img.onload=()=>{setPreview(resize(img,img.naturalWidth,img.naturalHeight,false));URL.revokeObjectURL(img.src)};img.src=URL.createObjectURL(f)});
function resize(src,w,h,mirror){const max=1280,k=Math.min(1,max/Math.max(w,h)),c=document.createElement('canvas');c.width=Math.round(w*k);c.height=Math.round(h*k);
  const x=c.getContext('2d');if(mirror){x.translate(c.width,0);x.scale(-1,1)}x.drawImage(src,0,0,c.width,c.height);return c.toDataURL('image/jpeg',.9)}
$('#bCam').addEventListener('click',async()=>{
  if(!navigator.mediaDevices?.getUserMedia){toast('La cámara requiere HTTPS o localhost',true);return}
  try{stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user',width:{ideal:1280},height:{ideal:1280}}});$('#camVideo').srcObject=stream;$('#mCam').classList.add('open')}
  catch(err){toast({NotFoundError:'No se detectó cámara',NotAllowedError:'Permiso de cámara denegado',NotReadableError:'La cámara está en uso por otra app'}[err.name]||'No se pudo abrir la cámara',true)}
});
function closeCam(){$('#mCam').classList.remove('open');if(stream){stream.getTracks().forEach(t=>t.stop());stream=null}}
$('#bCamClose').addEventListener('click',closeCam);
$('#bShot').addEventListener('click',()=>{
  let n=3;const el=$('#count');$('#bShot').disabled=true;el.style.display='grid';el.textContent=n;
  const t=setInterval(()=>{n--;if(n>0){el.textContent=n;return}clearInterval(t);el.style.display='none';$('#bShot').disabled=false;
    const v=$('#camVideo');setPreview(resize(v,v.videoWidth,v.videoHeight,true));closeCam()},1000);
});

// Generar
const MSGS=['Barajeando tu carta…','Afinando al mariachi…','Sirviendo el tequila…','Buscando la canción perfecta…','Pintando tu despecho…','Casi lista…'];
$('#bGen').addEventListener('click',async()=>{
  if(!carta){show('s-card');return}
  $('#loading').style.display='flex';$('#loadEmoji').textContent=CARTAS[carta].emoji;
  let i=0;$('#loadMsg').textContent=MSGS[0];const mt=setInterval(()=>$('#loadMsg').textContent=MSGS[++i%MSGS.length],3500);
  try{
    const r=await fetch('api/generate.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({carta,image:$('#prevImg').src})});
    const d=await r.json().catch(()=>({ok:false,error:'Respuesta inválida del servidor'}));
    if(!d.ok)throw new Error(d.error);
    await new Promise(res=>{const im=$('#resImg');im.onload=res;im.onerror=res;im.src=d.image});
    $('#resTitle').textContent=CARTAS[carta].titulo;
    $('#bDown').href=d.image;$('#bDown').download='Loteria-Despecho-Kyndryl.jpg';
    new QRious({element:$('#qr'),value:d.page,size:440,level:'M'});
    show('s-result');
    if(window.confetti)confetti({particleCount:150,spread:90,origin:{y:.6},colors:['#FF462D','#FF7A2F','#FFB547','#F2F1EE','#1F1E1E']});
    armInactivity();
  }catch(e){toast(e.message||'Error al generar la imagen',true)}
  finally{clearInterval(mt);$('#loading').style.display='none'}
});

// Reinicio (también automático tras 90 s sin actividad en el resultado)
function reset(){carta=null;document.querySelectorAll('.lcard').forEach(x=>x.classList.remove('sel'));$('#bCardNext').disabled=true;setPreview('');$('#file').value='';$('#terms').checked=false;$('#bStart').disabled=true;show('s-welcome')}
function armInactivity(){clearTimeout(inactivity);inactivity=setTimeout(()=>{if($('#s-result').classList.contains('active'))reset()},90000)}
$('#bNew').addEventListener('click',()=>{clearTimeout(inactivity);reset()});
</script>
</body>
</html>
