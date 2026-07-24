const state = {
  businesses: [],
  projects: [],
  students: [],
  products: [],
  projectPhotos: [],
  currentProjectId: null,
  businessPerformance: [],
};

const money = (value) => `L ${Number(value || 0).toFixed(2)}`;
const kpiBusinesses = document.getElementById("kpiBusinesses");
const kpiProducts = document.getElementById("kpiProducts");
const kpiProjects = document.getElementById("kpiProjects");
const kpiStudents = document.getElementById("kpiStudents");
const kpiSales = document.getElementById("kpiSales");
const businessList = document.getElementById("businessList");
const projectsList = document.getElementById("projectsList");
const studentsList = document.getElementById("studentsList");
const catalogGrid = document.getElementById("catalogGrid");
const searchResults = document.getElementById("searchResults");
const dashboardSummary = document.getElementById("dashboardSummary");
const projectDetail = document.getElementById("projectDetail");
const projectFocusPanel = document.getElementById("projectFocusPanel");
const projectFocusContent = document.getElementById("projectFocusContent");
const closeProjectViewBtn = document.getElementById("closeProjectViewBtn");
const backToProjectsBtn = document.getElementById("backToProjectsBtn");
const performanceScore = document.getElementById("performanceScore");
const performanceStatus = document.getElementById("performanceStatus");
const performanceTrend = document.getElementById("performanceTrend");
const latestGrowth = document.getElementById("latestGrowth");
const businessPerformanceList = document.getElementById("businessPerformanceList");
const projectPhotosContainer = document.getElementById("projectPhotosContainer");
const projectPhotoForm = document.getElementById("projectPhotoForm");
const logoutBtn = document.getElementById("logoutBtn");
const userBadge = document.getElementById("userBadge");

const chartCtx = document.getElementById("businessChart");
const pieCtx = document.getElementById("businessPieChart");
const dashboardChart =
  chartCtx && typeof Chart !== "undefined"
    ? new Chart(chartCtx, {
        type: "line",
        data: {
          labels: [],
          datasets: [
            {
              label: "Ventas (L)",
              data: [],
              borderColor: "#f59e0b",
              backgroundColor: "rgba(245,158,11,.22)",
              yAxisID: "ySales",
              tension: 0.35,
            },
            {
              label: "Crecimiento (%)",
              data: [],
              borderColor: "#2563eb",
              backgroundColor: "rgba(37,99,235,.18)",
              yAxisID: "yGrowth",
              tension: 0.35,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: "bottom" } },
          scales: {
            ySales: { type: "linear", position: "left" },
            yGrowth: { type: "linear", position: "right", grid: { drawOnChartArea: false } },
          },
        },
      })
    : null;
const pieChart =
  pieCtx && typeof Chart !== "undefined"
    ? new Chart(pieCtx, {
        type: "doughnut",
        data: {
          labels: [],
          datasets: [
            {
              data: [],
              backgroundColor: ["#2563eb", "#f59e0b", "#10b981", "#ef4444", "#8b5cf6"],
              borderWidth: 0,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: "bottom" } },
        },
      })
    : null;

function setMessage(id, text, isError = false) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = text;
  el.style.color = isError ? "#ef4444" : "#9ca3af";
}

function renderBusinesses() {
  if (state.businesses.length === 0) {
    businessList.innerHTML = '<p class="empty">No hay emprendimientos registrados.</p>';
    return;
  }
  businessList.innerHTML = state.businesses
    .map(
      (b) => `
      <article class="item">
        <h3>${b.business_name}</h3>
        <p><strong>Propietario:</strong> ${b.owner_name}</p>
        <p><strong>Rubro:</strong> ${b.service_category}</p>
        <p><strong>Ubicacion:</strong> ${b.location}</p>
        <p><strong>Productos:</strong> ${b.products_count}</p>
        <button class="small-btn" data-dashboard-id="${b.id}">Ver dashboard</button>
      </article>
    `
    )
    .join("");
}

