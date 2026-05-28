// Rutas compatibles con XAMPP / subcarpetas
  function getAppBasePath() {
    const path = window.location.pathname.replace(/\/+$/, '');
    const endings = ['/admin/vacantes','/admin','/admin.php','/vacantes.php','/vacantes.html','/vacantes','/productos.php','/productos.html','/productos','/inicio.php','/inicio','/index.php','/index.html'];
    for (const ending of endings) {
      if (path.endsWith(ending)) return path.slice(0, -ending.length) || '';
    }
    return '';
  }
  const APP_BASE = getAppBasePath();
  const API = `${APP_BASE}/api`;

  let vacanteSeleccionada = null;
  let vacantesPublicas = [];
  let filtroActual = 'todos';

  const iconos = {
    'Caja': 'CJ', 'Ventas': 'VT', 'Vendedor': 'VT', 'Chofer': 'CH',
    'Electricista': 'EL', 'Repartidor': 'RP', 'Administrativo': 'AD',
    'Técnico': 'TC', 'Plomero': 'PL',
  };

  function getIcono(titulo) {
    return Object.entries(iconos).find(([k]) => titulo.includes(k))?.[1] ?? 'TR';
  }

  function toast(msg, tipo = '') {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className = `toast show ${tipo}`;
    setTimeout(() => el.className = 'toast', 3200);
  }

  /* Mostrar nombre de archivo CV */
  function mostrarNombreCV(input) {
    const nameEl = document.getElementById('cv-file-name');
    if (input.files && input.files[0]) {
      nameEl.textContent = input.files[0].name;
      nameEl.classList.add('visible');
    } else {
      nameEl.classList.remove('visible');
    }
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[ch]));
  }

  function renderVacantes(filtro = 'todos') {
    filtroActual = filtro;
    if (!vacantesPublicas.length) return;
    const grid = document.getElementById('vacantes-grid');
    const lista = filtro === 'todos'
      ? vacantesPublicas
      : vacantesPublicas.filter(v => v.tipo === filtro || v.modalidad === filtro);

    document.getElementById('stat-vacantes').textContent = vacantesPublicas.length;

    if (!lista.length) {
      grid.innerHTML = `<div class="empty-state"><p>No hay vacantes disponibles para este filtro.</p></div>`;
      return;
    }

    grid.innerHTML = lista.map(v => `<div class="vacante-card">
      <div class="vacante-head">
        <div class="vacante-icon">${getIcono(v.titulo || '')}</div>
        <div class="vacante-badges">
          <span class="badge badge-tipo">${escapeHtml(v.tipo || 'Tiempo completo')}</span>
          <span class="badge badge-modalidad">${escapeHtml(v.modalidad || 'Presencial')}</span>
        </div>
      </div>
      <div class="vacante-titulo">${escapeHtml(v.titulo)}</div>
      <div class="vacante-desc">${escapeHtml(v.descripcion || '')}</div>
      <button class="btn-aplicar" data-titulo="${escapeHtml(v.titulo)}" onclick="abrirModal(${Number(v.id)}, this.dataset.titulo)">Aplicar</button>
    </div>`).join('');
  }

  async function cargarVacantesPublicas() {
    try {
      const res = await fetch(`${API}/vacantes`);
      if (!res.ok) throw new Error('API no disponible');
      const data = await res.json();
      if (Array.isArray(data) && data.length) {
        vacantesPublicas = data;
        renderVacantes(filtroActual);
      }
    } catch(e) {
      // Si no hay conexión con PHP/MySQL, se mantienen las tarjetas estáticas del HTML.
    }
  }

  // Filtros de vacantes
  document.querySelectorAll('.filtro-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      renderVacantes(btn.dataset.filtro);
    });
  });

  // Modal de aplicación
  function abrirModal(id, titulo) {
    vacanteSeleccionada = id;
    document.getElementById('modal-titulo').textContent = titulo;
    ['inp-nombre', 'inp-email', 'inp-telefono', 'inp-mensaje'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('inp-cv').value = '';
    document.getElementById('cv-file-name').classList.remove('visible');
    document.getElementById('modal').classList.add('open');
  }

  function cerrarModal() { document.getElementById('modal').classList.remove('open'); }
  document.getElementById('modal-close').addEventListener('click', cerrarModal);
  document.getElementById('modal').addEventListener('click', e => { if (e.target === e.currentTarget) cerrarModal(); });

  /* Enviar aplicación */
  async function enviarAplicacion() {
    const nombre = document.getElementById('inp-nombre').value.trim();
    const email  = document.getElementById('inp-email').value.trim();
    if (!nombre || !email) { toast('Nombre y correo son obligatorios'); return; }

    const btn = document.getElementById('btn-submit');
    btn.disabled = true; btn.textContent = 'Enviando...';

    try {
      // Se usa FormData para adjuntar el CV
      const fd = new FormData();
      fd.append('nombre', nombre);
      fd.append('email', email);
      fd.append('telefono', document.getElementById('inp-telefono').value);
      fd.append('mensaje',  document.getElementById('inp-mensaje').value);
      const cvFile = document.getElementById('inp-cv').files[0];
      if (cvFile) fd.append('cv', cvFile);

      const res = await fetch(`${API}/vacantes/${vacanteSeleccionada}/aplicar`, {
        method: 'POST',
        body: fd
      });
      const data = await res.json();
      if (res.ok) { cerrarModal(); toast(data.mensaje, 'success'); }
      else         { toast(data.error || 'Error al enviar'); }
    } catch {
      toast('No se pudo conectar con el servidor');
    } finally {
      btn.disabled = false; btn.textContent = 'Enviar aplicación';
    }
  }


  cargarVacantesPublicas();
