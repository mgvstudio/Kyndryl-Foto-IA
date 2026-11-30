<?php
/**
 * Genera la carta de Lotería del Despecho:
 *  1) Gemini transforma la foto en ilustración estilo lotería (sin texto ni logos).
 *  2) PHP/GD arma la carta: marco, número, título en Everett y logo oficial de Kyndryl abajo.
 */
require __DIR__ . '/../inc/lib.php';
require __DIR__ . '/../inc/cartas.php';

set_time_limit(180);
$t0 = microtime(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Método no permitido', 405);
if (!GOOGLE_API_KEY) fail('Falta configurar GOOGLE_API_KEY en el archivo .env', 500);

$cartas = cartas();
$num = (int)(input()['carta'] ?? 0);
if (!isset($cartas[$num])) fail('Elige una carta');
$carta = $cartas[$num];
$nombre = str_in('nombre', 80);

// --- Foto de entrada (data URL base64) ---
$dataUrl = (string)(input()['image'] ?? '');
if (!preg_match('#^data:image/(jpeg|png|webp);base64,#', $dataUrl, $m)) fail('Toma o sube una foto');
$bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
if (!$bin || strlen($bin) > 10 * 1024 * 1024) fail('La foto no es válida o pesa más de 10 MB');
$info = @getimagesizefromstring($bin);
if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) fail('Formato de imagen no permitido');

// --- Prompt ---
$prompt = "Use the person in the attached photo as the only main character.\n"
    . "Create a brand-new illustration in the style of a traditional Mexican loteria card: vintage lithograph print look, bold dark outlines, "
    . "flat saturated colors, subtle paper grain texture, simple solid background, centered character.\n"
    . "Scene (Spanish): {$carta['escena']}.\n"
    . "Tone: playful and humorous 'despecho' (heartbreak) Mexican pop culture, respectful and family friendly.\n"
    . "Keep the person's face, facial features, skin tone, hairstyle, facial hair and glasses (if any) clearly recognizable.\n"
    . "Vertical 3:4 composition, full bleed, character from the waist or knees up. Do NOT draw any frame or border.\n"
    . "ABSOLUTELY NO text, letters, numbers, words, captions, signatures or logos anywhere in the image.";

$payload = [
    'contents' => [[
        'parts' => [
            ['text' => $prompt],
            ['inline_data' => ['mime_type' => $info['mime'], 'data' => base64_encode($bin)]],
        ],
    ]],
    'generationConfig' => [
        'responseModalities' => ['IMAGE'],
        'imageConfig' => ['aspectRatio' => '3:4'],
    ],
];

$ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . GOOGLE_API_KEY],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 150,
    CURLOPT_CONNECTTIMEOUT => 15,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr = curl_error($ch);
curl_close($ch);

if ($resp === false) fail('No se pudo conectar con el servicio de IA: ' . $cerr, 502);
$json = json_decode($resp, true);
if ($code !== 200) {
    error_log('[foto-ia] Gemini ' . $code . ': ' . substr($resp, 0, 800));
    fail('El servicio de IA respondió con error (' . $code . '). ' . ($json['error']['message'] ?? ''), 502);
}
$genB64 = null;
foreach ($json['candidates'][0]['content']['parts'] ?? [] as $p) {
    $d = $p['inlineData']['data'] ?? $p['inline_data']['data'] ?? null;
    if ($d) { $genB64 = $d; break; }
}
if (!$genB64) {
    $reason = $json['candidates'][0]['finishReason'] ?? ($json['promptFeedback']['blockReason'] ?? 'sin imagen');
    error_log('[foto-ia] Sin imagen: ' . substr($resp, 0, 800));
    fail('La IA no devolvió imagen (' . $reason . '). Intenta con otra foto.', 502);
}

// --- Composición de la carta ---
$gen = imagecreatefromstring(base64_decode($genB64));
if (!$gen) fail('No se pudo procesar la imagen generada', 500);
$card = componer_carta($gen, $num, $carta['titulo']);

$dir = __DIR__ . '/../downloads';
if (!is_dir($dir)) mkdir($dir, 0775, true);
$file = 'loteria_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.jpg';
imagejpeg($card, "$dir/$file", 92);
imagedestroy($card);
limpiar_antiguas($dir);

$seg = round(microtime(true) - $t0, 2);
if (USAR_DB) {
    try {
        db()->prepare("INSERT INTO foto_generaciones (nombre, carta, archivo, ip, segundos, creado) VALUES (?,?,?,?,?,?)")
            ->execute([$nombre, $num, $file, $_SERVER['REMOTE_ADDR'] ?? '', $seg, now()]);
    } catch (Throwable $e) { error_log('[foto-ia] DB: ' . $e->getMessage()); }
}

