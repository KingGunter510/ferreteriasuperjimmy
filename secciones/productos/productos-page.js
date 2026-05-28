/* ─── RUTAS COMPATIBLES CON XAMPP / SUBCARPETAS ─────────── */
function getAppBasePath() {
  const path = window.location.pathname.replace(/\/+$/, '');
  const endings = ['/admin/productos','/admin/vacantes','/admin','/admin.php','/productos.php','/productos.html','/productos','/vacantes.php','/vacantes.html','/vacantes','/inicio.php','/index.php','/index.html'];
  for (const ending of endings) {
    if (path.endsWith(ending)) return path.slice(0, -ending.length) || '';
  }
  return '';
}
const APP_BASE = getAppBasePath();
function apiUrl(path) { return `${APP_BASE}${path}`; }
function assetUrl(path) { return path && path.startsWith('/') ? `${APP_BASE}${path}` : path; }
function irInicio(event) {
  if (event) event.preventDefault();
  if (window.location.protocol === 'file:') {
    window.location.href = `${APP_BASE || '.'}/inicio.php`;
    return;
  }
  window.location.href = `${APP_BASE || ''}/inicio.php`;
}

const POR_PAGINA = 60;

const CAT_ICONOS = {
  'Pinturas':          'PT',
  'Plomería':          'PL',
  'Electricidad':      'EL',
  'Herramientas':      'HT',
  'Construcción':      'CN',
  'Cerrajería':        'CR',
  'Automotriz':        'AU',
  'Electrodomésticos': 'ED',
  'General':           'GN'
};

const ORDEN_CATS = ['Pinturas','Plomería','Electricidad','Herramientas','Construcción','Cerrajería','Automotriz','Electrodomésticos','General'];

let PRODUCTOS_ACTIVOS = [];
let catActual    = 'todos';
let filtrados    = [];
let paginaActual = 1;


/* ── CARGAR PRODUCTOS DESDE PHP / MySQL ─────────────────── */
async function cargarProductosPublicos() {
  try {
    const res = await fetch(apiUrl('/api/productos'));
    if (!res.ok) throw new Error('API no disponible');
    const data = await res.json();

    PRODUCTOS_ACTIVOS = data.map(p => ({
      id: p.id,
      nombre: p.nombre || '',
      ref: p.ref || '',
      marca: p.marca || '',
      precio: Number(p.precio || 0),
      precio_oferta: p.precio_oferta ? Number(p.precio_oferta) : null,
      en_oferta: !!p.en_oferta,
      descripcion: p.descripcion || '',
      categoria: p.categoria || 'General',
      imagen: assetUrl(p.imagen || '')
    }));
  } catch (e) {
    PRODUCTOS_ACTIVOS = [];
    const grid = document.getElementById('productos-grid');
    if (grid) grid.innerHTML = `<div class="empty-state"><span>!</span><p>No se pudo conectar con PHP/MySQL. Revisa XAMPP, Apache, MySQL y la base de datos.</p></div>`;
  }
}

/* Acceso al panel desde la barra de búsqueda. La validación real se hace en PHP. */
let adminAbriendo = false;

async function abrirAdminConCodigo(codigo) {
  const input = document.getElementById('buscador');
  codigo = (codigo || '').trim();
  if (!codigo || adminAbriendo) return false;

  adminAbriendo = true;

  try {
    const res = await fetch(apiUrl('/api/admin/login'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ password: codigo })
    });

    if (res.ok) {
      sessionStorage.setItem('superjimmy_admin_unlocked', '1');
      if (input) input.value = '';
      const info = document.getElementById('search-info');
      if (info) info.textContent = '';
      abrirAdmin();
      adminAbriendo = false;
      return true;
    }
  } catch (e) {
    console.warn('No se pudo validar el acceso administrativo.', e);
  }

  adminAbriendo = false;
  return false;
}

async function detectarClaveAdmin() {
  // El acceso al admin no se ejecuta automáticamente al escribir.
  // Se mantiene esta función vacía por compatibilidad, pero la entrada real es con ENTER.
  return false;
}

async function verificarAccesoAdmin(event) {
  if (!event || event.key !== 'Enter') return;
  const input = document.getElementById('buscador');
  if (!input) return;
  const codigo = input.value.trim();
  if (!codigo) return;

  const abierto = await abrirAdminConCodigo(codigo);
  if (abierto && event.preventDefault) event.preventDefault();
}