function renderProjects() {
  if (!projectsList) return;
  if (state.projects.length === 0) {
    projectsList.innerHTML = '<p class="empty">No hay proyectos registrados.</p>';
    return;
  }
  projectsList.innerHTML = state.projects
    .map(
      (p) => `
      <article class="item">
        <h3>${p.project_title}</h3>
        <p><strong>Categoria:</strong> ${p.category}</p>
        <p><strong>Estado:</strong> ${p.status}</p>
        <p><strong>Inicio:</strong> ${p.start_date}</p>
        <p>${p.description}</p>
        <a class="small-btn" href="/proyectos/${p.id}" style="text-decoration:none; display:inline-block;">Ver proyecto</a>
      </article>
    `
    )
    .join("");
}

function renderProjectDetail(project) {
  if (!projectDetail) return;
  if (!project) {
    projectDetail.innerHTML = '<p class="empty">Selecciona un proyecto para ver su información completa.</p>';
    return;
  }
  projectDetail.innerHTML = `
    <div class="project-detail-grid">
      <div><strong>Título:</strong> ${project.project_title}</div>
      <div><strong>Categoría:</strong> ${project.category}</div>
      <div><strong>Estado:</strong> ${project.status}</div>
      <div><strong>Fecha de inicio:</strong> ${project.start_date}</div>
      <div><strong>Descripción:</strong> ${project.description}</div>
    </div>
  `;
}

function renderProjectFocusView(project) {
  if (!projectFocusPanel || !projectFocusContent) return;
  if (!project) {
    projectFocusPanel.style.display = "none";
    projectFocusContent.innerHTML = '<p class="empty">Selecciona un proyecto para ver su información completa.</p>';
    return;
  }

  projectFocusPanel.style.display = "block";
  projectFocusContent.innerHTML = `
    <article class="project-focus-card">
      <h3 class="project-focus-title">${project.project_title}</h3>
      <div class="project-focus-meta">
        <span class="project-focus-chip">${project.category}</span>
        <span class="project-focus-chip">${project.status}</span>
      </div>
      <div class="project-focus-grid">
        <div><strong>Fecha de inicio</strong><br>${project.start_date}</div>
        <div><strong>Estado</strong><br>${project.status}</div>
        <div><strong>Categoría</strong><br>${project.category}</div>
      </div>
      <div class="project-focus-description">${project.description}</div>
    </article>
  `;
}

function renderProjectPhotos() {
  if (!projectPhotosContainer) return;
  if (state.projectPhotos.length === 0) {
    projectPhotosContainer.innerHTML = '<p class="empty">No hay fotos en este proyecto.</p>';
    return;
  }
  projectPhotosContainer.innerHTML = state.projectPhotos
    .map(
      (photo) => `
      <article class="photo-card">
        <div class="photo-image-wrap">
          <img src="${photo.image_url}" alt="${photo.photo_title}" loading="lazy">
        </div>
        <div class="photo-info">
          <h4>${photo.photo_title}</h4>
          <p>${photo.description || 'Sin descripcion'}</p>
          <small>${new Date(photo.created_at).toLocaleDateString('es-ES')}</small>
          <div class="photo-actions">
            <button class="delete-photo-btn" data-id="${photo.id}">Eliminar</button>
          </div>
        </div>
      </article>
    `
    )
    .join("");
}

function renderStudents() {
  if (state.students.length === 0) {
    studentsList.innerHTML = '<p class="empty">No hay estudiantes registrados.</p>';
    return;
  }
  studentsList.innerHTML = state.students
    .map(
      (s) => `
      <article class="item">
        <h3>${s.full_name}</h3>
        <p><strong>Edad:</strong> ${s.age} | <strong>Carrera:</strong> ${s.career}</p>
        <p><strong>DNI:</strong> ${s.dni}</p>
        <p><strong>Cuenta:</strong> ${s.account_number}</p>
        <p><strong>Email:</strong> ${s.email || "-"}</p>
        <p><strong>Telefono:</strong> ${s.phone || "-"}</p>
      </article>
    `
    )
    .join("");
}

