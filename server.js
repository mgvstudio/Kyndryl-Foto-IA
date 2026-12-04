import express from 'express';
import dotenv from 'dotenv';
import sharp from 'sharp';
import archiver from 'archiver';
import crypto from 'crypto';
import fs from 'fs';
import os from 'os';
import path from 'path';
import { fileURLToPath } from 'url';
import { CARTAS } from './cartas.js';

dotenv.config();

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PORT = process.env.PORT || 3000;
const GOOGLE_API_KEY = process.env.GOOGLE_API_KEY || '';
const GEMINI_MODEL = process.env.GEMINI_MODEL || 'gemini-2.5-flash-image';
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || '';
const MAX_FOTOS = parseInt(process.env.MAX_FOTOS_GUARDADAS || '500', 10);

const PUBLIC = path.join(__dirname, 'public');
const ASSETS = path.join(PUBLIC, 'assets');
const DOWNLOADS = path.join(__dirname, 'downloads');
fs.mkdirSync(DOWNLOADS, { recursive: true });

const app = express();
app.set('trust proxy', true);
app.use(express.json({ limit: '16mb' }));
app.use(express.urlencoded({ extended: false }));
app.use(express.static(PUBLIC));
app.use('/downloads', express.static(DOWNLOADS, { maxAge: '1d' }));

/* ---------------- utilidades ---------------- */
const FILE_RE = /^loteria_\d{8}_\d{6}_[a-f0-9]{8}\.jpg$/;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// URL base pública (en localhost usa la IP de la red para que el QR funcione desde el celular)
function baseUrl(req) {
  if (process.env.PUBLIC_URL) return process.env.PUBLIC_URL.replace(/\/$/, '');
  const host = req.get('host');
  if (/^(localhost|127\.0\.0\.1)/.test(host)) {
    const port = host.split(':')[1] || PORT;
    for (const list of Object.values(os.networkInterfaces())) {
      for (const i of list || []) if (i.family === 'IPv4' && !i.internal) return `http://${i.address}:${port}`;
    }
  }
  return `${req.protocol}://${host}`;
}

