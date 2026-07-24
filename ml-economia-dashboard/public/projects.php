<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Controllers\DataController;
use App\Database\Connection;

$pdo = Connection::make();
$controller = new DataController($pdo);
$projects = $controller->listProjects();
$selectedProjectId = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
$selectedProject = null;
if ($selectedProjectId > 0) {
    foreach ($projects as $project) {
        if ((int) ($project['id'] ?? 0) === $selectedProjectId) {
            $selectedProject = $project;
            break;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyectos | Vista independiente</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="app">
    <main class="container">
        <header class="app-header">
            <div class="header-main">
                <div>
                    <h1>Vista independiente de proyectos</h1>
                    <p class="subtitle">Explora el listado general o entra directamente al detalle de un proyecto.</p>
                </div>
                <div class="header-actions">
                    <a href="/" class="small-btn" style="text-decoration:none; display:inline-block;">Volver al inicio</a>
                </div>
            </div>
        </header>

        <?php if ($selectedProject): ?>
            <section class="panel">
                <div class="section-header">
                    <h2>Detalle del proyecto</h2>
                    <a href="/" class="small-btn" style="text-decoration:none; display:inline-block;">Regresar</a>
                </div>
                <article class="project-focus-card">
                    <h3 class="project-focus-title"><?= htmlspecialchars((string) ($selectedProject['project_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="project-focus-meta">
                        <span class="project-focus-chip"><?= htmlspecialchars((string) ($selectedProject['category'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="project-focus-chip"><?= htmlspecialchars((string) ($selectedProject['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="project-focus-grid">
                        <div><strong>Fecha de inicio</strong><br><?= htmlspecialchars((string) ($selectedProject['start_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                        <div><strong>Estado</strong><br><?= htmlspecialchars((string) ($selectedProject['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                        <div><strong>Categoría</strong><br><?= htmlspecialchars((string) ($selectedProject['category'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="project-focus-description">
                        <?= nl2br(htmlspecialchars((string) ($selectedProject['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                </article>
            </section>
        <?php else: ?>
            <section class="panel">
                <p class="empty">No hay un proyecto seleccionado.</p>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