/* ── INICIALIZACIÓN ─────────────────────────── */
async function init() {
  await cargarProductosPublicos();
  const ul = document.getElementById('cat-list');
  ul.innerHTML = '';

  // Todos
  const total = PRODUCTOS_ACTIVOS.length;
  ul.insertAdjacentHTML('beforeend', `
    <li><a href="#" data-cat="todos" onclick="selCat('todos');return false;" class="active">
      <span class="cat-label"><span>GN</span> Todos</span>
      <span class="cat-cnt">${total.toLocaleString()}</span>
    </a></li>`);

  // Cada categoría en orden
  ORDEN_CATS.forEach(c => {
    const cnt = PRODUCTOS_ACTIVOS.filter(p => p.categoria === c).length;
    if (!cnt) return;
    ul.insertAdjacentHTML('beforeend', `
      <li><a href="#" data-cat="${c}" onclick="selCat('${c}');return false;">
        <span class="cat-label"><span>${CAT_ICONOS[c]||'GN'}</span> ${c}</span>
        <span class="cat-cnt">${cnt.toLocaleString()}</span>
      </a></li>`);
  });

  // ?cat= en URL
  const catParam = new URLSearchParams(location.search).get('cat');
  if (catParam && ORDEN_CATS.includes(catParam)) {
    selCat(catParam);
  } else {
    selCat('todos');
  }

  // Si viene desde el login del inicio con ?admin=1 o desde la ruta /admin, puede abrir el panel.
  // Desde la barra de búsqueda, el acceso requiere presionar ENTER.
  const rutaAdmin = /\/(admin|admin\.php)(\/productos|\/vacantes)?\/?$/.test(window.location.pathname.replace(/\/+$/, ''));
  if (new URLSearchParams(window.location.search).get('admin') === '1' || rutaAdmin) {
    let puedeAbrir = sessionStorage.getItem('superjimmy_admin_unlocked') === '1';
    try {
      const check = await fetch(apiUrl('/api/admin/check'), { credentials: 'include' });
      const data = await check.json();
      if (data.admin) puedeAbrir = true;
    } catch (e) {}
    if (puedeAbrir) abrirAdmin();
  }
}

/* ── SELECCIONAR CATEGORÍA ──────────────────── */
function selCat(cat) {
  catActual    = cat;
  paginaActual = 1;
  document.getElementById('buscador').value = '';
  document.getElementById('search-info').textContent = '';

  document.querySelectorAll('#cat-list a').forEach(a =>
    a.classList.toggle('active', a.dataset.cat === cat)
  );

  document.getElementById('cat-titulo').textContent =
    cat === 'todos' ? 'Todos los Productos' : cat;

  filtrados = cat === 'todos'
    ? [...PRODUCTOS_ACTIVOS]
    : PRODUCTOS_ACTIVOS.filter(p => p.categoria === cat);

  renderPage();
}

/* ── BÚSQUEDA ───────────────────────────────── */
function onBuscar() {
  const q = document.getElementById('buscador').value.trim().toLowerCase();
  paginaActual = 1;
  const base = catActual === 'todos'
    ? PRODUCTOS_ACTIVOS
    : PRODUCTOS_ACTIVOS.filter(p => p.categoria === catActual);

  if (!q) {
    filtrados = [...base];
    document.getElementById('search-info').textContent = '';
  } else {
    filtrados = base.filter(p =>
      (p.nombre || '').toLowerCase().includes(q) || (p.ref || '').toLowerCase().includes(q) || (p.marca || '').toLowerCase().includes(q)
    );
    document.getElementById('search-info').textContent =
      filtrados.length === 0
        ? 'Sin resultados'
        : `${filtrados.length.toLocaleString()} resultado${filtrados.length !== 1 ? 's' : ''}`;
  }
  renderPage();
}

/* ── ORDENAR ────────────────────────────────── */
function ordenar() {
  const sel = document.getElementById('sort-sel').value;
  filtrados.sort((a, b) => {
    if (sel === 'az')    return a.nombre.localeCompare(b.nombre);
    if (sel === 'za')    return b.nombre.localeCompare(a.nombre);
    if (sel === 'menor') return a.precio - b.precio;
    if (sel === 'mayor') return b.precio - a.precio;
    return 0;
  });
}

/* ── RENDERIZAR PÁGINA ──────────────────────── */
function renderPage() {
  ordenar();

  const total     = filtrados.length;
  const totalPags = Math.max(1, Math.ceil(total / POR_PAGINA));
  if (paginaActual > totalPags) paginaActual = 1;

  const ini  = (paginaActual - 1) * POR_PAGINA;
  const fin  = Math.min(ini + POR_PAGINA, total);
  const page = filtrados.slice(ini, fin);

  document.getElementById('prod-count').textContent =
    total === 0
      ? '0 productos'
      : `${total.toLocaleString()} producto${total !== 1 ? 's' : ''} · mostrando ${(ini+1).toLocaleString()}–${fin.toLocaleString()}`;

  const grid = document.getElementById('productos-grid');

  if (!page.length) {
    grid.innerHTML = `<div class="empty-state"><span>⌕</span><p>No hay productos en esta categoría.</p></div>`;
    document.getElementById('paginacion').innerHTML = '';
    return;
  }

  grid.innerHTML = page.map(p => {
    const icono = CAT_ICONOS[p.categoria] || 'GN';
    const precioMostrar = p.en_oferta && p.precio_oferta ? p.precio_oferta : p.precio;
    const imgHtml = p.imagen
      ? `<img src="${p.imagen}" alt="${p.nombre}" style="width:100%;height:100%;object-fit:cover;">`
      : icono;
    return `<div class="prod-card">
      <div class="prod-img">
        ${imgHtml}
        ${p.ref ? `<span class="prod-badge-ref">${p.ref}</span>` : ''}
        ${p.en_oferta ? `<span class="prod-badge-ref" style="left:8px;right:auto;background:#ea0404">OFERTA</span>` : ''}
      </div>
      <div class="prod-body">
        <div class="prod-cat">${p.categoria}</div>
        <div class="prod-nombre">${p.nombre}</div>
        ${p.marca ? `<div style="font-size:11px;color:#777;margin-top:4px;font-weight:700">${p.marca}</div>` : ''}
        <div class="prod-precios">
          <span class="prod-precio-nuevo">RD$${precioMostrar.toLocaleString()}</span>
          ${p.en_oferta && p.precio_oferta ? `<span style="font-size:12px;color:#999;text-decoration:line-through">RD$${p.precio.toLocaleString()}</span>` : ''}
        </div>
      </div>
    </div>`;
  }).join('');

  renderPaginacion(totalPags);
}