function renderCatalog() {
  if (state.products.length === 0) {
    catalogGrid.innerHTML = '<p class="empty">No hay productos en el catalogo.</p>';
    return;
  }
  catalogGrid.innerHTML = state.products
    .map(
      (p) => `
      <article class="product-card">
        <div class="product-image-wrap">
          <img src="${p.image_url}" alt="${p.product_name}" loading="lazy">
        </div>
        <div class="product-info">
          <h3>${p.product_name}</h3>
          <p>${p.business_name} - ${p.owner_name}</p>
          <strong>${money(p.price)}</strong>
        </div>
      </article>
    `
    )
    .join("");
}

function fillBusinessSelects() {
  const selects = [
    document.getElementById("productBusinessSelect"),
    document.getElementById("dashboardBusinessSelect"),
    document.getElementById("metricBusinessSelect"),
  ];
  const options = state.businesses
    .map((b) => `<option value="${b.id}">${b.business_name} (${b.owner_name})</option>`)
    .join("");
  selects.forEach((select) => {
    if (!select) return;
    select.innerHTML = options;
  });
}

function fillProjectSelects() {
  const select = document.getElementById("photoProjectSelect");
  if (!select) return;
  const options = state.projects
    .map((p) => `<option value="${p.id}">${p.project_title}</option>`)
    .join("");
  select.innerHTML = options;
}

async function loadProjectPhotos(projectId) {
  const selectedProject = state.projects.find((project) => String(project.id) === String(projectId)) || null;
  renderProjectDetail(selectedProject);
  renderProjectFocusView(selectedProject);

  if (!projectPhotosContainer) {
    state.projectPhotos = [];
    state.currentProjectId = projectId;
    return;
  }

  try {
    const json = await fetchJson(`/api/project-photos?project_id=${encodeURIComponent(projectId)}`);
    state.projectPhotos = json.data || [];
    state.currentProjectId = projectId;
    renderProjectPhotos();
  } catch (error) {
    state.projectPhotos = [];
    state.currentProjectId = projectId;
    renderProjectPhotos();
    projectPhotosContainer.innerHTML = `<p class="empty">${error.message}</p>`;
  }
}

function renderOverview(overview) {
  kpiBusinesses.textContent = String(overview.total_businesses || 0);
  kpiProducts.textContent = String(overview.total_products || 0);
  kpiProjects.textContent = String(overview.total_projects || 0);
  kpiStudents.textContent = String(overview.total_students || 0);
  kpiSales.textContent = money(overview.total_sales || 0);
}

async function fetchJson(url, options = {}) {
  const res = await fetch(url, options);
  const json = await res.json();
  if (!res.ok || json.error) {
    throw new Error(json.error || "Error de servidor");
  }
  return json;
}

async function loadUserSession() {
  try {
    const json = await fetchJson('/api/auth/check');
    if (userBadge && json.user) {
      userBadge.textContent = `Bienvenido, ${json.user.full_name}`;
    }
    return true;
  } catch {
    return true;
  }
}

logoutBtn?.addEventListener('click', async () => {
  try {
    await fetchJson('/api/auth/logout', { method: 'POST' });
  } catch {
    // Ignorar cualquier error y continuar.
  }
  window.location.href = '/';
});

async function loadProducts() {
  const json = await fetchJson("/api/products");
  state.products = json.data || [];
  renderCatalog();
}

async function loadBootstrap() {
  const json = await fetchJson("/api/bootstrap");
  state.businesses = json.entrepreneurships || [];
  state.projects = json.projects || [];
  state.students = json.students || [];
  state.businessPerformance = json.business_performance || [];
  renderOverview(json.dashboard_overview || {});
  renderPerformanceList(state.businessPerformance);
  renderBusinesses();
  renderProjects();
  renderStudents();
  fillBusinessSelects();
  fillProjectSelects();
  await loadProducts();
}

