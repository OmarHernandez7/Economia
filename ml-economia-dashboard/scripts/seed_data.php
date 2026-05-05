<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Database\Connection;

$pdo = Connection::make();

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
$pdo->exec('TRUNCATE TABLE business_metrics');
$pdo->exec('TRUNCATE TABLE products');
$pdo->exec('TRUNCATE TABLE entrepreneurships');
$pdo->exec('TRUNCATE TABLE research_projects');
$pdo->exec('TRUNCATE TABLE students');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$businessStmt = $pdo->prepare(
    'INSERT INTO entrepreneurships (business_name, owner_name, service_category, location)
     VALUES (:business_name, :owner_name, :service_category, :location)'
);
$productStmt = $pdo->prepare(
    'INSERT INTO products (entrepreneurship_id, product_name, price, image_path)
     VALUES (:entrepreneurship_id, :product_name, :price, :image_path)'
);
$metricStmt = $pdo->prepare(
    'INSERT INTO business_metrics (entrepreneurship_id, month_label, sales_amount, growth_percent, customers_count)
     VALUES (:entrepreneurship_id, :month_label, :sales_amount, :growth_percent, :customers_count)'
);
$projectStmt = $pdo->prepare(
    'INSERT INTO research_projects (project_title, category, status, start_date, description)
     VALUES (:project_title, :category, :status, :start_date, :description)'
);
$studentStmt = $pdo->prepare(
    'INSERT INTO students (full_name, age, dni, account_number, career, email, phone)
     VALUES (:full_name, :age, :dni, :account_number, :career, :email, :phone)'
);

$businesses = [
    ['Cafe El Mirador', 'Sofia Ramirez', 'Cafeteria artesanal', 'Comayagua centro'],
    ['EcoHuerto FM', 'Luis Martinez', 'Produccion organica', 'Barrio Cabañas'],
    ['Textiles Luna', 'Daniela Flores', 'Confeccion de ropa', 'Siguatepeque'],
];

$businessIds = [];
foreach ($businesses as $business) {
    $businessStmt->execute([
        'business_name' => $business[0],
        'owner_name' => $business[1],
        'service_category' => $business[2],
        'location' => $business[3],
    ]);
    $businessIds[] = (int) $pdo->lastInsertId();
}

$products = [
    [$businessIds[0], 'Cafe premium 250g', 145.00, 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085'],
    [$businessIds[0], 'Cheesecake de la casa', 80.00, 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad'],
    [$businessIds[1], 'Canasta de vegetales', 220.00, 'https://images.unsplash.com/photo-1542838132-92c53300491e'],
    [$businessIds[1], 'Mermelada artesanal', 95.00, 'https://images.unsplash.com/photo-1471193945509-9ad0617afabf'],
    [$businessIds[2], 'Blusa bordada', 320.00, 'https://images.unsplash.com/photo-1483985988355-763728e1935b'],
    [$businessIds[2], 'Camisa formal', 390.00, 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04'],
];

foreach ($products as $product) {
    $productStmt->execute([
        'entrepreneurship_id' => $product[0],
        'product_name' => $product[1],
        'price' => $product[2],
        'image_path' => $product[3],
    ]);
}

$months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'];
foreach ($businessIds as $index => $businessId) {
    $baseSales = 12000 + ($index * 3000);
    $previous = $baseSales;
    foreach ($months as $month) {
        $sales = $previous + random_int(-1200, 2200);
        $sales = max(6000, $sales);
        $growth = (($sales - $previous) / max(1, $previous)) * 100;
        $customers = (int) round($sales / 120 + random_int(-8, 12));
        $metricStmt->execute([
            'entrepreneurship_id' => $businessId,
            'month_label' => $month,
            'sales_amount' => $sales,
            'growth_percent' => round($growth, 2),
            'customers_count' => max(10, $customers),
        ]);
        $previous = $sales;
    }
}

$projectStmt->execute([
    'project_title' => 'Impacto del emprendimiento local en empleo juvenil',
    'category' => 'Economia aplicada',
    'status' => 'En ejecucion',
    'start_date' => '2026-02-01',
    'description' => 'Analiza como los microemprendimientos influyen en oportunidades de empleo para jovenes.',
]);
$projectStmt->execute([
    'project_title' => 'Digitalizacion de catalogos para MIPYMES',
    'category' => 'Innovacion tecnologica',
    'status' => 'En formulacion',
    'start_date' => '2026-04-10',
    'description' => 'Propuesta de plataforma web para exhibicion de productos y ventas asistidas por datos.',
]);

$studentStmt->execute([
    'full_name' => 'Ana Lucia Perez',
    'age' => 21,
    'dni' => '0801200400999',
    'account_number' => '20261001001',
    'career' => 'Ingenieria en Sistemas',
    'email' => 'ana.perez@example.com',
    'phone' => '9900-1001',
]);
$studentStmt->execute([
    'full_name' => 'Carlos Mejia',
    'age' => 23,
    'dni' => '0801200200888',
    'account_number' => '20261001002',
    'career' => 'Administracion de Empresas',
    'email' => 'carlos.mejia@example.com',
    'phone' => '9800-2277',
]);

echo "Datos semilla insertados para emprendimientos, proyectos y estudiantes.\n";
