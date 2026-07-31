<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Emprendimientos y Registro Academico</title>
    <link rel="stylesheet" href="/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="app">
    <main class="container">
        <header class="app-header">
            <h1>Sistema de registro academico y sistematización de FCEAC</h1>
            <p class="subtitle">Gestion de negocios, proyectos de investigación, estudiantes y dashboard de crecimiento.</p>
        </header>

        <section class="cards">
            <div class="card"><span>Emprendimientos</span><strong id="kpiBusinesses">0</strong></div>
            <div class="card"><span>Productos</span><strong id="kpiProducts">0</strong></div>
            <div class="card"><span>Proyectos</span><strong id="kpiProjects">0</strong></div>
            <div class="card"><span>Estudiantes</span><strong id="kpiStudents">0</strong></div>
            <div class="card"><span>Ventas acumuladas</span><strong id="kpiSales">L 0.00</strong></div>
        </section>

        <section class="panel toolbar">
            <div class="tabs">
                <button class="tab-btn active" data-tab="emprendimientos">Emprendimientos</button>
                <button class="tab-btn" data-tab="proyectos">Proyectos</button>
                <button class="tab-btn" data-tab="estudiantes">Estudiantes</button>
                <button class="tab-btn" data-tab="dashboard">Dashboard</button>
            </div>

            <form id="searchForm" class="search-form">
                <input type="text" id="searchInput" placeholder="Buscar por nombre, DNI, categoria, negocio, etc." required>
                <select id="searchCategory">
                    <option value="all">Todo</option>
                    <option value="emprendimientos">Emprendimientos</option>
                    <option value="proyectos">Proyectos</option>
                    <option value="estudiantes">Estudiantes</option>
                </select>
                <button type="submit">Buscar</button>
            </form>
            <div id="searchResults" class="search-results"></div>
        </section>

        <section id="tab-emprendimientos" class="tab-panel active">
            <div class="split">
                <section class="panel">
                    <h2>Registrar emprendimiento</h2>
                    <form id="businessForm">
                        <label>Nombre del negocio<input type="text" name="business_name" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" required></label>
                        <label>Nombre del propietario<input type="text" name="owner_name" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" required></label>
                        <label>Servicio / rubro<input type="text" name="service_category" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" placeholder="Ejemplo: Reposteria, Informatica, etc." required></label>
                        <label>Ubicacion<input type="text" name="location" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" placeholder="Ejemplo: Tegucigalpa, Comayagua, etc." required></label>
                        <button type="submit">Guardar emprendimiento</button>
                    </form>
                    <p id="businessMsg" class="result-text"></p>
                </section>

                <section class="panel">
                    <h2>Agregar producto al catalogo</h2>
                    <form id="productForm" enctype="multipart/form-data">
                        <label>Emprendimiento
                            <select id="productBusinessSelect" name="entrepreneurship_id" required></select>
                        </label>
                        <label>Producto<input type="text" name="product_name" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" required></label>
                        <label>Precio<input type="number" step="0.01" min="0.01" max="999999.99" name="price" placeholder="Ejemplo: 100.00" required></label>
                        <label>Fotografia del dispositivo<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" required></label>
                        <button type="submit">Guardar producto</button>
                    </form>
                    <p id="productMsg" class="result-text"></p>
                </section>
            </div>

            <section class="panel">
                <h2>Listado de negocios existentes</h2>
                <div id="businessList" class="list-container"></div>
            </section>

            <section class="panel">
                <h2>Catalogo de fotografias y precios</h2>
                <div id="catalogGrid" class="catalog-grid"></div>
            </section>
        </section>

        <section id="tab-proyectos" class="tab-panel">
            <div class="split">
                <section class="panel">
                    <h2>Registrar proyecto de investigacion</h2>
                    <form id="projectForm">
                        <label>Titulo<input type="text" name="project_title" maxlength="120" required></label>
                        <label>Categoria<input type="text" name="category" maxlength="50" required></label>
                        <label>Estado<input type="text" name="status" maxlength="40" value="En formulacion" required></label>
                        <label>Fecha de inicio<input type="date" name="start_date" required></label>
                        <label>Descripcion<textarea name="description" rows="4" maxlength="500" required></textarea></label>
                        <button type="submit">Guardar proyecto</button>
                    </form>
                    <p id="projectMsg" class="result-text"></p>
                </section>

                <section class="panel">
                    <div class="section-header">
                        <h2>Vista independiente de proyectos</h2>
                        <a href="/proyectos" class="small-btn" style="text-decoration:none; display:inline-block;">Abrir listado y detalle</a>
                    </div>
                    <p class="empty">La lista completa y el detalle de cada proyecto se muestran en una vista separada, fuera del panel principal.</p>
                </section>
            </div>
        </section>

        <section id="tab-estudiantes" class="tab-panel">
            <div class="split">
                <section class="panel">
                    <h2>Registrar estudiante</h2>
                    <form id="studentForm">
                        <label>Nombre completo<input type="text" name="full_name" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" required></label>
                        <label>Edad<input type="number" min="18" max="99" step="1" name="age" placeholder="Ejemplo: 20" required></label>
                        <label>DNI<input type="text" name="dni" maxlength="13" pattern="[0-9]{13}" required></label>
                        <label>Numero de cuenta<input type="text" name="account_number" maxlength="11" pattern="[0-9]{11}" required></label>
                        <label>Carrera<input type="text" name="career" maxlength="50" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" required></label>
                        <label>Email<input type="email" maxlength="120" name="email"></label>
                        <label>Telefono<input type="text" maxlength="15" pattern="[0-9]{8,15}" name="phone"></label>
                        <button type="submit">Guardar estudiante</button>
                    </form>
                    <p id="studentMsg" class="result-text"></p>
                </section>

                <section class="panel">
                    <h2>Listado de estudiantes</h2>
                    <div id="studentsList" class="list-container"></div>
                </section>
            </div>
        </section>

        <section id="tab-dashboard" class="tab-panel">
            <div class="split">
                <section class="panel">
                    <h2>Seleccionar negocio para dashboard</h2>
                    <form id="dashboardForm">
                        <label>Emprendimiento
                            <select id="dashboardBusinessSelect" required></select>
                        </label>
                        <button type="submit">Ver dashboard de crecimiento</button>
                    </form>
                    <div id="dashboardSummary" class="result-text"></div>
                </section>

                <section class="panel">
                    <h2>Registrar metrica mensual</h2>
                    <form id="metricForm">
                        <label>Emprendimiento
                            <select id="metricBusinessSelect" name="entrepreneurship_id" required></select>
                        </label>
                        <label>Mes<input type="text" name="month_label" maxlength="30" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ0-9 ]+" placeholder="Ej: Jul 2026" required></label>
                        <label>Ventas (L)<input type="number" step="0.01" min="0.01" max="99999999.99" name="sales_amount" placeholder="Ejemplo: 100.00" required></label>
                        <label>Clientes<input type="number" min="0" name="customers_count" required></label>
                        <button type="submit">Guardar metrica</button>
                    </form>
                    <p id="metricMsg" class="result-text"></p>
                </section>
            </div>

            <section class="panel">
                <h2>Panel ejecutivo de desempeño</h2>
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="dashboard-label">Rendimiento general</div>
                        <div id="performanceScore" class="dashboard-value">0%</div>
                        <div id="performanceStatus" class="dashboard-caption">Sin datos</div>
                    </div>
                    <div class="dashboard-card">
                        <div class="dashboard-label">Tendencia</div>
                        <div id="performanceTrend" class="dashboard-value">0%</div>
                        <div class="dashboard-caption">Variación entre el primer y último mes</div>
                    </div>
                    <div class="dashboard-card">
                        <div class="dashboard-label">Último crecimiento</div>
                        <div id="latestGrowth" class="dashboard-value">0%</div>
                        <div class="dashboard-caption">Crecimiento del último periodo</div>
                    </div>
                </div>
                <div class="chart-grid">
                    <div class="chart-wrap"><canvas id="businessChart"></canvas></div>
                    <div class="chart-wrap"><canvas id="businessPieChart"></canvas></div>
                </div>
                <div id="businessPerformanceList" class="performance-list"></div>
            </section>
        </section>
    </main>

    <script src="/app.js"></script>
</body>
</html>