/* ── PAGINACIÓN ─────────────────────────────── */
function renderPaginacion(totalPags) {
  const pag = document.getElementById('paginacion');
  if (totalPags <= 1) { pag.innerHTML = ''; return; }

  const range = new Set([1, totalPags]);
  for (let i = Math.max(2, paginaActual - 2); i <= Math.min(totalPags - 1, paginaActual + 2); i++) range.add(i);
  const sorted = [...range].sort((a,b) => a-b);

  let html = `<button onclick="irPag(${paginaActual-1})" ${paginaActual===1?'disabled':''}>‹ Anterior</button>`;
  let prev = 0;
  sorted.forEach(p => {
    if (p - prev > 1) html += `<span class="pag-ellipsis">…</span>`;
    html += `<button class="${p === paginaActual ? 'activa' : ''}" onclick="irPag(${p})">${p}</button>`;
    prev = p;
  });
  html += `<button onclick="irPag(${paginaActual+1})" ${paginaActual===totalPags?'disabled':''}>Siguiente ›</button>`;
  pag.innerHTML = html;
}

function irPag(n) {
  const totalPags = Math.ceil(filtrados.length / POR_PAGINA);
  if (n < 1 || n > totalPags) return;
  paginaActual = n;
  renderPage();
  window.scrollTo({ top: document.querySelector('.productos-content').offsetTop - 130, behavior: 'smooth' });
}

/* ════════════════════════════════════════════════════
   ADMIN DASHBOARD — CRUD completo en PHP + MySQL
   ════════════════════════════════════════════════════ */
const ADM_POR_PAG = 50;
let admProductos   = [];   // copia editable
let admFiltrados   = [];
let admPagina      = 1;
let admEditandoId  = null;
let admVacantes    = [];
let admVacFiltradas = [];
let admVacPagina   = 1;
let admVacEditandoId = null;
let admTabActual = 'productos';

const admVacantesIniciales = [
  {id: 1, titulo: 'Área de Caja', tipo: 'Tiempo completo', modalidad: 'Presencial', descripcion: 'Buscamos persona responsable, honesta y con buena actitud para manejo de caja. Experiencia en cobros y trato al cliente es un plus.', activa: true, creada_en: ''},
  {id: 2, titulo: 'Área de Ventas', tipo: 'Tiempo completo', modalidad: 'Presencial', descripcion: 'Buscamos persona con habilidades de comunicación y servicio al cliente para apoyar en ventas y asesoría de productos en tienda.', activa: true, creada_en: ''},
  {id: 3, titulo: 'Chofer', tipo: 'Tiempo completo', modalidad: 'Presencial', descripcion: 'Buscamos chofer responsable para entregas a domicilio. Requiere licencia de conducir vigente y conocimiento de las rutas locales.', activa: true, creada_en: ''}
];
function clonarVacantesIniciales() { return admVacantesIniciales.map(v => ({...v})); }

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>'"]/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[ch]));
}

function textoCorto(value, max = 95) {
  const txt = String(value || '').trim();
  return txt.length > max ? txt.slice(0, max - 1) + '…' : txt;
}

function admCambiarTab(tab) {
  admTabActual = tab;
  document.getElementById('tab-productos').classList.toggle('active', tab === 'productos');
  document.getElementById('tab-vacantes').classList.toggle('active', tab === 'vacantes');
  document.getElementById('panel-productos').classList.toggle('active', tab === 'productos');
  document.getElementById('panel-vacantes').classList.toggle('active', tab === 'vacantes');
  document.getElementById('adm-btn-nuevo-producto').style.display = tab === 'productos' ? '' : 'none';
  document.getElementById('adm-btn-nueva-vacante').style.display = tab === 'vacantes' ? '' : 'none';
  if (tab === 'vacantes') {
    admVacFiltrar();
    admVacRenderStats();
  }
}