function sello() {
  const d = new Date(), p = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`;
}

function listarCartas() {
  return fs.readdirSync(DOWNLOADS).filter(f => FILE_RE.test(f))
    .map(f => ({ f, t: fs.statSync(path.join(DOWNLOADS, f)).mtimeMs }))
    .sort((a, b) => b.t - a.t);
}

function limpiarAntiguas() {
  try { for (const { f } of listarCartas().slice(MAX_FOTOS)) for (const x of [f, 't_' + f]) fs.rmSync(path.join(DOWNLOADS, x), { force: true }); }
  catch (e) { console.error('[foto-ia] limpieza:', e.message); }
}

/* ---------------- composición de la carta ---------------- */
const FONT_MED = path.join(ASSETS, 'fonts', 'Everett-Medium.otf');
const FONT_REG = path.join(ASSETS, 'fonts', 'Everett-Regular.otf');
const C = { nube: '#F2F1EE', crema: '#F6EEDA', tinta: '#2B1B14', rojo: '#FF462D' };

// Texto con Everett ajustado al ancho máximo
async function texto(txt, fontfile, sizePx, color, maxW) {
  for (let size = sizePx; size >= 20; size -= 4) {
    // Everett si está en public/assets/fonts; si no, una fuente libre del sistema
    const conFuente = fs.existsSync(fontfile);
    const buf = await sharp({
      text: { text: `<span foreground="${color}">${esc(txt)}</span>`, font: `${conFuente ? 'Everett' : 'sans'} ${size}`, ...(conFuente ? { fontfile } : {}), dpi: 72, rgba: true },
    }).png().toBuffer();
    const { width, height } = await sharp(buf).metadata();
    if (width <= maxW || size <= 24) return { buf, width, height };
  }
}

async function componerCarta(genBuf, num, titulo) {
  const W = 1200, H = 1900;
  const cx0 = 56, cy0 = 56, cx1 = W - 56, cy1 = 1700;
  const ix0 = 104, iy0 = 104, iw = W - 208, ih = Math.round(iw * 4 / 3);

  // Ilustración en 3:4 con un pequeño recorte extra (quita bordes que a veces agrega la IA)
  const meta = await sharp(genBuf).metadata();
  const k = Math.max(iw / meta.width, ih / meta.height) * 1.05;
  const cw = Math.round(iw / k), ch = Math.round(ih / k);
  const ilus = await sharp(genBuf)
    .extract({ left: Math.max(0, Math.round((meta.width - cw) / 2)), top: Math.max(0, Math.round((meta.height - ch) / 2)), width: Math.min(cw, meta.width), height: Math.min(ch, meta.height) })
    .resize(iw, ih, { fit: 'fill' }).toBuffer();

  // Carta clásica: cartón crema, filete doble, número arriba a la izquierda y nombre en mayúsculas
  const marco = Buffer.from(`<svg width="${W}" height="${H}" xmlns="http://www.w3.org/2000/svg">
    <rect x="${cx0}" y="${cy0}" width="${cx1 - cx0}" height="${cy1 - cy0}" rx="34" fill="${C.crema}" stroke="#D8C9A6" stroke-width="3"/></svg>`);
  const bordes = Buffer.from(`<svg width="${W}" height="${H}" xmlns="http://www.w3.org/2000/svg">
    <rect x="${ix0}" y="${iy0}" width="${iw}" height="${ih}" fill="none" stroke="${C.tinta}" stroke-width="5"/>
    <rect x="${ix0 + 12}" y="${iy0 + 12}" width="${iw - 24}" height="${ih - 24}" fill="none" stroke="${C.crema}" stroke-width="3" opacity="0.85"/></svg>`);

  const n = await texto(String(num), FONT_MED, 84, C.tinta, 140);
  const sombraNum = Buffer.from(`<svg width="150" height="116" xmlns="http://www.w3.org/2000/svg"><rect width="150" height="116" fill="${C.crema}"/>
    <path d="M150 0V116H0" fill="none" stroke="${C.tinta}" stroke-width="8"/></svg>`);
  const t = await texto(titulo.toUpperCase(), FONT_MED, 100, C.tinta, iw - 20);
  const titleTop = iy0 + ih, titleBottom = cy1;

  const logoW = 420;
  const logo = await sharp(path.join(ASSETS, 'kyndryl-logo-red.png')).resize({ width: logoW }).toBuffer();
  const logoH = (await sharp(logo).metadata()).height;

  return sharp({ create: { width: W, height: H, channels: 3, background: C.nube } })
    .composite([
      { input: marco, left: 0, top: 0 },
      { input: ilus, left: ix0, top: iy0 },
      { input: bordes, left: 0, top: 0 },
      { input: sombraNum, left: ix0, top: iy0 },
      { input: n.buf, left: Math.round(ix0 + 75 - n.width / 2), top: Math.round(iy0 + 56 - n.height / 2) },
      { input: t.buf, left: Math.round(W / 2 - t.width / 2), top: Math.round((titleTop + titleBottom) / 2 - t.height / 2) },
      { input: logo, left: Math.round((W - logoW) / 2), top: Math.round(cy1 + (H - cy1 - logoH) / 2) },
    ])
    .jpeg({ quality: 92 }).toBuffer();
}

/* ---------------- API ---------------- */
app.get('/api/cartas', (req, res) => {
  res.json(Object.fromEntries(Object.entries(CARTAS).map(([n, c]) => [n, { titulo: c.titulo, tipo: c.tipo }])));
});

app.post('/api/generate', async (req, res) => {
  const t0 = Date.now();
  const fail = (msg, code = 400) => res.status(code).json({ ok: false, error: msg });
  try {
    if (!GOOGLE_API_KEY) return fail('Falta configurar GOOGLE_API_KEY', 500);
    const num = parseInt(req.body?.carta, 10);
    const carta = CARTAS[num];
    if (!carta) return fail('Elige una carta');

    const m = /^data:image\/(jpeg|png|webp);base64,/.exec(String(req.body?.image || ''));
    if (!m) return fail('Toma o sube una foto');
    const foto = Buffer.from(req.body.image.slice(req.body.image.indexOf(',') + 1), 'base64');
    if (!foto.length || foto.length > 10 * 1024 * 1024) return fail('La foto no es válida o pesa más de 10 MB');

    // Fondo propio de la carta (opcional): se manda como segunda imagen
    const rutaFondo = path.join(ASSETS, 'fondos', `${num}.jpg`);
    const fondo = fs.existsSync(rutaFondo) ? fs.readFileSync(rutaFondo) : null;

    const prompt = 'Use the person in the FIRST attached photo as the only main character.\n'
      + (fondo
        ? 'The SECOND attached image is the card background: keep its colors, ornaments and composition as the backdrop, and place the person in front of it. '
          + 'Replace any scenery from the scene description with this background, keeping the costume, props and companions.\n'
        : '')
      + 'Draw them as a REALISTIC CARICATURE for a classic Mexican loteria card: a richly painted digital caricature with volume, realistic skin, hair and fabric textures, '
      + 'a slightly larger head and gently emphasized distinctive features, expressive but flattering, soft cinematic light, rich warm colors, subtle aged print grain. '
      + 'It must look unmistakably like this specific person: same face shape, eyes, nose, mouth, eyebrows, apparent age and body type. '
      + 'NOT a photograph, NOT flat vector art, NOT thick comic outlines.\n'
      + `Scene (Spanish): ${carta.escena}.\n`
      + 'Tone: dramatic, elegant heartbreak (despecho) Mexican pop culture, respectful and family friendly.\n'
      + (carta.efectos
        ? 'Include ONLY the elements named in the scene, painted as part of the artwork, around the person and never covering the face. Do not add any other icons, symbols or floating shapes.\n'
        : 'Absolutely NO emojis, icons, stickers, cartoon symbols, small floating hearts or floating shapes beyond what is already in the background.\n')
      + "Keep the person's face, facial features, skin tone, hairstyle, facial hair and glasses (if any) clearly recognizable.\n"
      + 'The person must remain a living human with natural skin: NOT a skeleton, skull, calavera or Day of the Dead face paint.\n'
      + 'Vertical 3:4 composition, full bleed, character from the waist or knees up. Do NOT draw any frame or border.\n'
      + 'ABSOLUTELY NO text, letters, numbers, words, captions, signatures or logos anywhere in the image.';

    const r = await fetch(`https://generativelanguage.googleapis.com/v1beta/models/${GEMINI_MODEL}:generateContent`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'x-goog-api-key': GOOGLE_API_KEY },
      body: JSON.stringify({
        contents: [{ parts: [{ text: prompt }, { inline_data: { mime_type: `image/${m[1]}`, data: foto.toString('base64') } },
          ...(fondo ? [{ inline_data: { mime_type: 'image/jpeg', data: fondo.toString('base64') } }] : [])] }],
        generationConfig: { responseModalities: ['IMAGE'], imageConfig: { aspectRatio: '3:4' } },
      }),
      signal: AbortSignal.timeout(150000),
    });
    const json = await r.json().catch(() => ({}));
    if (!r.ok) {
      console.error('[foto-ia] Gemini', r.status, JSON.stringify(json).slice(0, 800));
      return fail(`El servicio de IA respondió con error (${r.status}). ${json?.error?.message || ''}`, 502);
    }
    const parts = json?.candidates?.[0]?.content?.parts || [];
    const genB64 = parts.map(p => p.inlineData?.data || p.inline_data?.data).find(Boolean);
    if (!genB64) {
      const reason = json?.candidates?.[0]?.finishReason || json?.promptFeedback?.blockReason || 'sin imagen';
      return fail(`La IA no devolvió imagen (${reason}). Intenta con otra foto.`, 502);
    }

    const card = await componerCarta(Buffer.from(genB64, 'base64'), num, carta.titulo);
    const file = `loteria_${sello()}_${crypto.randomBytes(4).toString('hex')}.jpg`;
    fs.writeFileSync(path.join(DOWNLOADS, file), card);
    await sharp(card).resize({ width: 360 }).jpeg({ quality: 80 }).toFile(path.join(DOWNLOADS, 't_' + file)); // miniatura para el tablero
    limpiarAntiguas();

    const base = baseUrl(req);
    res.json({ ok: true, image: `downloads/${file}`, page: `${base}/d?f=${file}`, file, segundos: +((Date.now() - t0) / 1000).toFixed(2) });
  } catch (e) {
    console.error('[foto-ia]', e);
    fail(e.name === 'TimeoutError' ? 'La IA tardó demasiado. Intenta de nuevo.' : 'Error al generar la carta', 500);
  }
});