async function postForm(url, formElement) {
  const data = Object.fromEntries(new FormData(formElement).entries());
  return fetchJson(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
}

function hasOnlyLettersAndSpaces(value) {
  return /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/.test(value);
}

function enforceEightDigitMoneyInput(input) {
  if (!input) return;
  input.addEventListener("input", () => {
    let raw = String(input.value || "").replace(",", ".");
    if (raw === "") return;

    raw = raw.replace(/[^\d.]/g, "");
    const parts = raw.split(".");
    let intPart = parts[0].slice(0, 8);
    let decimalPart = parts.length > 1 ? parts.slice(1).join("").slice(0, 2) : "";
    input.value = decimalPart !== "" ? `${intPart}.${decimalPart}` : intPart;
  });
}

enforceEightDigitMoneyInput(document.querySelector('input[name="price"]'));
enforceEightDigitMoneyInput(document.querySelector('input[name="sales_amount"]'));

document.getElementById("businessForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const fields = ["business_name", "owner_name", "service_category", "location"];
  for (const field of fields) {
    const value = String(formData.get(field) || "").trim();
    if (value.length === 0 || value.length > 50 || !hasOnlyLettersAndSpaces(value)) {
      setMessage("businessMsg", "Por favor ingresa datos validos del emprendimiento: solo letras y maximo 50 caracteres.", true);
      return;
    }
  }
  try {
    const res = await postForm("/api/entrepreneurships", e.target);
    setMessage("businessMsg", res.message);
    e.target.reset();
    await loadBootstrap();
  } catch (error) {
    setMessage("businessMsg", error.message, true);
  }
});

document.getElementById("productForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const productName = String(formData.get("product_name") || "").trim();
  const priceRaw = String(formData.get("price") || "").trim();
  const imageFile = formData.get("image_file");

  if (!hasOnlyLettersAndSpaces(productName) || productName.length > 50) {
    setMessage("productMsg", "Por favor ingresa un nombre de producto valido (solo letras y maximo 50 caracteres).", true);
    return;
  }
  if (!/^\d{1,8}(\.\d{1,2})?$/.test(priceRaw) || Number(priceRaw) <= 0) {
    setMessage("productMsg", "Por favor ingresa un precio mayor a 0 y con maximo 8 digitos.", true);
    return;
  }
  if (!(imageFile instanceof File) || imageFile.size <= 0) {
    setMessage("productMsg", "Por favor ingresa una fotografia del dispositivo.", true);
    return;
  }

  try {
    const res = await fetchJson("/api/products", {
      method: "POST",
      body: formData,
    });
    setMessage("productMsg", res.message);
    e.target.reset();
    await loadBootstrap();
  } catch (error) {
    setMessage("productMsg", error.message, true);
  }
});

document.getElementById("projectForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  try {
    const res = await postForm("/api/projects", e.target);
    setMessage("projectMsg", res.message);
    e.target.reset();
    await loadBootstrap();
  } catch (error) {
    setMessage("projectMsg", error.message, true);
  }
});

projectPhotoForm?.addEventListener("submit", async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const projectId = formData.get("project_id");
  const photoTitle = String(formData.get("photo_title") || "").trim();
  const imageFile = formData.get("image_file");

  if (!projectId) {
    setMessage("projectPhotoMsg", "Por favor selecciona un proyecto.", true);
    return;
  }
  if (photoTitle.length === 0 || photoTitle.length > 100) {
    setMessage("projectPhotoMsg", "Por favor ingresa un titulo de foto (1-100 caracteres).", true);
    return;
  }
  if (!(imageFile instanceof File) || imageFile.size <= 0) {
    setMessage("projectPhotoMsg", "Por favor ingresa una fotografia.", true);
    return;
  }

  try {
    const res = await fetchJson("/api/project-photos", {
      method: "POST",
      body: formData,
    });
    setMessage("projectPhotoMsg", res.message);
    e.target.reset();
    if (state.currentProjectId) {
      await loadProjectPhotos(state.currentProjectId);
    }
  } catch (error) {
    setMessage("projectPhotoMsg", error.message, true);
  }
});


