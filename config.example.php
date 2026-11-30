<?php
/* =========================================================
   FOTO IA · LOTERÍA DEL DESPECHO · Configuración
   ========================================================= */

// API key de Google AI Studio. Se lee de .env (GOOGLE_API_KEY=...) o escríbela aquí.
$__env = [];
foreach ((@file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) as $__l) {
    if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*"?([^"#\r\n]*)"?/', $__l, $__m)) $__env[$__m[1]] = trim($__m[2]);
}
define('GOOGLE_API_KEY', 'TU_API_KEY_DE_GOOGLE_AI_STUDIO');
define('GEMINI_MODEL', 'gemini-2.5-flash-image');

// Base de datos (opcional: registra cada foto generada). Deja USAR_DB en false si no la necesitas.
define('USAR_DB', true);
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'nombre_de_la_base');
define('DB_USER', 'usuario');
define('DB_PASS', 'contraseña');

define('ADMIN_PASSWORD', 'cambia-esta-contraseña');      // ← cámbiala antes de subir (galería admin)
define('SESSION_NAME', 'kyn_foto');
define('TIMEZONE', 'America/Mexico_City');
define('PUBLIC_URL', '');                     // ej. https://tudominio.com/Foto-IA (vacío = automático)
define('DEBUG', false);

define('EVENTO_NOMBRE', 'Lotería del Despecho');
define('MAX_FOTOS_GUARDADAS', 500);           // se borran las más antiguas
