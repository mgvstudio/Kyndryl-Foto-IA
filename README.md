# Kyndryl · Foto IA — Lotería del Despecho

Kiosco donde la persona elige una carta de lotería, se toma una foto y Gemini la convierte en carta con el logo de Kyndryl. Al final escanea un QR para descargarla.

## Requisitos
- PHP 8 con extensiones `curl`, `gd` (con FreeType) y `pdo_mysql`
- MySQL / MariaDB (opcional, solo para estadísticas)
- API key de Google AI Studio con acceso a `gemini-2.5-flash-image`

## Instalación
1. Copia `config.example.php` a `config.php` y llena la API key, la base de datos y la contraseña de admin.
2. Copia los archivos de la tipografía Everett (`Everett-Light.otf`, `Everett-Regular.otf`, `Everett-Medium.otf`) en `assets/fonts/`. No se incluyen en el repositorio por su licencia.
3. Da permisos de escritura a `downloads/`.
4. Las tablas se crean solas al primer uso (o importa `database.sql`).

## Páginas
- `index.php` — kiosco
- `galeria.php` — galería de cartas generadas (requiere contraseña)
- `d.php` — página de descarga a la que lleva el QR