$base = base_url();
json_out(['ok' => true, 'image' => "downloads/$file", 'page' => "$base/d.php?f=$file", 'file' => $file, 'segundos' => $seg]);


/* ================= helpers ================= */

function hex($img, string $hex)
{
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    return imagecolorallocate($img, $r, $g, $b);
}

/** Dibuja texto centrado ajustando el tamaño para que quepa en $maxW. */
function texto_centrado($img, string $txt, string $font, float $size, int $cx, int $baseline, int $maxW, $color): void
{
    do {
        $bb = imagettfbbox($size, 0, $font, $txt);
        $w = $bb[2] - $bb[0];
        if ($w <= $maxW) break;
        $size -= 2;
    } while ($size > 20);
    imagettftext($img, $size, 0, (int)($cx - $w / 2 - $bb[0]), $baseline, $color, $font, $txt);
}

function componer_carta($gen, int $num, string $titulo)
{
    $W = 1200; $H = 1900;
    $fontMed = realpath(__DIR__ . '/../assets/fonts/Everett-Medium.otf');
    $fontReg = realpath(__DIR__ . '/../assets/fonts/Everett-Regular.otf');

    $img = imagecreatetruecolor($W, $H);
    imagealphablending($img, true);
    $nube = hex($img, '#F2F1EE'); $blanco = hex($img, '#FFFFFF');
    $bosque = hex($img, '#042315'); $rojo = hex($img, '#FF462D');
    imagefilledrectangle($img, 0, 0, $W, $H, $nube);

    // Carta
    $cx0 = 70; $cy0 = 70; $cx1 = $W - 70; $cy1 = 1680;
    imagefilledrectangle($img, $cx0, $cy0, $cx1, $cy1, $bosque);
    imagefilledrectangle($img, $cx0 + 12, $cy0 + 12, $cx1 - 12, $cy1 - 12, $blanco);

    // Ilustración (cover 3:4)
    $ix0 = 112; $iy0 = 112; $iw = $W - 224; $ih = (int)round($iw * 4 / 3);
    $sw = imagesx($gen); $sh = imagesy($gen);
    $scale = max($iw / $sw, $ih / $sh) * 1.05; // recorte extra: elimina bordes/franjas que a veces agrega la IA
    $cw = (int)round($iw / $scale); $ch = (int)round($ih / $scale);
    imagecopyresampled($img, $gen, $ix0, $iy0, (int)(($sw - $cw) / 2), (int)(($sh - $ch) / 2), $iw, $ih, $cw, $ch);
    imagedestroy($gen);
    imagesetthickness($img, 6);
    imagerectangle($img, $ix0, $iy0, $ix0 + $iw, $iy0 + $ih, $bosque);
    imagesetthickness($img, 1);

    // Número de la carta (esquina superior izquierda)
    imagefilledrectangle($img, $ix0, $iy0, $ix0 + 150, $iy0 + 110, $blanco);
    imagesetthickness($img, 6);
    imagerectangle($img, $ix0, $iy0, $ix0 + 150, $iy0 + 110, $bosque);
    imagesetthickness($img, 1);
    texto_centrado($img, (string)$num, $fontMed, 64, $ix0 + 75, $iy0 + 84, 130, $rojo);

    // Título
    $titleTop = $iy0 + $ih;
    $baseline = (int)($titleTop + ($cy1 - 12 - $titleTop) / 2 + 36);
    texto_centrado($img, $titulo, $fontReg, 88, (int)($W / 2), $baseline, $iw - 40, $bosque);

    // Logo oficial Kyndryl (rojo sobre Nube: combinación aprobada)
    $logo = imagecreatefrompng(__DIR__ . '/../assets/kyndryl-logo-red.png');
    $lw = 420; $lh = (int)round($lw * imagesy($logo) / imagesx($logo));
    $ly = (int)($cy1 + ($H - $cy1 - $lh) / 2);
    imagecopyresampled($img, $logo, (int)(($W - $lw) / 2), $ly, 0, 0, $lw, $lh, imagesx($logo), imagesy($logo));
    imagedestroy($logo);

    return $img;
}

function limpiar_antiguas(string $dir): void
{
    $files = glob("$dir/loteria_*.jpg") ?: [];
    if (count($files) <= MAX_FOTOS_GUARDADAS) return;
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($files, MAX_FOTOS_GUARDADAS) as $f) @unlink($f);
}
