/* Rutas compatibles con XAMPP/subcarpetas */
function getAppBasePathInicio() {
  const path = window.location.pathname.replace(/\/+$/, '');
  const endings = ['/inicio.php','/index.php','/index.html','/inicio'];
  for (const ending of endings) {
    if (path.endsWith(ending)) return path.slice(0, -ending.length) || '';
  }
  return '';
}
const APP_BASE_INICIO = getAppBasePathInicio();
function apiInicio(path) { return `${APP_BASE_INICIO}${path}`; }

/* Acordeón de preguntas frecuentes */
document.querySelectorAll('.faq-item').forEach(item => {
  item.querySelector('.faq-q').addEventListener('click', () => {
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
  });
});

/* Login de administración */
async function loginAdmin() {
  const pwd = document.getElementById('admin-pwd').value;
  const res = await fetch(apiInicio('/api/admin/login'), {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({password: pwd})
  });
  if (res.ok) {
    window.location.href = 'productos.php?admin=1';
  } else {
    document.getElementById('admin-err').style.display = 'block';
    document.getElementById('admin-pwd').value = '';
  }
}
document.getElementById('admin-login-overlay').addEventListener('click', e => {
  if (e.target === e.currentTarget) e.currentTarget.classList.remove('open');
});

/* Datos de servicios */
const servicios = {
  entrega: {
    icon:'01', titulo:'Entrega a domicilio',
    desc:'Coordinamos la entrega de tus productos a tu hogar o negocio, según zona, disponibilidad y horario.',
    items:['Entrega según disponibilidad de ruta','Coordinación previa por teléfono o WhatsApp','Cuidado en el manejo de los materiales','Servicio sujeto a zona y volumen del pedido','Disponible de lunes a sábado']
  },
  instalacion: {
    icon:'02', titulo:'Servicio de instalación',
    desc:'Podemos orientarte con contactos para trabajos de instalación, según el tipo de servicio que necesites.',
    items:['Orientación según el tipo de trabajo','Instalaciones eléctricas y de plomería','Revisión previa de materiales necesarios','Coordinación con técnicos disponibles','Presupuesto según evaluación del trabajo']
  },
  cotizacion: {
    icon:'03', titulo:'Cotizaciones',
    desc:'Si tienes una lista de materiales, podemos ayudarte a preparar una cotización con precios y disponibilidad.',
    items:['Cotización por material solicitado','Revisión de disponibilidad','Orientación básica en tienda','Ajustes según cambios en el listado','Confirmación por WhatsApp o correo']
  },
  alquiler: {
    icon:'04', titulo:'Alquiler de herramientas',
    desc:'Para trabajos puntuales, consulta la disponibilidad de herramientas en alquiler.',
    items:['Consulta disponibilidad en tienda','Opciones según el tipo de trabajo','Condiciones informadas antes del alquiler','Herramientas revisadas antes de entregar','Devolución según acuerdo']
  },
  atencion: {
    icon:'05', titulo:'Atención personalizada',
    desc:'En tienda podemos ayudarte a ubicar productos y revisar alternativas según lo que necesitas.',
    items:['Orientación en tienda','Revisión de medidas o listas de materiales','Alternativas según presupuesto','Consultas por WhatsApp','Apoyo antes y después de la compra']
  },
  financiamiento: {
    icon:'06', titulo:'Facilidades de pago',
    desc:'Consulta en tienda las facilidades disponibles para compras específicas.',
    items:['Opciones sujetas a evaluación','Condiciones informadas en tienda','Aplica para compras seleccionadas','Revisión de requisitos','Atención directa con el personal']
  }
};

function abrirServicio(key) {
  const s = servicios[key];
  document.getElementById('svc-icon').textContent = s.icon;
  document.getElementById('svc-titulo').textContent = s.titulo;
  document.getElementById('svc-contenido').innerHTML =
    `<p>${s.desc}</p><ul>${s.items.map(i=>`<li>${i}</li>`).join('')}</ul>`;
  document.getElementById('svc-modal').classList.add('open');
}
function cerrarSvc() { document.getElementById('svc-modal').classList.remove('open'); }
document.getElementById('svc-modal').addEventListener('click', e => {
  if(e.target===e.currentTarget) cerrarSvc();
});