async function abrirAdmin() {
  // Copia editable de los productos activos. Si existe backend, recarga desde la base de datos.
  try {
    const res = await fetch(apiUrl('/api/productos'), { credentials: 'include' });
    if (res.ok) {
      const data = await res.json();
      PRODUCTOS_ACTIVOS = data.map(p => ({
        id: p.id, nombre: p.nombre || '', ref: p.ref || '', marca: p.marca || '',
        precio: Number(p.precio || 0), precio_oferta: p.precio_oferta ? Number(p.precio_oferta) : null,
        en_oferta: !!p.en_oferta, descripcion: p.descripcion || '', categoria: p.categoria || 'General',
        imagen: assetUrl(p.imagen || '')
      }));
    }
  } catch(e) {}
  admProductos = PRODUCTOS_ACTIVOS.map(p => ({ ...p }));
  await admCargarVacantes();
  document.getElementById('admin-dashboard').style.display = 'block';
  document.body.style.overflow = 'hidden';
  admCambiarTab('productos');
  admFiltrar();
  admRenderStats();
  admVacRenderStats();
}

function cerrarAdmin() {
  document.getElementById('admin-dashboard').style.display = 'none';
  document.body.style.overflow = '';
  // Sincronizar cambios al catálogo público
  PRODUCTOS_ACTIVOS = admProductos.map(p => ({ ...p }));
  selCat(catActual);
}

function admRenderStats() {
  const cats = {};
  admProductos.forEach(p => { cats[p.categoria] = (cats[p.categoria] || 0) + 1; });
  const ofertas = admProductos.filter(p => p.en_oferta).length;
  let html = `<div class="adm-stat"><div class="stat-num">${admProductos.length.toLocaleString()}</div><div class="stat-lbl">Total productos</div></div>`;
  html += `<div class="adm-stat"><div class="stat-num">${ofertas}</div><div class="stat-lbl">En oferta</div></div>`;
  const CAT_ICONS2 = {Pinturas:'PT',Plomería:'PL',Electricidad:'EL',Herramientas:'HT',Construcción:'CN',Cerrajería:'CR',Automotriz:'AU',Electrodomésticos:'ED',General:'GN'};
  ['Pinturas','Plomería','Electricidad','Herramientas','Construcción','Cerrajería','Automotriz','Electrodomésticos','General'].forEach(c => {
    if (cats[c]) html += `<div class="adm-stat"><div class="stat-num">${cats[c].toLocaleString()}</div><div class="stat-lbl">${CAT_ICONS2[c]} ${c}</div></div>`;
  });
  document.getElementById('adm-stats').innerHTML = html;
}

function admFiltrar() {
  const q = (document.getElementById('adm-search').value || '').trim().toLowerCase();
  const cat = document.getElementById('adm-cat-filter').value;
  const ofertaFil = document.getElementById('adm-oferta-filter').value;

  admFiltrados = admProductos.filter(p => {
    const matchQ = !q || (p.nombre||'').toLowerCase().includes(q) ||
                         (p.ref||'').toLowerCase().includes(q) ||
                         (p.marca||'').toLowerCase().includes(q);
    const matchCat = !cat || p.categoria === cat;
    const matchOf = !ofertaFil || (ofertaFil === 'oferta' ? p.en_oferta : !p.en_oferta);
    return matchQ && matchCat && matchOf;
  });

  admPagina = 1;
  admRenderTabla();
}

function admRenderTabla() {
  const total = admFiltrados.length;
  const totalPags = Math.max(1, Math.ceil(total / ADM_POR_PAG));
  if (admPagina > totalPags) admPagina = 1;
  const ini = (admPagina - 1) * ADM_POR_PAG;
  const fin = Math.min(ini + ADM_POR_PAG, total);
  const page = admFiltrados.slice(ini, fin);

  const CAT_ICONS2 = {Pinturas:'PT',Plomería:'PL',Electricidad:'EL',Herramientas:'HT',Construcción:'CN',Cerrajería:'CR',Automotriz:'AU',Electrodomésticos:'ED',General:'GN'};

  const tbody = document.getElementById('adm-tbody');
  if (!page.length) {
    tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:32px;color:#aaa;font-weight:700;">Sin resultados</td></tr>`;
  } else {
    tbody.innerHTML = page.map((p, i) => {
      const pOferta = p.en_oferta && p.precio_oferta ? p.precio_oferta : p.precio;
      return `<tr>
        <td style="color:#bbb;font-size:11px;">${ini + i + 1}</td>
        <td style="font-weight:700;max-width:280px;word-break:break-word;">${p.nombre}</td>
        <td style="color:#888;font-size:12px;">${p.ref || '—'}</td>
        <td style="font-size:12px;">${p.marca || '—'}</td>
        <td><span class="adm-badge-cat">${CAT_ICONS2[p.categoria]||'GN'} ${p.categoria}</span></td>
        <td style="font-weight:800;">${p.en_oferta && p.precio_oferta
          ? `<span style="text-decoration:line-through;color:#bbb;font-size:11px;font-weight:600;">RD$${p.precio.toLocaleString()}</span><br><span style="color:#ea0404;">RD$${p.precio_oferta.toLocaleString()}</span>`
          : `RD$${p.precio.toLocaleString()}`}</td>
        <td>${p.en_oferta ? '<span class="adm-badge-oferta">OFERTA</span>' : '<span style="color:#bbb;font-size:11px;">—</span>'}</td>
        <td>
          <button class="adm-action-btn edit-btn" onclick="admEditar(${p.id})">Editar</button>
          <button class="adm-action-btn del-btn" onclick="admConfirmarEliminar(${p.id})">Eliminar</button>
        </td>
      </tr>`;
    }).join('');
  }

  // Paginación
  const pag = document.getElementById('adm-pagination');
  if (totalPags <= 1) { pag.innerHTML = `<span class="adm-pag-info">${total.toLocaleString()} producto${total !== 1 ? 's' : ''}</span>`; return; }
  const range = new Set([1, totalPags]);
  for (let i = Math.max(2, admPagina - 2); i <= Math.min(totalPags - 1, admPagina + 2); i++) range.add(i);
  const sorted = [...range].sort((a,b) => a-b);
  let html = `<button onclick="admIrPag(${admPagina-1})" ${admPagina===1?'disabled':''}>‹</button>`;
  let prev = 0;
  sorted.forEach(p => {
    if (p - prev > 1) html += `<span style="color:#bbb;padding:0 4px;">…</span>`;
    html += `<button class="${p === admPagina ? 'adm-pag-activa' : ''}" onclick="admIrPag(${p})">${p}</button>`;
    prev = p;
  });
  html += `<button onclick="admIrPag(${admPagina+1})" ${admPagina===totalPags?'disabled':''}>›</button>`;
  html += `<span class="adm-pag-info">${total.toLocaleString()} productos · pág. ${admPagina}/${totalPags}</span>`;
  pag.innerHTML = html;
}