/* ---------------- página de descarga (QR) ---------------- */
const head = (title) => `<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>${esc(title)}</title><link rel="icon" href="assets/favicon.svg"><link rel="stylesheet" href="assets/brand.css">`;

app.get(['/d', '/d.php'], (req, res) => {
  const f = path.basename(String(req.query.f || ''));
  const ok = FILE_RE.test(f) && fs.existsSync(path.join(DOWNLOADS, f));
  if ('dl' in req.query && ok) return res.download(path.join(DOWNLOADS, f), 'Loteria-Despecho-Kyndryl.jpg');
  res.status(ok ? 200 : 404).send(`${head('Tu carta · La Lotería con IA')}
<style>main{max-width:460px;margin:0 auto;padding:0 16px 40px}.ph{border-radius:12px;box-shadow:0 18px 50px rgba(61,60,60,.25);width:100%}</style></head>
<body class="pattern"><script src="assets/loader.js"></script>
<header class="topbar"><img class="logo" src="assets/kyndryl-logo-red.svg" alt="Kyndryl"><span class="eyebrow">La Lotería con IA</span></header>
<main class="stack">${ok ? `
  <img class="ph" src="downloads/${esc(f)}" alt="Tu carta de lotería">
  <a class="btn block" href="d?f=${encodeURIComponent(f)}&dl=1">Descargar imagen</a>
  <button class="btn ghost block" id="share" hidden>Compartir</button>
  <p class="muted" style="text-align:center;font-size:.85rem">En iPhone también puedes mantener presionada la imagen y elegir “Guardar en Fotos”.</p>` : `
  <div class="card" style="text-align:center"><h2>Imagen no encontrada</h2><p class="muted">Es posible que ya haya expirado.</p></div>`}
</main>
<script>
const b=document.getElementById('share');
if(b&&navigator.canShare){b.hidden=false;b.onclick=async()=>{try{const r=await fetch(document.querySelector('.ph').src);const file=new File([await r.blob()],'Loteria-Despecho-Kyndryl.jpg',{type:'image/jpeg'});
if(navigator.canShare({files:[file]}))await navigator.share({files:[file],title:'Mi carta de la La Lotería con IA'});}catch(e){}}}
</script></body></html>`);
});

