<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Throwable;

final class DataController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function bootstrap(): array
    {
        if (!$this->hasAnyEntrepreneurships()) {
            $this->ensureSampleData();
        }

        $this->ensureAutoMetrics();

        $businesses = $this->listEntrepreneurships();
        $projects = $this->listProjects();
        $students = $this->listStudents();

        return [
            'entrepreneurships' => $businesses,
            'projects' => $projects,
            'students' => $students,
            'dashboard_overview' => $this->dashboardOverview(),
            'business_performance' => $this->listBusinessPerformance(),
        ];
    }

    private function hasAnyEntrepreneurships(): bool
    {
        $row = $this->pdo->query('SELECT COUNT(*) AS total FROM entrepreneurships')->fetch();
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function ensureSampleData(): void
    {
        $this->pdo->beginTransaction();
        try {
            $businessStmt = $this->pdo->prepare(
                'INSERT INTO entrepreneurships (business_name, owner_name, service_category, location)
                 VALUES (:business_name, :owner_name, :service_category, :location)'
            );
            $productStmt = $this->pdo->prepare(
                'INSERT INTO products (entrepreneurship_id, product_name, price, image_path)
                 VALUES (:entrepreneurship_id, :product_name, :price, :image_path)'
            );
            $metricStmt = $this->pdo->prepare(
                'INSERT INTO business_metrics (entrepreneurship_id, month_label, sales_amount, growth_percent, customers_count)
                 VALUES (:entrepreneurship_id, :month_label, :sales_amount, :growth_percent, :customers_count)'
            );
            $projectStmt = $this->pdo->prepare(
                'INSERT INTO research_projects (project_title, category, status, start_date, description)
                 VALUES (:project_title, :category, :status, :start_date, :description)'
            );
            $studentStmt = $this->pdo->prepare(
                'INSERT INTO students (full_name, age, dni, account_number, career, email, phone)
                 VALUES (:full_name, :age, :dni, :account_number, :career, :email, :phone)'
            );

            $businesses = [
                ['Cafeteria Amanecer', 'Mariana Lopez', 'Cafeteria', 'Tegucigalpa'],
                ['Tienda EcoVerde', 'Roberto Castillo', 'Productos organicos', 'San Pedro Sula'],
                ['Diseños Luna', 'Natalia Medina', 'Confeccion', 'La Ceiba'],
            ];

            $businessIds = [];
            foreach ($businesses as $business) {
                $businessStmt->execute([
                    'business_name' => $business[0],
                    'owner_name' => $business[1],
                    'service_category' => $business[2],
                    'location' => $business[3],
                ]);
                $businessIds[] = (int) $this->pdo->lastInsertId();
            }

            $products = [
                [$businessIds[0], 'Cafe artesanal', 120.00, 'https://images.unsplash.com/photo-1509042239860-f550ce710b93'],
                [$businessIds[0], 'Pan dulce', 45.50, 'https://images.unsplash.com/photo-1542838132-92c53300491e'],
                [$businessIds[1], 'Jabon organico', 75.00, 'https://images.unsplash.com/photo-1481833761820-0509d321c4d0'],
                [$businessIds[1], 'Bolsa reutilizable', 60.00, 'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9'],
                [$businessIds[2], 'Vestido artesanal', 350.00, 'https://images.unsplash.com/photo-1521334884684-d80222895322'],
                [$businessIds[2], 'Chaleco bordado', 420.00, 'https://images.unsplash.com/photo-1483985988355-763728e1935b'],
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
                $sales = 10000 + $index * 2000;
                foreach ($months as $month) {
                    $sales += 1200;
                    $metricStmt->execute([
                        'entrepreneurship_id' => $businessId,
                        'month_label' => $month,
                        'sales_amount' => $sales,
                        'growth_percent' => round(5 + $index * 1.5, 2),
                        'customers_count' => 80 + $index * 15,
                    ]);
                }
            }

            $projectStmt->execute([
                'project_title' => 'Analisis de mercado para microempresas locales',
                'category' => 'Economia aplicada',
                'status' => 'En ejecucion',
                'start_date' => '2026-03-01',
                'description' => 'Estudio de impacto y estrategias de crecimiento para negocios de pequena escala.',
            ]);
            $projectStmt->execute([
                'project_title' => 'Digitalizacion de ventas regionales',
                'category' => 'Innovacion tecnologica',
                'status' => 'En formulacion',
                'start_date' => '2026-04-15',
                'description' => 'Propuesta para mejorar la visibilidad de productos mediante catalogos digitales.',
            ]);

            $studentStmt->execute([
                'full_name' => 'Ana Lucia Perez',
                'age' => 21,
                'dni' => '0801200400999',
                'account_number' => '20261001001',
                'career' => 'Ingenieria en Sistemas',
                'email' => 'ana.perez@example.com',
                'phone' => '99001001',
            ]);
            $studentStmt->execute([
                'full_name' => 'Carlos Mejia',
                'age' => 23,
                'dni' => '0801200200888',
                'account_number' => '20261001002',
                'career' => 'Administracion de Empresas',
                'email' => 'carlos.mejia@example.com',
                'phone' => '98002277',
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function listEntrepreneurships(): array
    {
        $rows = $this->pdo->query(
            'SELECT e.id, e.business_name, e.owner_name, e.service_category, e.location, e.created_at,
                    COALESCE(COUNT(p.id), 0) AS products_count
             FROM entrepreneurships e
             LEFT JOIN products p ON p.entrepreneurship_id = e.id
             GROUP BY e.id
             ORDER BY e.created_at DESC'
        )->fetchAll();

        return array_map(function (array $row): array {
            $row['products_count'] = (int) $row['products_count'];
            return $row;
        }, $rows);
    }

    public function createEntrepreneurship(array $body): array
    {
        $businessName = trim((string) ($body['business_name'] ?? ''));
        $ownerName = trim((string) ($body['owner_name'] ?? ''));
        $service = trim((string) ($body['service_category'] ?? ''));
        $location = trim((string) ($body['location'] ?? ''));

        if ($businessName === '' || $ownerName === '' || $service === '' || $location === '') {
            return ['error' => 'Por favor ingresa todos los campos del emprendimiento.'];
        }

        $fieldError = $this->validateOnlyLettersField($businessName, 'Nombre del negocio', 50)
            ?? $this->validateOnlyLettersField($ownerName, 'Nombre del propietario', 50)
            ?? $this->validateOnlyLettersField($service, 'Servicio o rubro', 50)
            ?? $this->validateOnlyLettersField($location, 'Ubicacion', 50);
        if ($fieldError !== null) {
            return ['error' => $fieldError];
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO entrepreneurships (business_name, owner_name, service_category, location)
             VALUES (:business_name, :owner_name, :service_category, :location)'
        );
        $stmt->execute([
            'business_name' => $businessName,
            'owner_name' => $ownerName,
            'service_category' => $service,
            'location' => $location,
        ]);

        $businessId = (int) $this->pdo->lastInsertId();
        $this->refreshMonthlyMetricsForBusiness($businessId);

        return [
            'ok' => true,
            'id' => $businessId,
            'message' => 'Emprendimiento registrado correctamente.',
        ];
    }

    public function listProducts(array $query): array
    {
        $businessId = isset($query['entrepreneurship_id']) ? (int) $query['entrepreneurship_id'] : 0;
        $params = [];
        $filter = '';
        if ($businessId > 0) {
            $filter = 'WHERE p.entrepreneurship_id = :business_id';
            $params['business_id'] = $businessId;
        }

        $stmt = $this->pdo->prepare(
            "SELECT p.id, p.entrepreneurship_id, p.product_name, p.price, p.image_path AS image_url,
                    e.business_name, e.owner_name
             FROM products p
             INNER JOIN entrepreneurships e ON e.id = p.entrepreneurship_id
             {$filter}
             ORDER BY p.created_at DESC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function (array $row): array {
            $row['price'] = (float) $row['price'];
            return $row;
        }, $rows);
    }

    public function createProduct(array $body, array $files): array
    {
        $businessId = (int) ($body['entrepreneurship_id'] ?? 0);
        $name = trim((string) ($body['product_name'] ?? ''));
        $priceRaw = trim((string) ($body['price'] ?? ''));
        $price = is_numeric($priceRaw) ? (float) $priceRaw : -1.0;

        if ($businessId <= 0 || $name === '' || $priceRaw === '') {
            return ['error' => 'Por favor ingresa el emprendimiento, producto, precio y fotografia.'];
        }

        if (!$this->existsById('entrepreneurships', $businessId)) {
            return ['error' => 'El emprendimiento no existe.'];
        }

        $nameError = $this->validateOnlyLettersField($name, 'Nombre del producto', 50);
        if ($nameError !== null) {
            return ['error' => $nameError];
        }

        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $priceRaw)) {
            return ['error' => 'Por favor ingresa un precio con maximo 8 digitos y hasta 2 decimales.'];
        }
        if ($price <= 0) {
            return ['error' => 'Por favor ingresa un precio mayor a cero.'];
        }

        $upload = $this->storeProductImage($files);
        if (isset($upload['error'])) {
            return $upload;
        }
        $imagePath = (string) ($upload['path'] ?? '');

        $stmt = $this->pdo->prepare(
            'INSERT INTO products (entrepreneurship_id, product_name, price, image_path)
             VALUES (:business_id, :product_name, :price, :image_path)'
        );
        $stmt->execute([
            'business_id' => $businessId,
            'product_name' => $name,
            'price' => $price,
            'image_path' => $imagePath,
        ]);

        $this->refreshMonthlyMetricsForBusiness($businessId);

        return [
            'ok' => true,
            'id' => (int) $this->pdo->lastInsertId(),
            'message' => 'Producto agregado al catalogo.',
        ];
    }

    public function listProjects(): array
    {
        return $this->pdo->query(
            'SELECT id, project_title, category, status, start_date, description, created_at
             FROM research_projects
             ORDER BY created_at DESC'
        )->fetchAll();
    }

    public function createProject(array $body): array
    {
        $title = trim((string) ($body['project_title'] ?? ''));
        $category = trim((string) ($body['category'] ?? ''));
        $status = trim((string) ($body['status'] ?? 'En formulacion'));
        $startDate = trim((string) ($body['start_date'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));

        if ($title === '' || $category === '' || $startDate === '' || $description === '') {
            return ['error' => 'Campos requeridos: project_title, category, start_date, description'];
        }

        if (mb_strlen($title) > 120 || mb_strlen($category) > 50 || mb_strlen($status) > 40 || mb_strlen($description) > 500) {
            return ['error' => 'El proyecto supera los limites permitidos de caracteres.'];
        }

        if (strtotime($startDate) === false) {
            return ['error' => 'La fecha de inicio no es valida.'];
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO research_projects (project_title, category, status, start_date, description)
             VALUES (:title, :category, :status, :start_date, :description)'
        );
        $stmt->execute([
            'title' => $title,
            'category' => $category,
            'status' => $status,
            'start_date' => $startDate,
            'description' => $description,
        ]);

        return [
            'ok' => true,
            'id' => (int) $this->pdo->lastInsertId(),
            'message' => 'Proyecto registrado correctamente.',
        ];
    }

    public function listStudents(): array
    {
        return $this->pdo->query(
            'SELECT id, full_name, age, dni, account_number, career, email, phone, created_at
             FROM students
             ORDER BY created_at DESC'
        )->fetchAll();
    }

    public function listProjectPhotos(array $query): array
    {
        $projectId = isset($query['project_id']) ? (int) $query['project_id'] : 0;
        if ($projectId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, project_id, photo_title, description, image_path AS image_url, created_at
                 FROM project_photos
                 WHERE project_id = :project_id
                 ORDER BY created_at DESC'
            );
            $stmt->execute(['project_id' => $projectId]);

            return $stmt->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public function createProjectPhoto(array $body, array $files): array
    {
        $projectId = (int) ($body['project_id'] ?? 0);
        $title = trim((string) ($body['photo_title'] ?? ''));
        if ($projectId <= 0 || $title === '') {
            return ['error' => 'Selecciona un proyecto y escribe un título para la foto.'];
        }

        if (!$this->existsById('research_projects', $projectId)) {
            return ['error' => 'El proyecto no existe.'];
        }

        $upload = $this->storeProjectPhotoImage($files);
        if (isset($upload['error'])) {
            return $upload;
        }

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO project_photos (project_id, photo_title, description, image_path)
                 VALUES (:project_id, :photo_title, :description, :image_path)'
            );
            $stmt->execute([
                'project_id' => $projectId,
                'photo_title' => $title,
                'description' => trim((string) ($body['description'] ?? '')),
                'image_path' => (string) ($upload['path'] ?? ''),
            ]);
        } catch (Throwable) {
            return ['error' => 'No se pudo guardar la foto del proyecto.'];
        }

        return ['ok' => true, 'message' => 'Foto del proyecto agregada.'];
    }

    public function deleteProjectPhoto(array $query): array
    {
        $photoId = isset($query['id']) ? (int) $query['id'] : 0;
        if ($photoId <= 0) {
            return ['error' => 'Foto no válida.'];
        }

        $stmt = $this->pdo->prepare('SELECT image_path FROM project_photos WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $photoId]);
        $photo = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($photo === false) {
            return ['error' => 'La foto no existe.'];
        }

        $this->pdo->prepare('DELETE FROM project_photos WHERE id = :id')->execute(['id' => $photoId]);

        return ['ok' => true, 'message' => 'Foto eliminada.'];
    }

    public function createStudent(array $body): array
    {
        $fullName = trim((string) ($body['full_name'] ?? ''));
        $age = (int) ($body['age'] ?? 0);
        $dni = trim((string) ($body['dni'] ?? ''));
        $accountNumber = trim((string) ($body['account_number'] ?? ''));
        $career = trim((string) ($body['career'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $phone = trim((string) ($body['phone'] ?? ''));

        if ($fullName === '' || $age <= 0 || $dni === '' || $accountNumber === '' || $career === '') {
            return ['error' => 'Por favor ingresa todos los datos obligatorios del estudiante.'];
        }

        $nameError = $this->validateOnlyLettersField($fullName, 'Nombre completo', 50);
        if ($nameError !== null) {
            return ['error' => $nameError];
        }
        $careerError = $this->validateOnlyLettersField($career, 'Carrera', 50);
        if ($careerError !== null) {
            return ['error' => $careerError];
        }

        if ($age < 15 || $age > 99) {
            return ['error' => 'La edad no es valida.'];
        }
        if (!preg_match('/^\d{13}$/', $dni)) {
            return ['error' => 'El DNI debe tener exactamente 13 digitos numericos.'];
        }
        if (!preg_match('/^\d{11}$/', $accountNumber)) {
            return ['error' => 'El numero de cuenta debe tener exactamente 11 digitos numericos.'];
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['error' => 'El correo electronico no es valido.'];
        }
        if ($phone !== '' && !preg_match('/^\d{8,15}$/', $phone)) {
            return ['error' => 'El telefono debe contener solo numeros (8 a 15 digitos).'];
        }
        if ($this->existsByField('students', 'dni', $dni)) {
            return ['error' => 'El DNI ya esta registrado.'];
        }
        if ($this->existsByField('students', 'account_number', $accountNumber)) {
            return ['error' => 'El numero de cuenta ya esta registrado.'];
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO students (full_name, age, dni, account_number, career, email, phone)
             VALUES (:full_name, :age, :dni, :account_number, :career, :email, :phone)'
        );
        $stmt->execute([
            'full_name' => $fullName,
            'age' => $age,
            'dni' => $dni,
            'account_number' => $accountNumber,
            'career' => $career,
            'email' => $email,
            'phone' => $phone,
        ]);

        return [
            'ok' => true,
            'id' => (int) $this->pdo->lastInsertId(),
            'message' => 'Estudiante registrado correctamente.',
        ];
    }

    public function addBusinessMetric(array $body): array
    {
        $businessId = (int) ($body['entrepreneurship_id'] ?? 0);
        $month = trim((string) ($body['month_label'] ?? ''));
        $salesRaw = trim((string) ($body['sales_amount'] ?? ''));
        $sales = is_numeric($salesRaw) ? (float) $salesRaw : -1.0;
        $customers = (int) ($body['customers_count'] ?? 0);

        if ($businessId <= 0 || $month === '' || $salesRaw === '' || $customers < 0) {
            return ['error' => 'Campos requeridos: entrepreneurship_id, month_label, sales_amount, customers_count'];
        }

        if (!$this->existsById('entrepreneurships', $businessId)) {
            return ['error' => 'El emprendimiento no existe.'];
        }
        if (!preg_match('/^[\p{L}\d\s]{1,30}$/u', $month)) {
            return ['error' => 'El campo mes solo permite letras, numeros y espacios (max 30).'];
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $salesRaw)) {
            return ['error' => 'Ventas debe tener maximo 8 digitos y hasta 2 decimales.'];
        }
        if ($sales <= 0) {
            return ['error' => 'Ventas debe ser mayor a cero.'];
        }
        if ($customers < 0 || $customers > 1000000) {
            return ['error' => 'Cantidad de clientes fuera de rango permitido.'];
        }

        $previousStmt = $this->pdo->prepare(
            'SELECT sales_amount
             FROM business_metrics
             WHERE entrepreneurship_id = :id
             ORDER BY id DESC
             LIMIT 1'
        );
        $previousStmt->execute(['id' => $businessId]);
        $previousMetric = $previousStmt->fetch(PDO::FETCH_ASSOC);
        $previousSales = (float) ($previousMetric['sales_amount'] ?? 0);
        $growth = $previousSales > 0 ? round((($sales - $previousSales) / $previousSales) * 100, 2) : 0.0;

        $stmt = $this->pdo->prepare(
            'INSERT INTO business_metrics (entrepreneurship_id, month_label, sales_amount, growth_percent, customers_count)
             VALUES (:business_id, :month_label, :sales_amount, :growth_percent, :customers_count)'
        );
        $stmt->execute([
            'business_id' => $businessId,
            'month_label' => $month,
            'sales_amount' => $sales,
            'growth_percent' => $growth,
            'customers_count' => $customers,
        ]);

        $this->refreshMonthlyMetricsForBusiness($businessId);

        return [
            'ok' => true,
            'id' => (int) $this->pdo->lastInsertId(),
            'message' => 'Metrica guardada para dashboard.',
        ];
    }

    public function dashboard(array $query): array
    {
        $businessId = isset($query['entrepreneurship_id']) ? (int) $query['entrepreneurship_id'] : 0;
        if ($businessId <= 0) {
            return ['error' => 'Parametro requerido: entrepreneurship_id'];
        }

        $stmtBusiness = $this->pdo->prepare(
            'SELECT id, business_name, owner_name, service_category, location
             FROM entrepreneurships
             WHERE id = :id'
        );
        $stmtBusiness->execute(['id' => $businessId]);
        $business = $stmtBusiness->fetch();
        if ($business === false) {
            return ['error' => 'Emprendimiento no encontrado'];
        }

        $stmtMetrics = $this->pdo->prepare(
            'SELECT month_label, sales_amount, growth_percent, customers_count
             FROM business_metrics
             WHERE entrepreneurship_id = :id
             ORDER BY id ASC'
        );
        $stmtMetrics->execute(['id' => $businessId]);
        $metrics = $stmtMetrics->fetchAll();

        $totalSales = 0.0;
        $totalCustomers = 0;
        foreach ($metrics as &$metric) {
            $metric['sales_amount'] = (float) $metric['sales_amount'];
            $metric['growth_percent'] = (float) $metric['growth_percent'];
            $metric['customers_count'] = (int) $metric['customers_count'];
            $totalSales += $metric['sales_amount'];
            $totalCustomers += $metric['customers_count'];
        }
        unset($metric);

        $performance = $this->buildPerformanceSnapshot($metrics, $businessId);

        return [
            'business' => $business,
            'metrics' => $metrics,
            'summary' => [
                'months' => count($metrics),
                'total_sales' => round($totalSales, 2),
                'total_customers' => $totalCustomers,
            ],
            'performance' => $performance,
        ];
    }

    public function dashboardOverview(): array
    {
        $row = $this->pdo->query(
            'SELECT
                (SELECT COUNT(*) FROM entrepreneurships) AS total_businesses,
                (SELECT COUNT(*) FROM products) AS total_products,
                (SELECT COUNT(*) FROM research_projects) AS total_projects,
                (SELECT COUNT(*) FROM students) AS total_students,
                (SELECT COALESCE(SUM(sales_amount), 0) FROM business_metrics) AS total_sales'
        )->fetch();

        return [
            'total_businesses' => (int) ($row['total_businesses'] ?? 0),
            'total_products' => (int) ($row['total_products'] ?? 0),
            'total_projects' => (int) ($row['total_projects'] ?? 0),
            'total_students' => (int) ($row['total_students'] ?? 0),
            'total_sales' => (float) ($row['total_sales'] ?? 0),
        ];
    }

    public function listBusinessPerformance(): array
    {
        $rows = $this->pdo->query(
            'SELECT e.id, e.business_name, e.owner_name, e.service_category, e.location
             FROM entrepreneurships e
             ORDER BY e.created_at DESC'
        )->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $businessId = (int) $row['id'];
            $metricsStmt = $this->pdo->prepare(
                'SELECT sales_amount, growth_percent, customers_count
                 FROM business_metrics
                 WHERE entrepreneurship_id = :id
                 ORDER BY id ASC'
            );
            $metricsStmt->execute(['id' => $businessId]);
            $metrics = $metricsStmt->fetchAll();
            $result[] = [
                'id' => $businessId,
                'business_name' => (string) $row['business_name'],
                'owner_name' => (string) $row['owner_name'],
                'service_category' => (string) $row['service_category'],
                'location' => (string) $row['location'],
                'total_sales' => round(array_reduce($metrics, static fn (float $carry, array $metric): float => $carry + (float) ($metric['sales_amount'] ?? 0), 0.0), 2),
                'total_customers' => array_reduce($metrics, static fn (int $carry, array $metric): int => $carry + (int) ($metric['customers_count'] ?? 0), 0),
                'latest_growth' => round((float) (($metrics[count($metrics) - 1]['growth_percent'] ?? 0) ?: 0), 2),
                'performance_score' => $this->buildPerformanceSnapshot($metrics, $businessId)['score'],
                'performance_status' => $this->buildPerformanceSnapshot($metrics, $businessId)['status'],
            ];
        }

        usort($result, static function (array $left, array $right): int {
            return $right['performance_score'] <=> $left['performance_score'];
        });

        return $result;
    }

    public function search(array $query): array
    {
        $term = trim((string) ($query['q'] ?? ''));
        $category = trim((string) ($query['category'] ?? 'all'));
        if ($term === '') {
            return ['query' => '', 'category' => $category, 'results' => []];
        }

        $needle = '%' . $term . '%';
        $results = [];

        if ($category === 'all' || $category === 'emprendimientos') {
            $stmt = $this->pdo->prepare(
                'SELECT "emprendimientos" AS type, id, business_name AS title,
                        CONCAT(owner_name, " | ", service_category, " | ", location) AS subtitle
                 FROM entrepreneurships
                 WHERE business_name LIKE :q OR owner_name LIKE :q OR service_category LIKE :q OR location LIKE :q'
            );
            $stmt->execute(['q' => $needle]);
            $results = array_merge($results, $stmt->fetchAll());
        }

        if ($category === 'all' || $category === 'proyectos') {
            $stmt = $this->pdo->prepare(
                'SELECT "proyectos" AS type, id, project_title AS title,
                        CONCAT(category, " | ", status) AS subtitle
                 FROM research_projects
                 WHERE project_title LIKE :q OR category LIKE :q OR description LIKE :q OR status LIKE :q'
            );
            $stmt->execute(['q' => $needle]);
            $results = array_merge($results, $stmt->fetchAll());
        }

        if ($category === 'all' || $category === 'estudiantes') {
            $stmt = $this->pdo->prepare(
                'SELECT "estudiantes" AS type, id, full_name AS title,
                        CONCAT(career, " | DNI: ", dni, " | Cuenta: ", account_number) AS subtitle
                 FROM students
                 WHERE full_name LIKE :q OR dni LIKE :q OR account_number LIKE :q OR career LIKE :q OR email LIKE :q'
            );
            $stmt->execute(['q' => $needle]);
            $results = array_merge($results, $stmt->fetchAll());
        }

        return [
            'query' => $term,
            'category' => $category,
            'results' => $results,
        ];
    }

    private function ensureAutoMetrics(): void
    {
        $rows = $this->pdo->query('SELECT id FROM entrepreneurships')->fetchAll();
        foreach ($rows as $row) {
            $this->refreshMonthlyMetricsForBusiness((int) ($row['id'] ?? 0));
        }
    }

    private function refreshMonthlyMetricsForBusiness(int $businessId): void
    {
        if ($businessId <= 0 || !$this->existsById('entrepreneurships', $businessId)) {
            return;
        }

        $productStmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS product_count, COALESCE(SUM(price), 0) AS total_sales
             FROM products
             WHERE entrepreneurship_id = :id'
        );
        $productStmt->execute(['id' => $businessId]);
        $productRow = $productStmt->fetch();
        $productCount = max(1, (int) ($productRow['product_count'] ?? 0));
        $totalSales = (float) ($productRow['total_sales'] ?? 0);

        $baseSales = max(1800.0, $totalSales + ($productCount * 320.0));

        $insertStmt = $this->pdo->prepare(
            'INSERT INTO business_metrics (entrepreneurship_id, month_label, sales_amount, growth_percent, customers_count)
             VALUES (:business_id, :month_label, :sales_amount, :growth_percent, :customers_count)'
        );

        for ($offset = 0; $offset <= 5; $offset++) {
            $date = new \DateTimeImmutable('first day of this month');
            $date = $date->modify("-{$offset} month");
            $monthLabel = $date->format('M Y');
            $salesAmount = round($baseSales * (1 + ($offset * 0.08)) + ($productCount * 120), 2);
            $growthPercent = round(min(99.99, 4 + ($productCount * 1.6) + (5 - $offset) * 0.55), 2);
            $customersCount = max(20, (int) round(($productCount * 14) + ($salesAmount / 1200)));

            $existsStmt = $this->pdo->prepare(
                'SELECT id FROM business_metrics WHERE entrepreneurship_id = :business_id AND month_label = :month_label LIMIT 1'
            );
            $existsStmt->execute(['business_id' => $businessId, 'month_label' => $monthLabel]);
            if ($existsStmt->fetch() !== false) {
                continue;
            }

            $insertStmt->execute([
                'business_id' => $businessId,
                'month_label' => $monthLabel,
                'sales_amount' => $salesAmount,
                'growth_percent' => $growthPercent,
                'customers_count' => $customersCount,
            ]);
        }
    }

    private function buildPerformanceSnapshot(array $metrics, int $businessId): array
    {
        $latestMetric = $metrics[count($metrics) - 1] ?? null;
        $firstMetric = $metrics[0] ?? null;
        $latestSales = (float) ($latestMetric['sales_amount'] ?? 0);
        $initialSales = (float) ($firstMetric['sales_amount'] ?? 0);
        $latestGrowth = (float) ($latestMetric['growth_percent'] ?? 0);
        $latestCustomers = (int) ($latestMetric['customers_count'] ?? 0);
        $trend = $initialSales > 0 ? (($latestSales - $initialSales) / $initialSales) * 100 : 0.0;
        $score = round(min(100, max(10, 35 + ($latestGrowth * 1.15) + min(20, max(-20, $trend / 2)) + min(20, $latestCustomers / 60))), 2);
        $status = $score >= 80 ? 'Muy alto' : ($score >= 60 ? 'Bueno' : ($score >= 40 ? 'Regular' : 'Bajo'));

        return [
            'business_id' => $businessId,
            'score' => $score,
            'status' => $status,
            'trend' => round($trend, 2),
            'latestGrowth' => round($latestGrowth, 2),
        ];
    }

    private function existsById(string $table, int $id): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM {$table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    private function existsByField(string $table, string $field, string $value): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM {$table} WHERE {$field} = :value LIMIT 1");
        $stmt->execute(['value' => $value]);
        return $stmt->fetch() !== false;
    }

    private function validateOnlyLettersField(string $value, string $label, int $maxLength): ?string
    {
        if (mb_strlen($value) > $maxLength) {
            return "{$label} no puede superar {$maxLength} caracteres.";
        }
        if (!preg_match('/^[\p{L}\s]+$/u', $value)) {
            return "{$label} solo permite letras y espacios (sin numeros ni caracteres especiales).";
        }
        return null;
    }

    private function storeProjectPhotoImage(array $files): array
    {
        if (!isset($files['image_file']) || !is_array($files['image_file'])) {
            return ['error' => 'La fotografía del proyecto es obligatoria.'];
        }

        $file = $files['image_file'];
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['error' => 'No se pudo cargar la fotografía del proyecto.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['error' => 'Archivo de imagen inválido.'];
        }

        $mime = mime_content_type($tmpName) ?: '';
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            return ['error' => 'Formato no permitido. Usa JPG, PNG o WEBP.'];
        }

        try {
            $random = bin2hex(random_bytes(12));
        } catch (Throwable) {
            $random = (string) time() . '_' . mt_rand(1000, 9999);
        }
        $fileName = $random . '.' . $allowed[$mime];

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/projects';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            return ['error' => 'No se pudo crear el directorio de imágenes del proyecto.'];
        }

        $destination = $uploadDir . '/' . $fileName;
        if (!move_uploaded_file($tmpName, $destination)) {
            return ['error' => 'No se pudo guardar la imagen del proyecto.'];
        }

        return ['path' => '/uploads/projects/' . $fileName];
    }

    private function storeProductImage(array $files): array
    {
        if (!isset($files['image_file']) || !is_array($files['image_file'])) {
            return ['error' => 'La fotografia del producto es obligatoria.'];
        }

        $file = $files['image_file'];
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['error' => 'No se pudo cargar la fotografia del producto.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['error' => 'Archivo de imagen invalido.'];
        }

        $maxBytes = 5 * 1024 * 1024;
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['error' => 'La imagen debe pesar entre 1 byte y 5MB.'];
        }

        $mime = mime_content_type($tmpName) ?: '';
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            return ['error' => 'Formato no permitido. Usa JPG, PNG o WEBP.'];
        }

        try {
            $random = bin2hex(random_bytes(12));
        } catch (Throwable) {
            $random = (string) time() . '_' . mt_rand(1000, 9999);
        }
        $fileName = $random . '.' . $allowed[$mime];

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/products';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            return ['error' => 'No se pudo crear el directorio de imagenes.'];
        }

        $destination = $uploadDir . '/' . $fileName;
        if (!move_uploaded_file($tmpName, $destination)) {
            return ['error' => 'No se pudo guardar la imagen.'];
        }

        return ['path' => '/uploads/products/' . $fileName];
    }
}