function admIrPag(n) {
  const totalPags = Math.ceil(admFiltrados.length / ADM_POR_PAG);
  if (n < 1 || n > totalPags) return;
  admPagina = n;
  admRenderTabla();
  document.querySelector('.adm-table-wrap').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

let admImagenBase64 = null;

function admPreviewImagen(input) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];
  const reader = new FileReader();
  reader.onload = (e) => {
    admImagenBase64 = e.target.result;
    document.getElementById('adm-img-preview').src = admImagenBase64;
    document.getElementById('adm-img-preview-wrap').style.display = 'block';
    document.getElementById('adm-img-label-txt').textContent = file.name;
    document.getElementById('adm-img-label').style.borderColor = '#ea0404';
  };
  reader.readAsDataURL(file);
}

function admQuitarImagen() {
  admImagenBase64 = null;
  document.getElementById('adm-inp-imagen').value = '';
  document.getElementById('adm-img-preview-wrap').style.display = 'none';
  document.getElementById('adm-img-label-txt').textContent = 'Haz clic para subir una imagen (JPG, PNG, WebP)';
  document.getElementById('adm-img-label').style.borderColor = '#e0e0e0';
}

/* ── CREAR ── */
function admNuevoProducto() {
  admEditandoId = null;
  admImagenBase64 = null;
  document.getElementById('adm-modal-titulo').innerHTML = 'NUEVO <span>PRODUCTO</span>';
  document.getElementById('adm-inp-nombre').value = '';
  document.getElementById('adm-inp-ref').value = '';
  document.getElementById('adm-inp-marca').value = '';
  document.getElementById('adm-inp-cat').value = 'General';
  document.getElementById('adm-inp-precio').value = '';
  document.getElementById('adm-inp-oferta').checked = false;
  document.getElementById('adm-inp-precio-oferta').value = '';
  document.getElementById('adm-inp-desc').value = '';
  document.getElementById('adm-oferta-price-row').classList.remove('visible');
  admQuitarImagen();
  document.getElementById('adm-modal-overlay').classList.add('open');
}

/* ── EDITAR ── */
function admEditar(id) {
  const p = admProductos.find(x => x.id === id);
  if (!p) return;
  admEditandoId = id;
  admImagenBase64 = p.imagen || null;
  document.getElementById('adm-modal-titulo').innerHTML = 'EDITAR <span>PRODUCTO</span>';
  document.getElementById('adm-inp-nombre').value = p.nombre;
  document.getElementById('adm-inp-ref').value = p.ref || '';
  document.getElementById('adm-inp-marca').value = p.marca || '';
  document.getElementById('adm-inp-cat').value = p.categoria;
  document.getElementById('adm-inp-precio').value = p.precio;
  document.getElementById('adm-inp-oferta').checked = !!p.en_oferta;
  document.getElementById('adm-inp-precio-oferta').value = p.precio_oferta || '';
  document.getElementById('adm-inp-desc').value = p.descripcion || '';
  document.getElementById('adm-oferta-price-row').classList.toggle('visible', !!p.en_oferta);
  // Image preview
  if (p.imagen) {
    document.getElementById('adm-img-preview').src = p.imagen;
    document.getElementById('adm-img-preview-wrap').style.display = 'block';
    document.getElementById('adm-img-label-txt').textContent = 'Imagen cargada — haz clic para cambiarla';
    document.getElementById('adm-img-label').style.borderColor = '#ea0404';
  } else {
    admQuitarImagen();
  }
  document.getElementById('adm-modal-overlay').classList.add('open');
}

function toggleOfertaField() {
  const checked = document.getElementById('adm-inp-oferta').checked;
  document.getElementById('adm-oferta-price-row').classList.toggle('visible', checked);
}