/* ---------------- galería (admin) ---------------- */
const token = () => crypto.createHmac('sha256', ADMIN_PASSWORD).update('kyn_foto_admin').digest('hex');
const isAdmin = req => ADMIN_PASSWORD && (req.get('cookie') || '').split(/;\s*/).includes(`kyn_foto=${token()}`);

app.post(['/galeria', '/galeria.php'], (req, res) => {
  const pass = String(req.body?.password || '');
  const okPass = ADMIN_PASSWORD && pass.length === ADMIN_PASSWORD.length && crypto.timingSafeEqual(Buffer.from(pass), Buffer.from(ADMIN_PASSWORD));
  if (okPass) res.setHeader('Set-Cookie', `kyn_foto=${token()}; Path=/; HttpOnly; SameSite=Lax; Max-Age=43200`);
  res.redirect(303, okPass ? 'galeria' : 'galeria?e=1');
});

app.get(['/galeria', '/galeria.php'], (req, res) => {
  if ('salir' in req.query) { res.setHeader('Set-Cookie', 'kyn_foto=; Path=/; Max-Age=0'); return res.redirect(303, 'galeria'); }
  if (!isAdmin(req)) {
    return res.send(`${head('Foto IA · Acceso')}</head><body style="background:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:16px">
<form method="post" class="card stack" style="max-width:360px;width:100%;text-align:center">
  <p class="eyebrow">Foto IA</p><h2>Panel de administrador</h2>
  ${ADMIN_PASSWORD ? '' : '<p class="muted">Configura ADMIN_PASSWORD para entrar.</p>'}
  ${'e' in req.query ? '<p style="color:var(--rojo)">Contraseña incorrecta</p>' : ''}
  <input type="password" name="password" placeholder="Contraseña" autofocus required>
  <button class="btn block">Entrar</button>
</form></body></html>`);
  }
  const files = listarCartas();
  const fmt = t => { const d = new Date(t), p = n => String(n).padStart(2, '0'); return `${p(d.getDate())}/${p(d.getMonth() + 1)} ${p(d.getHours())}:${p(d.getMinutes())}`; };
  res.send(`${head('Galería · La Lotería con IA')}
<style>main{max-width:1200px;margin:0 auto;padding:0 16px 60px}.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}.c{position:relative;border-radius:8px;outline:3px solid transparent;cursor:pointer}.c.sel{outline-color:var(--rojo)}.c img{border-radius:8px;width:100%;display:block}.c span{font-size:.8rem;color:var(--muted)}.c .k{position:absolute;top:8px;left:8px;width:22px;height:22px;accent-color:#FF462D}.acc{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.acc .btn{flex:1;padding-left:8px;padding-right:8px}dialog{margin:auto;border:0;border-radius:16px;padding:24px;max-width:340px;width:calc(100% - 32px);text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.3)}dialog::backdrop{background:rgba(0,0,0,.5)}dialog .row{justify-content:center;margin-top:18px}.bar{position:sticky;top:0;z-index:5;background:#fff;padding:10px 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap;border-bottom:1px solid #eee}</style></head>
<body style="background:#fff">
<header class="topbar"><img class="logo" src="assets/kyndryl-logo-red.svg" alt="Kyndryl"><div class="row"><a class="btn ghost sm" href="./">Kiosco</a><a class="btn ghost sm" href="galeria?salir=1">Salir</a></div></header>
<main class="stack">
  <div><p class="eyebrow">Administrador</p><h1>Galería · <span id="tot">${files.length}</span> cartas</h1></div>
  <div class="bar"><button class="btn ghost sm" id="todas">Seleccionar todas</button><button class="btn ghost sm" id="ninguna">Quitar selección</button><button class="btn sm" id="bajar" disabled>Descargar seleccionadas (0)</button><a class="btn sm" id="zipTodas" href="galeria/zip">Descargar todas (ZIP)</a><button class="btn ghost sm" id="borrar" disabled>Borrar seleccionadas (0)</button><a class="btn ghost sm" href="tablero" target="_blank">Ver tablero</a></div>
  <div class="g" id="g">${files.slice(0, 300).map(({ f, t }) => `<div class="c" data-f="${esc(f)}"><input class="k" type="checkbox"><img loading="lazy" src="downloads/${esc(f)}" alt=""><span>${fmt(t)}</span><div class="acc"><button class="btn sm bajar1">Descargar</button><button class="btn ghost sm x">Eliminar</button></div></div>`).join('')}</div>
</main>
<dialog id="dlg"><form method="dialog"><h2>¿Estás seguro?</h2><p id="msg"></p><div class="row"><button class="btn ghost sm" value="no" autofocus>Cancelar</button><button class="btn sm" value="si">Sí, continuar</button></div></form></dialog>
<form id="zip" method="post" action="galeria/zip" hidden><input name="files"></form>
<script>
const g=document.getElementById('g'),bt=document.getElementById('borrar');
const cards=()=>[...g.querySelectorAll('.c')],sel=()=>cards().filter(c=>c.querySelector('.k').checked);
function upd(){cards().forEach(c=>c.classList.toggle('sel',c.querySelector('.k').checked));const n=sel().length;bt.textContent='Borrar seleccionadas ('+n+')';bt.disabled=!n;
  const bj=document.getElementById('bajar');bj.textContent='Descargar seleccionadas ('+n+')';bj.disabled=!n}
function seguro(texto){const d=document.getElementById('dlg');document.getElementById('msg').textContent=texto;d.returnValue='';d.showModal();
  return new Promise(ok=>d.addEventListener('close',()=>ok(d.returnValue==='si'),{once:true}))}
async function borra(list){if(!list.length||!await seguro('Se eliminará(n) '+list.length+' carta(s). No se puede deshacer.'))return;
  const r=await fetch('galeria/borrar',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({files:list.map(c=>c.dataset.f)})});
  if(!r.ok)return alert('No se pudo borrar');list.forEach(c=>c.remove());document.getElementById('tot').textContent=(await r.json()).total;upd()}
g.addEventListener('click',e=>{const c=e.target.closest('.c');if(!c)return;
  if(e.target.classList.contains('x')){borra([c]);return}
  if(e.target.classList.contains('bajar1')){seguro('Se descargará esta carta.').then(si=>{if(!si)return;const a=document.createElement('a');a.href='downloads/'+c.dataset.f;a.download=c.dataset.f;a.click()});return}
  if(e.target.classList.contains('k')){upd();return}
  const k=c.querySelector('.k');k.checked=!k.checked;upd()});
bt.onclick=()=>borra(sel());
document.getElementById('bajar').onclick=async()=>{const l=sel();if(!await seguro('Se descargarán '+l.length+' carta(s) en un ZIP.'))return;const f=document.getElementById('zip');f.files.value=l.map(c=>c.dataset.f).join(',');f.submit()};
document.getElementById('zipTodas').onclick=async e=>{e.preventDefault();if(await seguro('Se descargarán todas las cartas en un ZIP.'))location.href='galeria/zip'};
document.getElementById('todas').onclick=()=>{cards().forEach(c=>c.querySelector('.k').checked=true);upd()};
document.getElementById('ninguna').onclick=()=>{cards().forEach(c=>c.querySelector('.k').checked=false);upd()};
</script></body></html>`);
});