/* Datos de consejos */
const consejos = {
  pintura: {
    cat:'Pintura', titulo:'Cómo preparar una pared antes de pintar',
    pasos:[
      {t:'Limpia la superficie', d:'Elimina polvo, suciedad y grasa con agua y jabón. Deja secar completamente (mínimo 2 horas).'},
      {t:'Repara grietas y hoyos', d:'Usa masilla o cemento blanco para tapar imperfecciones. Lija cuando esté seco.'},
      {t:'Lija la pared', d:'Pasa una lija de grano medio para que la pintura agarre mejor. Elimina el polvo con un trapo húmedo.'},
      {t:'Aplica sellador o base', d:'El sellador evita manchas y mejora la adherencia de la pintura final. Deja secar 1-2 horas.'},
      {t:'Aplica la pintura', d:'Da dos manos de pintura, esperando que la primera seque antes de la segunda. ¡Listo!'},
    ]
  },
  plomeria: {
    cat:'Plomería', titulo:'Cómo detectar y reparar una fuga de agua en casa',
    pasos:[
      {t:'Identifica la fuga', d:'Busca manchas de humedad, goteo visible o aumento inexplicable en tu factura de agua.'},
      {t:'Cierra la llave de paso', d:'Cierra el agua principal de tu hogar antes de intentar cualquier reparación.'},
      {t:'Localiza el punto exacto', d:'Seca la tubería con un trapo y observa dónde aparece la humedad nuevamente.'},
      {t:'Aplica cinta de teflón o pegamento PVC', d:'Para uniones roscadas usa teflón. Para tuberías PVC, usa pegamento especial para PVC.'},
      {t:'Prueba y verifica', d:'Abre la llave de paso lentamente y verifica que no haya fugas. Si persiste, llama a un técnico.'},
    ]
  },
  electricidad: {
    cat:'Electricidad', titulo:'Guía básica para instalar tomacorrientes',
    pasos:[
      {t:'Corta la corriente', d:'Ve al tablero eléctrico y apaga el breaker del circuito donde vas a trabajar. Verifica con un tester.'},
      {t:'Retira el tomacorriente viejo', d:'Destornilla la placa y el tomacorriente. Anota o fotografia los cables antes de desconectarlos.'},
      {t:'Identifica los cables', d:'Negro o rojo = fase (hot). Blanco = neutro. Verde o descubierto = tierra.'},
      {t:'Conecta el nuevo tomacorriente', d:'Fase al tornillo dorado, neutro al tornillo plateado, tierra al tornillo verde.'},
      {t:'Prueba con cuidado', d:'Restaura el breaker y prueba con un aparato pequeño. Si no funciona, revisa las conexiones.'},
    ]
  }
};

function abrirConsejo(key) {
  const c = consejos[key];
  document.getElementById('c-cat').textContent = c.cat;
  document.getElementById('c-titulo').textContent = c.titulo;
  document.getElementById('c-pasos').innerHTML = c.pasos.map((p,i) =>
    `<div class="paso">
      <div class="paso-num">${i+1}</div>
      <div class="paso-texto"><strong>${p.t}</strong><br>${p.d}</div>
    </div>`
  ).join('');
  document.getElementById('consejo-modal').classList.add('open');
}
function cerrarConsejo() { document.getElementById('consejo-modal').classList.remove('open'); }
document.getElementById('consejo-modal').addEventListener('click', e => {
  if(e.target===e.currentTarget) cerrarConsejo();
});

/* Cargar ofertas desde la API */
const catIconos = {'Pinturas':'PT','Muebles':'MB','Cerámicas':'CM','Plomería':'PL',
  'Construcción':'CN','Electricidad':'EL','Electrodomésticos':'ED','Herramientas':'HT'};

