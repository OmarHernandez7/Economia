<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Database\Connection;

$issues = [];
$ok = [];

try {
    $pdo = Connection::make();
    $pdo->query('SELECT 1');
    $ok[] = 'Conexion a base de datos: OK';

    $requiredTables = [
        'entrepreneurships',
        'products',
        'business_metrics',
        'research_projects',
        'students',
    ];

    foreach ($requiredTables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->fetch() === false) {
            $issues[] = "Tabla faltante: {$table}";
        } else {
            $ok[] = "Tabla {$table}: OK";
        }
    }
} catch (Throwable $e) {
    $issues[] = 'Conexion DB fallida: ' . $e->getMessage();
}

$uploadsDir = __DIR__ . '/../public/uploads/products';
if (!is_dir($uploadsDir)) {
    if (!mkdir($uploadsDir, 0775, true) && !is_dir($uploadsDir)) {
        $issues[] = 'No se pudo crear la carpeta de uploads en public/uploads/products';
    } else {
        $ok[] = 'Carpeta uploads creada: OK';
    }
}

if (is_dir($uploadsDir)) {
    if (!is_writable($uploadsDir)) {
        $issues[] = 'La carpeta public/uploads/products no tiene permisos de escritura';
    } else {
        $ok[] = 'Permisos de escritura uploads: OK';
    }
}

foreach ($ok as $line) {
    echo "[OK] {$line}\n";
}

if (!empty($issues)) {
    foreach ($issues as $line) {
        echo "[ERROR] {$line}\n";
    }
    exit(1);
}

echo "Healthcheck completado sin errores.\n";