app.post('/galeria/borrar', (req, res) => {
  if (!isAdmin(req)) return res.status(401).json({ error: 'No autorizado' });
  const lista = Array.isArray(req.body?.files) ? req.body.files.slice(0, 500) : [];
  for (const x of lista) {
    const f = path.basename(String(x));
    if (FILE_RE.test(f)) for (const n of [f, 't_' + f]) fs.rmSync(path.join(DOWNLOADS, n), { force: true });
  }
  res.json({ total: listarCartas().length });
});

/* ---------------- descarga en ZIP (admin) ---------------- */
function enviarZip(res, files) {
  if (!files.length) return res.status(404).send('No hay fotos para descargar');
  res.attachment(`fotos-loteria-${sello()}.zip`);
  const zip = archiver('zip', { store: true }); // los JPG ya vienen comprimidos
  zip.on('error', e => { console.error('[foto-ia] zip:', e.message); res.destroy(e); });
  zip.pipe(res);
  for (const f of files) zip.file(path.join(DOWNLOADS, f), { name: f });
  zip.finalize();
}

app.get('/galeria/zip', (req, res) => {
  if (!isAdmin(req)) return res.redirect(303, '../galeria');
  enviarZip(res, listarCartas().map(x => x.f));
});

app.post('/galeria/zip', (req, res) => {
  if (!isAdmin(req)) return res.redirect(303, '../galeria');
  const pedidas = new Set(String(req.body?.files || '').split(','));
  enviarZip(res, listarCartas().map(x => x.f).filter(f => pedidas.has(f)));
});

