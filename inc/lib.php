<?php
/**
 * Utilidades compartidas: base de datos (PDO/MySQL), JSON, sesión de administrador.
 * Cada activación tiene su propio config.php y su propio esquema (inc/schema.php).
 */
require_once __DIR__ . '/../config.php';

date_default_timezone_set(defined('TIMEZONE') ? TIMEZONE : 'America/Mexico_City');
ini_set('display_errors', defined('DEBUG') && DEBUG ? '1' : '0');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

class DbConnError extends RuntimeException {}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        // Mensaje claro (sin datos sensibles) para diagnosticar la conexión
        $code = (int)($e->errorInfo[1] ?? $e->getCode());
        $msg = [
            1045 => 'Usuario o contraseña de la base de datos incorrectos (revisa DB_USER y DB_PASS en config.php).',
            1044 => 'El usuario no tiene permiso sobre la base de datos "' . DB_NAME . '".',
            1049 => 'La base de datos "' . DB_NAME . '" no existe (revisa DB_NAME en config.php, respeta mayúsculas).',
            2002 => 'No se pudo conectar al servidor de base de datos (revisa DB_HOST y DB_PORT).',
        ][$code] ?? 'No se pudo conectar a la base de datos (código ' . $code . ').';
        throw new DbConnError($msg, 0, $e);
    }
    // Crea las tablas si no existen (solo necesitas crear la base de datos vacía)
    $ver = (string)@filemtime(__DIR__ . '/schema.php');
    if (($_SESSION['_schema_ok'] ?? '') !== $ver) {
        require_once __DIR__ . '/schema.php';
        foreach (schema_sql() as $sql) $pdo->exec($sql);
        if (function_exists('schema_migrate')) schema_migrate($pdo);
        $_SESSION['_schema_ok'] = $ver;
    }
    return $pdo;
}

function now(): string { return date('Y-m-d H:i:s'); }

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $msg, int $code = 400): void { json_out(['ok' => false, 'error' => $msg], $code); }

function input(): array
{
    static $data = null;
    if ($data !== null) return $data;
    $raw = file_get_contents('php://input');
    $j = json_decode($raw ?: '', true);
    $data = is_array($j) ? $j : $_POST;
    return $data;
}

function str_in(string $key, int $max = 120): string
{
    $v = trim((string)(input()[$key] ?? ''));
    $v = preg_replace('/\s+/u', ' ', $v);
    return mb_substr($v, 0, $max);
}

function is_admin(): bool { return !empty($_SESSION['is_admin']); }

function require_admin_json(): void { if (!is_admin()) fail('Sesión de administrador requerida', 401); }

/** Muestra el login si no hay sesión; procesa el POST de contraseña. */
function admin_gate(string $titulo): void
{
    if (isset($_GET['salir'])) { unset($_SESSION['is_admin']); header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?')); exit; }
    $error = '';
    if (($_POST['password'] ?? null) !== null) {
        if (hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = 1;
            header('Location: ' . $_SERVER['REQUEST_URI']); exit;
        }
        $error = 'Contraseña incorrecta';
        usleep(600000);
    }
    if (is_admin()) return;
    ?><!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($titulo) ?> · Acceso</title><link rel="stylesheet" href="assets/brand.css"><link rel="icon" href="assets/favicon.svg"></head>
<body class="pattern" style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:16px">
<form method="post" class="card stack" style="width:100%;max-width:380px;text-align:center">
  <img src="assets/kyndryl-logo-white.svg" alt="Kyndryl" style="height:34px;margin:4px auto 10px">
  <p class="eyebrow"><?= h($titulo) ?></p>
  <h2>Panel de administrador</h2>
  <input type="password" name="password" placeholder="Contraseña" autofocus required>
  <?php if ($error): ?><p class="accent-red"><?= h($error) ?></p><?php endif; ?>
  <button class="btn block">Entrar</button>
</form></body></html><?php
    exit;
}

function base_url(): string
{
    if (defined('PUBLIC_URL') && PUBLIC_URL) return rtrim(PUBLIC_URL, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    if (basename($dir) === 'api') $dir = dirname($dir);
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir;
}