/* ── GUARDAR ── */
async function admGuardarProducto() {
  const nombre = document.getElementById('adm-inp-nombre').value.trim();
  const precio = parseFloat(document.getElementById('adm-inp-precio').value) || 0;
  if (!nombre) { alert('El nombre del producto es obligatorio.'); return; }

  const enOferta = document.getElementById('adm-inp-oferta').checked;
  const precioOferta = enOferta ? (parseFloat(document.getElementById('adm-inp-precio-oferta').value) || '') : '';
  const imgFile = document.getElementById('adm-inp-imagen').files[0];

  const fd = new FormData();
  fd.append('nombre', nombre);
  fd.append('ref', document.getElementById('adm-inp-ref').value.trim());
  fd.append('marca', document.getElementById('adm-inp-marca').value.trim());
  fd.append('categoria', document.getElementById('adm-inp-cat').value);
  fd.append('precio', precio);
  fd.append('en_oferta', enOferta ? 'true' : 'false');
  fd.append('precio_oferta', precioOferta);
  fd.append('descripcion', document.getElementById('adm-inp-desc').value.trim());
  if (imgFile) fd.append('imagen', imgFile);

  try {
    const url = admEditandoId !== null ? `/api/productos/${admEditandoId}` : '/api/productos';
    const method = admEditandoId !== null ? 'POST' : 'POST';
    // PHP acepta POST para crear. Para editar usamos override vía query porque algunos XAMPP no procesan multipart PUT.
    const finalUrl = admEditandoId !== null ? `${url}?_method=PUT` : url;
    const res = await fetch(apiUrl(finalUrl), { method, credentials:'include', body: fd });
    if (!res.ok) throw new Error('No se pudo guardar en la base de datos');
    const guardado = await res.json();

    const normalizado = {
      id: guardado.id,
      nombre: guardado.nombre || nombre,
      ref: guardado.ref || document.getElementById('adm-inp-ref').value.trim(),
      marca: guardado.marca || document.getElementById('adm-inp-marca').value.trim(),
      categoria: guardado.categoria || document.getElementById('adm-inp-cat').value,
      precio: Number(guardado.precio || precio),
      en_oferta: !!guardado.en_oferta,
      precio_oferta: guardado.precio_oferta ? Number(guardado.precio_oferta) : null,
      descripcion: guardado.descripcion || document.getElementById('adm-inp-desc').value.trim(),
      imagen: assetUrl(guardado.imagen || '') || admImagenBase64 || ''
    };

    if (admEditandoId !== null) {
      const idx = admProductos.findIndex(x => x.id === admEditandoId);
      if (idx > -1) admProductos[idx] = normalizado;
    } else {
      admProductos.push(normalizado);
    }
  } catch(e) {
    // Respaldo local por si se abre sin PHP/backend.
    if (admEditandoId !== null) {
      const idx = admProductos.findIndex(x => x.id === admEditandoId);
      if (idx > -1) admProductos[idx] = {
        ...admProductos[idx], nombre, ref: document.getElementById('adm-inp-ref').value.trim(),
        marca: document.getElementById('adm-inp-marca').value.trim(), categoria: document.getElementById('adm-inp-cat').value,
        precio, en_oferta: enOferta, precio_oferta: precioOferta || null,
        descripcion: document.getElementById('adm-inp-desc').value.trim(), imagen: admImagenBase64 || admProductos[idx].imagen || ''
      };
    } else {
      const newId = admProductos.length ? Math.max(...admProductos.map(x => x.id)) + 1 : 1;
      admProductos.push({id:newId, nombre, ref:document.getElementById('adm-inp-ref').value.trim(), marca:document.getElementById('adm-inp-marca').value.trim(), categoria:document.getElementById('adm-inp-cat').value, precio, en_oferta:enOferta, precio_oferta:precioOferta || null, descripcion:document.getElementById('adm-inp-desc').value.trim(), imagen:admImagenBase64 || ''});
    }
  }

  cerrarModalAdm();
  admFiltrar();
  admRenderStats();
}


/* ── CRUD VACANTES ───────────────────────────── */
async function admCargarVacantes() {
  try {
    const res = await fetch(apiUrl('/api/vacantes?admin=1'), { credentials:'include' });
    if (!res.ok) throw new Error('No se pudieron cargar las vacantes');
    const data = await res.json();
    const lista = Array.isArray(data) ? data : [];
    admVacantes = lista.map(v => ({
      id: v.id,
      titulo: v.titulo || '',
      tipo: v.tipo || 'Tiempo completo',
      modalidad: v.modalidad || 'Presencial',
      descripcion: v.descripcion || '',
      activa: !!v.activa,
      creada_en: v.creada_en || ''
    }));
    if (!admVacantes.length) admVacantes = clonarVacantesIniciales();
  } catch(e) {
    // Si se abre como archivo directo o sin PHP/XAMPP, mostramos las vacantes existentes
    // para poder revisar y probar visualmente el CRUD del dashboard.
    admVacantes = clonarVacantesIniciales();
  }
  admVacFiltrar();
}

