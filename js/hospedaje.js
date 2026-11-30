/* =========================================================
   RUTAS DE ENCANTO — Hospedaje
   Pinta los hoteles desde php/hospedajes.php (los que agrega el admin)
   y DESPUÉS carga js/reservas-qr.js para que conecte los botones "Reservar".
   ========================================================= */
(function () {
  const lista = document.getElementById('lista-hospedajes');
  const filtros = document.getElementById('filtros-hosp');
  const contador = document.getElementById('contador-hosp');
  if (!lista) return;

  // Ícono y texto de cada servicio (mismas claves que php/admin_hospedajes.php)
  const SERVICIOS = {
    'desayuno':        ['🍳', 'Desayuno incluido'],
    'pet-friendly':    ['🐾', 'Pet-friendly'],
    'alberca':         ['🏊', 'Alberca'],
    'centro':          ['🏛️', 'Centro histórico'],
    'wifi':            ['📶', 'Wi-Fi'],
    'estacionamiento': ['🅿️', 'Estacionamiento'],
    'chimenea':        ['🔥', 'Chimenea'],
    'jacuzzi':         ['🛁', 'Jacuzzi'],
    'restaurante':     ['🍽️', 'Restaurante'],
    'accesible':       ['♿', 'Accesible']
  };

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const dinero = n => '$' + Number(n).toLocaleString('es-MX', { maximumFractionDigits: 0 });
  const PIN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/></svg>';

  let todos = [];
  let filtro = 'todos';

  const estado = (icono, titulo, detalle = '') =>
    `<div class="estado-rest"><div aria-hidden="true">${icono}</div><h3>${titulo}</h3>${detalle ? `<p>${detalle}</p>` : ''}</div>`;

  // Carga reservas-qr.js una sola vez, cuando las tarjetas ya existen
  function cargarReservas() {
    if (document.querySelector('script[data-reservas]')) return;
    const s = document.createElement('script');
    s.src = 'js/reservas-qr.js';
    s.dataset.reservas = '';
    document.body.appendChild(s);
  }

  async function cargar() {
    lista.innerHTML = estado('⏳', 'Cargando hospedajes…');
    try {
      const resp = await fetch('php/hospedajes.php', { headers: { Accept: 'application/json' } });
      const datos = await resp.json();
      if (!datos.ok) throw new Error(datos.error);
      todos = datos.hospedajes;
      pintarFiltros();
      pintar();
    } catch (e) {
      contador.textContent = '';
      lista.innerHTML = estado('⚠️', 'No se pudieron cargar los hospedajes',
        'Abre la página desde XAMPP (http://localhost/…) con Apache y MySQL encendidos.');
    }
    cargarReservas();
  }

  // Chips: Todos + los pueblos + los servicios que sí existen
  function pintarFiltros() {
    const pueblos = [...new Set(todos.map(h => h.pueblo).filter(Boolean))].sort();
    const servicios = Object.keys(SERVICIOS).filter(s => todos.some(h => h.servicios.includes(s)));
    const opciones = [
      ['todos', 'Todos'],
      ...pueblos.map(p => ['p:' + p, p]),
      ...servicios.map(s => ['s:' + s, SERVICIOS[s][1]])
    ];
    filtros.querySelectorAll('.chip').forEach(c => c.remove());
    opciones.forEach(([valor, texto]) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'chip' + (valor === filtro ? ' activo' : '');
      b.textContent = texto;
      b.setAttribute('aria-pressed', String(valor === filtro));
      b.addEventListener('click', () => {
        filtro = valor;
        filtros.querySelectorAll('.chip').forEach(x => {
          x.classList.toggle('activo', x === b);
          x.setAttribute('aria-pressed', String(x === b));
        });
        aplicarFiltro();
      });
      filtros.insertBefore(b, contador);
    });
  }

  function pasa(h) {
    if (filtro === 'todos') return true;
    if (filtro.startsWith('p:')) return h.pueblo === filtro.slice(2);
    return h.servicios.includes(filtro.slice(2));
  }

  // Se pintan TODAS las tarjetas una vez y el filtro solo las oculta,
  // así reservas-qr.js no pierde los botones "Reservar".
  function pintar() {
    if (!todos.length) {
      contador.textContent = '0 resultados';
      lista.innerHTML = estado('🛏️', 'Todavía no hay hospedajes', 'Pronto agregaremos más lugares.');
      return;
    }
    lista.innerHTML = todos.map(h => `
      <article class="card" data-hotel-id="${h.id}">
        <div class="foto">
          ${h.foto
            ? `<img src="${esc(h.foto)}" alt="${esc(h.nombre)}" onerror="fotoVacia(this)">`
            : ''}
        </div>
        <div class="card-cuerpo">
          <h3>${esc(h.nombre)}</h3>
          <p class="ubicacion">${PIN} ${esc(h.pueblo || '')}, Hidalgo</p>
          ${h.descripcion ? `<p class="card-desc">${esc(h.descripcion)}</p>` : ''}
          ${h.servicios.length ? `<div class="etiquetas">${h.servicios.map(s => {
            const [icono, texto] = SERVICIOS[s] || ['•', s];
            return `<span class="etiqueta"><span aria-hidden="true">${icono}</span> ${esc(texto)}</span>`;
          }).join('')}</div>` : ''}
          <div class="card-pie">
            <p class="precio">desde <strong>${dinero(h.precio_noche)}</strong> / noche</p>
            <a href="#" class="btn">Reservar</a>
          </div>
        </div>
      </article>`).join('');
    // Tarjetas sin foto: muestra el recuadro "Foto próximamente"
    lista.querySelectorAll('.foto:empty').forEach(f => {
      f.classList.add('sin-foto');
      f.dataset.ruta = 'Foto próximamente';
    });
    aplicarFiltro();
  }

  function aplicarFiltro() {
    let visibles = 0;
    lista.querySelectorAll('.card[data-hotel-id]').forEach(card => {
      const h = todos.find(x => String(x.id) === card.dataset.hotelId);
      const ver = h && pasa(h);
      card.style.display = ver ? '' : 'none';
      if (ver) visibles++;
    });
    contador.textContent = `${visibles} resultado${visibles === 1 ? '' : 's'}`;
  }

  cargar();
})();