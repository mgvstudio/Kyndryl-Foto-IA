<?php
function schema_sql(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS foto_generaciones (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(80) NOT NULL DEFAULT '',
            carta TINYINT UNSIGNED NOT NULL,
            archivo VARCHAR(80) NOT NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            segundos DECIMAL(6,2) NOT NULL DEFAULT 0,
            creado DATETIME NOT NULL,
            KEY idx_creado (creado)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}