document.getElementById("studentForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const fullName = String(formData.get("full_name") || "").trim();
  const career = String(formData.get("career") || "").trim();
  const dni = String(formData.get("dni") || "").trim();
  const account = String(formData.get("account_number") || "").trim();
  const age = Number(formData.get("age") || 0);

  if (!hasOnlyLettersAndSpaces(fullName) || fullName.length > 50) {
    setMessage("studentMsg", "Por favor ingresa un nombre valido: solo letras y maximo 50 caracteres.", true);
    return;
  }
  if (!hasOnlyLettersAndSpaces(career) || career.length > 50) {
    setMessage("studentMsg", "Por favor ingresa una carrera valida: solo letras y maximo 50 caracteres.", true);
    return;
  }
  if (!/^\d{13}$/.test(dni)) {
    setMessage("studentMsg", "Por favor ingresa un DNI de 13 digitos numericos.", true);
    return;
  }
  if (!/^\d{11}$/.test(account)) {
    setMessage("studentMsg", "Por favor ingresa un numero de cuenta de 11 digitos numericos.", true);
    return;
  }
  if (age < 15 || age > 99) {
    setMessage("studentMsg", "Por favor ingresa una edad entre 15 y 99.", true);
    return;
  }

  try {
    const res = await postForm("/api/students", e.target);
    setMessage("studentMsg", res.message);
    e.target.reset();
    await loadBootstrap();
  } catch (error) {
    setMessage("studentMsg", error.message, true);
  }
});

document.getElementById("metricForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const month = String(formData.get("month_label") || "").trim();
  const sales = String(formData.get("sales_amount") || "").trim();
  const customers = String(formData.get("customers_count") || "").trim();
  if (!/^[A-Za-zÁÉÍÓÚáéíóúÑñ0-9 ]{1,30}$/.test(month)) {
    setMessage("metricMsg", "Por favor ingresa un mes valido (solo letras, numeros y maximo 30 caracteres).", true);
    return;
  }
  if (!/^\d{1,8}(\.\d{1,2})?$/.test(sales) || Number(sales) <= 0) {
    setMessage("metricMsg", "Por favor ingresa ventas mayores a 0 y con maximo 8 digitos.", true);
    return;
  }
  if (!/^\d+$/.test(customers) || Number(customers) < 0) {
    setMessage("metricMsg", "Por favor ingresa una cantidad de clientes valida.", true);
    return;
  }
  try {
    const res = await postForm("/api/business-metrics", e.target);
    setMessage("metricMsg", res.message);
    e.target.reset();
    await loadBootstrap();
    const selectedBusinessId = document.getElementById("dashboardBusinessSelect").value || document.getElementById("metricBusinessSelect").value;
    if (selectedBusinessId) {
      await loadDashboardByBusinessId(selectedBusinessId);
    }
  } catch (error) {
    setMessage("metricMsg", error.message, true);
  }
});

function renderPerformanceList(items) {
  if (!businessPerformanceList) return;
  if (!items || items.length === 0) {
    businessPerformanceList.innerHTML = '<p class="empty">No hay desempeño registrado aún.</p>';
    return;
  }
  businessPerformanceList.innerHTML = items
    .map((item) => `
      <article class="performance-item">
        <div>
          <strong>${item.business_name}</strong>
          <div class="dashboard-caption">${item.service_category} • ${item.location}</div>
        </div>
        <div style="text-align:right">
          <strong>${item.performance_score}%</strong>
          <div class="dashboard-caption">${item.performance_status}</div>
        </div>
      </article>
    `)
    .join("");
}

async function loadDashboardByBusinessId(businessId) {
  const json = await fetchJson(`/api/dashboard?entrepreneurship_id=${encodeURIComponent(businessId)}`);
  dashboardSummary.textContent = `Negocio: ${json.business.business_name} | Meses: ${json.summary.months} | Ventas: ${money(json.summary.total_sales)} | Clientes: ${json.summary.total_customers}`;

  if (performanceScore) {
    performanceScore.textContent = `${(json.performance?.score || 0).toFixed(0)}%`;
  }
  if (performanceStatus) {
    performanceStatus.textContent = json.performance?.status || "Sin datos";
  }
  if (performanceTrend) {
    performanceTrend.textContent = `${(json.performance?.trend || 0).toFixed(1)}%`;
  }
  if (latestGrowth) {
    latestGrowth.textContent = `${(json.performance?.latestGrowth || 0).toFixed(1)}%`;
  }

  if (dashboardChart) {
    dashboardChart.data.labels = (json.metrics || []).map((m) => m.month_label);
    dashboardChart.data.datasets[0].data = (json.metrics || []).map((m) => m.sales_amount);
    dashboardChart.data.datasets[1].data = (json.metrics || []).map((m) => m.growth_percent);
    dashboardChart.update();
  }

  if (pieChart && state.businessPerformance?.length) {
    pieChart.data.labels = state.businessPerformance.slice(0, 5).map((item) => item.business_name);
    pieChart.data.datasets[0].data = state.businessPerformance.slice(0, 5).map((item) => item.performance_score);
    pieChart.update();
  }
}

