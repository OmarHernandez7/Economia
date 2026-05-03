<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Database\Connection;

$dbName = $_ENV['DB_DATABASE'] ?? 'ml_research';

$pdo = Connection::make(true);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "Base de datos verificada: {$dbName}\n";

$pdoDb = Connection::make();
$schema = file_get_contents(__DIR__ . '/../storage/schema.sql');
$pdoDb->exec($schema);

/**
 * Migraciones ligeras para compatibilidad con esquemas ya existentes.
 */
$columnExists = static function (\PDO $pdo, string $table, string $column) use ($dbName): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $stmt->execute([
        'db' => $dbName,
        'table' => $table,
        'column' => $column,
    ]);
    $row = $stmt->fetch();
    return ((int) ($row['total'] ?? 0)) > 0;
};

if ($columnExists($pdoDb, 'products', 'image_url') && !$columnExists($pdoDb, 'products', 'image_path')) {
    $pdoDb->exec('ALTER TABLE products ADD COLUMN image_path VARCHAR(255) NULL');
    $pdoDb->exec('UPDATE products SET image_path = image_url WHERE image_path IS NULL');
    $pdoDb->exec('ALTER TABLE products MODIFY image_path VARCHAR(255) NOT NULL');
    echo "Migracion aplicada: products.image_path creado desde image_url.\n";
}

if ($columnExists($pdoDb, 'products', 'image_url')) {
    $pdoDb->exec('ALTER TABLE products MODIFY image_url TEXT NULL');
}

echo "Esquema aplicado correctamente.\n";