function admVacRenderStats() {
  const total = admVacantes.length;
  const activas = admVacantes.filter(v => v.activa).length;
  const inactivas = total - activas;
  const tiempoCompleto = admVacantes.filter(v => v.tipo === 'Tiempo completo').length;
  document.getElementById('adm-vac-stats').innerHTML = `
    <div class="adm-stat"><div class="stat-num">${total}</div><div class="stat-lbl">Total vacantes</div></div>
    <div class="adm-stat"><div class="stat-num">${activas}</div><div class="stat-lbl">Activas</div></div>
    <div class="adm-stat"><div class="stat-num">${inactivas}</div><div class="stat-lbl">Inactivas</div></div>
    <div class="adm-stat"><div class="stat-num">${tiempoCompleto}</div><div class="stat-lbl">Tiempo completo</div></div>`;
}

function admVacFiltrar() {
  const q = (document.getElementById('adm-vac-search')?.value || '').trim().toLowerCase();
  const estado = document.getElementById('adm-vac-estado-filter')?.value || '';
  const tipo = document.getElementById('adm-vac-tipo-filter')?.value || '';

  admVacFiltradas = admVacantes.filter(v => {
    const texto = `${v.titulo} ${v.tipo} ${v.modalidad} ${v.descripcion}`.toLowerCase();
    const matchQ = !q || texto.includes(q);
    const matchEstado = !estado || (estado === 'activa' ? v.activa : !v.activa);
    const matchTipo = !tipo || v.tipo === tipo;
    return matchQ && matchEstado && matchTipo;
  });
  admVacPagina = 1;
  admVacRenderTabla();
}

function admVacRenderTabla() {
  const total = admVacFiltradas.length;
  const totalPags = Math.max(1, Math.ceil(total / ADM_POR_PAG));
  if (admVacPagina > totalPags) admVacPagina = 1;
  const ini = (admVacPagina - 1) * ADM_POR_PAG;
  const fin = Math.min(ini + ADM_POR_PAG, total);
  const page = admVacFiltradas.slice(ini, fin);
  const tbody = document.getElementById('adm-vac-tbody');
  if (!tbody) return;

  if (!page.length) {
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:32px;color:#aaa;font-weight:700;">Sin vacantes para mostrar</td></tr>`;
  } else {
    tbody.innerHTML = page.map((v, i) => `
      <tr>
        <td style="color:#bbb;font-size:11px;">${ini + i + 1}</td>
        <td style="font-weight:800;max-width:230px;word-break:break-word;">${escapeHtml(v.titulo)}</td>
        <td><span class="adm-badge-cat">${escapeHtml(v.tipo)}</span></td>
        <td style="font-size:12px;font-weight:700;color:#555;">${escapeHtml(v.modalidad)}</td>
        <td>${v.activa ? '<span class="adm-status-active">ACTIVA</span>' : '<span class="adm-status-inactive">INACTIVA</span>'}</td>
        <td style="font-size:12px;color:#666;max-width:330px;">${escapeHtml(textoCorto(v.descripcion))}</td>
        <td style="white-space:nowrap;">
          <button class="adm-action-btn edit-btn" onclick="admEditarVacante(${v.id})">Editar</button>
          ${v.activa
            ? `<button class="adm-action-btn del-btn" onclick="admConfirmarDesactivarVacante(${v.id})">Desactivar</button>`
            : `<button class="adm-action-btn edit-btn" onclick="admActivarVacante(${v.id})">Activar</button>`}
        </td>
      </tr>`).join('');
  }

  const pag = document.getElementById('adm-vac-pagination');
  if (totalPags <= 1) { pag.innerHTML = `<span class="adm-pag-info">${total} vacante${total !== 1 ? 's' : ''}</span>`; return; }
  let html = `<button onclick="admVacIrPag(${admVacPagina-1})" ${admVacPagina===1?'disabled':''}>‹</button>`;
  for (let p = 1; p <= totalPags; p++) {
    html += `<button class="${p === admVacPagina ? 'adm-pag-activa' : ''}" onclick="admVacIrPag(${p})">${p}</button>`;
  }
  html += `<button onclick="admVacIrPag(${admVacPagina+1})" ${admVacPagina===totalPags?'disabled':''}>›</button>`;
  html += `<span class="adm-pag-info">${total} vacantes · pág. ${admVacPagina}/${totalPags}</span>`;
  pag.innerHTML = html;
}

function admVacIrPag(n) {
  const totalPags = Math.ceil(admVacFiltradas.length / ADM_POR_PAG);
  if (n < 1 || n > totalPags) return;
  admVacPagina = n;
  admVacRenderTabla();
}

function admNuevaVacante() {
  admVacEditandoId = null;
  document.getElementById('adm-vac-modal-titulo').innerHTML = 'NUEVA <span>VACANTE</span>';
  document.getElementById('adm-vac-titulo').value = '';
  document.getElementById('adm-vac-tipo').value = 'Tiempo completo';
  document.getElementById('adm-vac-modalidad').value = 'Presencial';
  document.getElementById('adm-vac-descripcion').value = '';
  document.getElementById('adm-vac-activa').checked = true;
  document.getElementById('adm-vac-modal-overlay').classList.add('open');
}