/* ---------------- impresión ---------------- */
app.get('/imprimir', (req, res) => {
  const f = path.basename(String(req.query.f || ''));
  if (!FILE_RE.test(f) || !fs.existsSync(path.join(DOWNLOADS, f))) return res.status(404).send('No encontrada');
  res.send(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Imprimir carta</title>
<style>@page{size:4in 6in;margin:0}html,body{margin:0;height:100%;background:#fff}
body{display:flex;align-items:center;justify-content:center}img{max-width:100%;max-height:100vh;object-fit:contain}</style></head>
<body><img src="downloads/${esc(f)}" onload="setTimeout(()=>{window.focus();window.print()},150)"></body></html>`);
});

/* ---------------- tablero gigante ---------------- */
app.get('/api/ultimas', (req, res) => {
  const lista = listarCartas().slice(0, 60).map(({ f, t }) => ({
    f, t, img: fs.existsSync(path.join(DOWNLOADS, 't_' + f)) ? `downloads/t_${f}` : `downloads/${f}`, full: `downloads/${f}`,
  }));
  res.set('Cache-Control', 'no-store').json({ total: listarCartas().length, cartas: lista });
});
app.get('/tablero', (req, res) => res.sendFile(path.join(PUBLIC, 'tablero.html')));

app.get('/healthz', (req, res) => res.send('ok'));

app.listen(PORT, () => {
  console.log(`La Lotería con IA · Kyndryl en http://localhost:${PORT}`);
  if (!GOOGLE_API_KEY) console.warn('⚠ Falta GOOGLE_API_KEY en .env');
  if (!ADMIN_PASSWORD) console.warn('⚠ Falta ADMIN_PASSWORD en .env (la galería queda bloqueada)');
});