document.getElementById("dashboardForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const businessId = document.getElementById("dashboardBusinessSelect").value;
  if (!businessId) return;
  try {
    await loadDashboardByBusinessId(businessId);
  } catch (error) {
    dashboardSummary.textContent = error.message;
  }
});

businessList.addEventListener("click", async (e) => {
  const button = e.target.closest("[data-dashboard-id]");
  if (!button) return;
  const id = button.getAttribute("data-dashboard-id");
  document.getElementById("dashboardBusinessSelect").value = id;
  document.querySelector('[data-tab="dashboard"]').click();
  await loadDashboardByBusinessId(id);
});

document.getElementById("searchForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const q = document.getElementById("searchInput").value.trim();
  const category = document.getElementById("searchCategory").value;
  if (!q) return;

  try {
    const json = await fetchJson(`/api/search?q=${encodeURIComponent(q)}&category=${encodeURIComponent(category)}`);
    const items = json.results || [];
    if (items.length === 0) {
      searchResults.innerHTML = "<p class='empty'>Sin resultados.</p>";
      return;
    }
    searchResults.innerHTML = items
      .map((r) => `<article class="search-item"><strong>${r.type}</strong> - ${r.title}<br><span>${r.subtitle}</span></article>`)
      .join("");
  } catch (error) {
    searchResults.innerHTML = `<p class='empty'>${error.message}</p>`;
  }
});

projectsList?.addEventListener("click", async (e) => {
  const button = e.target.closest("[data-project-id]");
  if (!button) return;
  const projectId = button.getAttribute("data-project-id");
  if (!projectId) return;
  await loadProjectPhotos(projectId);
  document.querySelector('[data-tab="proyectos"]').click();
  if (projectFocusPanel) {
    projectFocusPanel.scrollIntoView({ behavior: "smooth", block: "start" });
  }
});

function hideProjectFocusView() {
  if (projectFocusPanel) {
    projectFocusPanel.style.display = "none";
  }
  renderProjectFocusView(null);
}

closeProjectViewBtn?.addEventListener("click", hideProjectFocusView);
backToProjectsBtn?.addEventListener("click", () => {
  hideProjectFocusView();
  document.querySelector('[data-tab="proyectos"]').click();
  if (projectsList) {
    projectsList.scrollIntoView({ behavior: "smooth", block: "start" });
  }
});

projectPhotosContainer?.addEventListener("click", async (e) => {
  const button = e.target.closest(".delete-photo-btn");
  if (!button) return;
  const photoId = button.getAttribute("data-id");
  if (!confirm("¿Estás seguro de que deseas eliminar esta foto?")) return;
  try {
    const res = await fetchJson(`/api/project-photos?id=${encodeURIComponent(photoId)}`, {
      method: "DELETE",
    });
    if (res.ok && state.currentProjectId) {
      await loadProjectPhotos(state.currentProjectId);
    }
  } catch (error) {
    alert("Error al eliminar la foto: " + error.message);
  }
});

document.querySelectorAll(".tab-btn").forEach((btn) => {
  btn.addEventListener("click", () => {
    document.querySelectorAll(".tab-btn").forEach((b) => b.classList.remove("active"));
    document.querySelectorAll(".tab-panel").forEach((p) => p.classList.remove("active"));
    btn.classList.add("active");
    document.getElementById(`tab-${btn.dataset.tab}`).classList.add("active");
  });
});

loadUserSession().then((authenticated) => {
  if (!authenticated) {
    return;
  }
  loadBootstrap().then(() => {
    const selected = document.getElementById("dashboardBusinessSelect").value;
    if (selected) {
      loadDashboardByBusinessId(selected).catch(() => {
        dashboardSummary.textContent = "Aun no hay metricas para este negocio.";
      });
    }
  });
});