function admEditarVacante(id) {
  const v = admVacantes.find(x => x.id === id);
  if (!v) return;
  admVacEditandoId = id;
  document.getElementById('adm-vac-modal-titulo').innerHTML = 'EDITAR <span>VACANTE</span>';
  document.getElementById('adm-vac-titulo').value = v.titulo;
  document.getElementById('adm-vac-tipo').value = v.tipo;
  document.getElementById('adm-vac-modalidad').value = v.modalidad;
  document.getElementById('adm-vac-descripcion').value = v.descripcion;
  document.getElementById('adm-vac-activa').checked = !!v.activa;
  document.getElementById('adm-vac-modal-overlay').classList.add('open');
}

async function admGuardarVacante() {
  const titulo = document.getElementById('adm-vac-titulo').value.trim();
  const descripcion = document.getElementById('adm-vac-descripcion').value.trim();
  if (!titulo) { alert('El título de la vacante es obligatorio.'); return; }
  if (!descripcion) { alert('La descripción de la vacante es obligatoria.'); return; }

  const payload = {
    titulo,
    tipo: document.getElementById('adm-vac-tipo').value,
    modalidad: document.getElementById('adm-vac-modalidad').value,
    descripcion,
    activa: document.getElementById('adm-vac-activa').checked
  };

  try {
    const url = admVacEditandoId !== null ? `/api/vacantes/${admVacEditandoId}` : '/api/vacantes';
    const method = admVacEditandoId !== null ? 'PUT' : 'POST';
    const res = await fetch(apiUrl(url), {
      method,
      credentials:'include',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    if (!res.ok) throw new Error('No se pudo guardar la vacante');
    const guardada = await res.json();
    const normalizada = {...payload, id: guardada.id, activa: !!guardada.activa, creada_en: guardada.creada_en || ''};
    if (admVacEditandoId !== null) {
      const idx = admVacantes.findIndex(x => x.id === admVacEditandoId);
      if (idx > -1) admVacantes[idx] = normalizada;
    } else {
      admVacantes.unshift(normalizada);
    }
  } catch(e) {
    const localId = admVacEditandoId !== null ? admVacEditandoId : (admVacantes.length ? Math.max(...admVacantes.map(v => v.id)) + 1 : 1);
    const normalizada = {...payload, id: localId, creada_en: ''};
    if (admVacEditandoId !== null) {
      const idx = admVacantes.findIndex(x => x.id === admVacEditandoId);
      if (idx > -1) admVacantes[idx] = normalizada;
    } else {
      admVacantes.unshift(normalizada);
    }
  }

  cerrarModalVacante();
  admVacFiltrar();
  admVacRenderStats();
}

function admConfirmarDesactivarVacante(id) {
  const v = admVacantes.find(x => x.id === id);
  if (!v) return;
  document.getElementById('adm-confirm-title').textContent = 'Desactivar vacante';
  document.getElementById('adm-confirm-nombre').textContent = `"${v.titulo}" dejará de mostrarse en la página pública.`;
  const btn = document.getElementById('adm-confirm-ok');
  btn.textContent = 'Desactivar';
  btn.onclick = () => { admDesactivarVacante(id); cerrarConfirm(); };
  document.getElementById('adm-confirm-overlay').classList.add('open');
}

async function admDesactivarVacante(id) {
  try { await fetch(apiUrl(`/api/vacantes/${id}`), { method:'DELETE', credentials:'include' }); } catch(e) {}
  const v = admVacantes.find(x => x.id === id);
  if (v) v.activa = false;
  admVacFiltrar();
  admVacRenderStats();
}

async function admActivarVacante(id) {
  const v = admVacantes.find(x => x.id === id);
  if (!v) return;
  const payload = {...v, activa:true};
  try {
    await fetch(apiUrl(`/api/vacantes/${id}`), {
      method:'PUT', credentials:'include', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)
    });
  } catch(e) {}
  v.activa = true;
  admVacFiltrar();
  admVacRenderStats();
}

function cerrarModalVacante() {
  document.getElementById('adm-vac-modal-overlay').classList.remove('open');
}


/* ── ELIMINAR ── */
function admConfirmarEliminar(id) {
  const p = admProductos.find(x => x.id === id);
  if (!p) return;
  document.getElementById('adm-confirm-title').textContent = 'Desactivar producto';
  document.getElementById('adm-confirm-nombre').textContent = `"${p.nombre}" se quitará del catálogo público.`;
  const btn = document.getElementById('adm-confirm-ok');
  btn.textContent = 'Desactivar';
  btn.onclick = () => { admEliminar(id); cerrarConfirm(); };
  document.getElementById('adm-confirm-overlay').classList.add('open');
}

async function admEliminar(id) {
  try { await fetch(apiUrl(`/api/productos/${id}`), { method:'DELETE', credentials:'include' }); } catch(e) {}
  admProductos = admProductos.filter(x => x.id !== id);
  admFiltrar();
  admRenderStats();
}

function cerrarConfirm() {
  document.getElementById('adm-confirm-overlay').classList.remove('open');
  document.getElementById('adm-confirm-ok').textContent = 'Eliminar';
}

function cerrarModalAdm() {
  document.getElementById('adm-modal-overlay').classList.remove('open');
}

/* ── ARRANCAR ───────────────────────────────── */
init();
