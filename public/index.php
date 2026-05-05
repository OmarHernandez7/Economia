<?php

declare(strict_types=1);

use App\Controllers\DataController;
use App\Database\Connection;

require_once __DIR__ . '/../src/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($uri === '/') {
    require __DIR__ . '/view.php';
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = Connection::make();
    $controller = new DataController($pdo);
    $bodyRaw = file_get_contents('php://input') ?: '';
    $jsonBody = json_decode($bodyRaw, true);
    $body = is_array($jsonBody) ? $jsonBody : [];
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($contentType, 'multipart/form-data')) {
        $body = $_POST;
    }

    switch ($uri) {
        case '/api/bootstrap':
            echo json_encode($controller->bootstrap(), JSON_UNESCAPED_UNICODE);
            break;

        case '/api/entrepreneurships':
            if ($method === 'POST') {
                echo json_encode($controller->createEntrepreneurship($body), JSON_UNESCAPED_UNICODE);
                break;
            }
            echo json_encode(['data' => $controller->listEntrepreneurships()], JSON_UNESCAPED_UNICODE);
            break;

        case '/api/products':
            if ($method === 'POST') {
                echo json_encode($controller->createProduct($body, $_FILES), JSON_UNESCAPED_UNICODE);
                break;
            }
            echo json_encode(['data' => $controller->listProducts($_GET)], JSON_UNESCAPED_UNICODE);
            break;

        case '/api/projects':
            if ($method === 'POST') {
                echo json_encode($controller->createProject($body), JSON_UNESCAPED_UNICODE);
                break;
            }
            echo json_encode(['data' => $controller->listProjects()], JSON_UNESCAPED_UNICODE);
            break;

        case '/api/students':
            if ($method === 'POST') {
                echo json_encode($controller->createStudent($body), JSON_UNESCAPED_UNICODE);
                break;
            }
            echo json_encode(['data' => $controller->listStudents()], JSON_UNESCAPED_UNICODE);
            break;

        case '/api/business-metrics':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Metodo no permitido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            echo json_encode($controller->addBusinessMetric($body), JSON_UNESCAPED_UNICODE);
            break;

        case '/api/dashboard':
            echo json_encode($controller->dashboard($_GET), JSON_UNESCAPED_UNICODE);
            break;

        case '/api/search':
            echo json_encode($controller->search($_GET), JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada'], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error interno',
        'message' => ($_ENV['APP_DEBUG'] ?? 'false') === 'true' ? $e->getMessage() : 'Activa APP_DEBUG para ver detalles',
    ], JSON_UNESCAPED_UNICODE);
}