async function cargarOfertas() {
  try {
    const res = await fetch(apiInicio('/api/productos?oferta=1'));
    const prods = await res.json();
    if (!prods.length) return; // mantener las estáticas si no hay API
    const grid = document.getElementById('ofertas-grid');
    const tarjetas = prods.slice(0,8).map(p => {
      const precio = Number(p.precio || 0);
      const precioOferta = Number(p.precio_oferta || p.precio || 0);
      const desc = precio > 0 && precioOferta < precio ? Math.round((1-precioOferta/precio)*100) : 0;
      const icon = p.imagen
        ? `<img src="${p.imagen}" alt="${p.nombre}" style="width:100%;height:100%;object-fit:cover">`
        : (catIconos[p.categoria]||'GN');
      return `<div class="oferta-card">
        <div class="oferta-img">${icon}${desc ? `<span class="badge-oferta">-${desc}%</span>` : `<span class="badge-oferta">OFERTA</span>`}</div>
        <div class="oferta-body">
          <div class="oferta-nombre">${p.nombre}</div>
          <div class="oferta-desc">${p.marca||p.categoria}</div>
          <div class="oferta-precios">
            <span class="precio-nuevo">RD$${precioOferta.toLocaleString()}</span>
            ${precioOferta < precio ? `<span class="precio-viejo">RD$${precio.toLocaleString()}</span>` : ''}
          </div>
        </div>
      </div>`;
    });
    grid.classList.add('ofertas-track');
    grid.innerHTML = tarjetas.join('') + tarjetas.join('');
  } catch(e) { /* mantener las estáticas */ }
}

/* Carruseles tipo anuncio con flechas de avance rápido */
function activarCarruselAnuncio(viewport, opciones = {}) {
  if (!viewport) return;
  const scroller = viewport.querySelector('.carousel-scroller') || viewport;
  const track = scroller.querySelector('.marquee-track, .ofertas-track');
  if (!track) return;

  // Quita la animación CSS cuando JavaScript está activo para que las flechas funcionen fluido.
  track.style.animation = 'none';

  if (viewport._anuncioTimer) clearInterval(viewport._anuncioTimer);

  const velocidad = Number(opciones.velocidad || 0.55);
  let pausado = false;

  const mitad = () => Math.max(1, track.scrollWidth / 2);

  viewport.addEventListener('mouseenter', () => { pausado = true; }, { passive: true });
  viewport.addEventListener('mouseleave', () => { pausado = false; }, { passive: true });

  viewport._anuncioTimer = setInterval(() => {
    if (pausado || viewport._movimientoManual) return;
    scroller.scrollLeft += velocidad;
    const limite = mitad();
    if (scroller.scrollLeft >= limite) scroller.scrollLeft -= limite;
  }, 16);
}

function moverCarruselAnuncio(viewport, direccion) {
  if (!viewport) return;
  const scroller = viewport.querySelector('.carousel-scroller') || viewport;
  const track = scroller.querySelector('.marquee-track, .ofertas-track');
  if (!track) return;

  const limite = Math.max(1, track.scrollWidth / 2);
  const paso = viewport.dataset.carouselViewport === 'ofertas' ? 410 : 235;
  const dir = direccion < 0 ? -1 : 1;

  viewport._movimientoManual = true;

  if (dir < 0 && scroller.scrollLeft < paso) {
    scroller.scrollLeft += limite;
  }

  scroller.scrollBy({ left: dir * paso, behavior: 'smooth' });

  setTimeout(() => {
    if (scroller.scrollLeft >= limite) scroller.scrollLeft -= limite;
    viewport._movimientoManual = false;
  }, 520);
}

function iniciarCarruselesAnuncio() {
  document.querySelectorAll('[data-carousel-viewport]').forEach(viewport => {
    activarCarruselAnuncio(viewport);
  });

  document.querySelectorAll('[data-carousel-target]').forEach(btn => {
    if (btn.dataset.carouselBound === '1') return;
    btn.dataset.carouselBound = '1';
    btn.addEventListener('click', () => {
      const target = btn.dataset.carouselTarget;
      const direccion = Number(btn.dataset.carouselDir || 1);
      const viewport = document.querySelector(`[data-carousel-viewport="${target}"]`);
      moverCarruselAnuncio(viewport, direccion);
    });
  });
}

cargarOfertas().finally(() => iniciarCarruselesAnuncio());
