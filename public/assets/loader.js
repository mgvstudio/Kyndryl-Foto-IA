/* Pantalla de carga con el logo animado de Kyndryl.
   Se incluye justo después de <body>: <script src="assets/loader.js"></script> */
(function () {
  var d = document, s = d.currentScript;
  var src = (s && s.src ? s.src : 'assets/loader.js').replace(/loader\.js.*$/, 'loader.webp');
  var el = d.createElement('div');
  el.id = 'kload';
  el.innerHTML = '<img alt="Kyndryl" src="' + src + '">';
  d.body.insertBefore(el, d.body.firstChild);
  var t0 = Date.now(), done = false;
  function hide() {
    if (done) return; done = true;
    var wait = Math.max(0, 2300 - (Date.now() - t0)); // deja terminar la animación del logo
    setTimeout(function () { el.className = 'out'; setTimeout(function () { el.remove(); }, 700); }, wait);
  }
  if (d.readyState === 'complete') hide(); else window.addEventListener('load', hide);
  setTimeout(hide, 4500); // por si alguna imagen tarda demasiado
})();
