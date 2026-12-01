// ===== Menú en celular =====
window.RDE_PRECIOS_HOTELES = {
  1: 1450,
  2: 1820,
  3: 2100,
  4: 492,
  5: 810,
  6: 780
};

const menuBtn = document.querySelector('.menu-btn');
const nav = document.querySelector('.nav');
if (menuBtn && nav) {
  menuBtn.addEventListener('click', () => nav.classList.toggle('abierto'));
}

// ===== Espacios de foto =====
// Si la imagen no existe todavía, se muestra un recuadro
// con el nombre del archivo que debes poner en la carpeta img/
document.querySelectorAll('.foto img').forEach(img => {
  const marcarVacio = () => {
    const caja = img.parentElement;
    caja.dataset.ruta = img.getAttribute('src');
    caja.classList.add('sin-foto');
    img.remove();
  };
  if (img.complete && img.naturalWidth === 0) marcarVacio();
  else img.addEventListener('error', marcarVacio);
});

// ===== Filtros (Hospedaje y Restaurantes) =====
const chips = document.querySelectorAll('.chip');
const tarjetas = document.querySelectorAll('[data-filtros]');
const contador = document.querySelector('.contador');

function actualizarContador() {
  if (!contador) return;
  const visibles = [...tarjetas].filter(t => t.style.display !== 'none').length;
  contador.textContent = `${visibles} resultado${visibles === 1 ? '' : 's'}`;
}

chips.forEach(chip => {
  chip.addEventListener('click', () => {
    chips.forEach(c => c.classList.remove('activo'));
    chip.classList.add('activo');
    const filtro = chip.dataset.filtro;
    tarjetas.forEach(t => {
      const lista = t.dataset.filtros.split(' ');
      t.style.display = (filtro === 'todos' || lista.includes(filtro)) ? '' : 'none';
    });
    actualizarContador();
  });
});
actualizarContador();


/* =========================================================
   PÁGINA DE INICIO: slider, explorador, reservas
   y catálogos de guías y restaurantes
   ========================================================= */

// Si una foto no existe, muestra el recuadro "Agrega tu foto"
window.fotoVacia = function (img) {
  const caja = img.parentElement;
  caja.dataset.ruta = img.getAttribute('src');
  caja.classList.add('sin-foto');
  img.remove();
};

(function () {
  if (!document.getElementById('explorar')) return; // solo corre en index.html

  /* ======= 1. DATOS: CAMBIA AQUÍ LOS TEXTOS, PRECIOS Y FOTOS ======= */
  const PUEBLOS = {
    huasca: {
      nombre: 'Huasca de Ocampo',
      frase: 'Donde la piedra se convierte en cascada',
      foto: 'img/pueblos/huasca.png',
      desc: 'El primer Pueblo Mágico de México. Camina entre los Prismas Basálticos, recorre haciendas antiguas y escucha las leyendas de duendes del bosque.',
      datos: ['🌡️ 12 – 22 °C', '🚗 40 min de Pachuca', '📅 Todo el año'],
      imperdibles: ['Prismas Basálticos', 'Hacienda Santa María Regla', 'Peña del Aire'],
      hotel: {
        id: 1,
        nombre: 'Cabañas Bosque de Huasca', foto: 'img/hospedaje/hotel-1.jpg',
        precio: window.RDE_PRECIOS_HOTELES[1], etiquetas: ['Desayuno incluido', 'Chimenea']
      }
    },
    chico: {
      nombre: 'Mineral del Chico',
      frase: 'Un pueblo escondido entre el bosque',
      foto: 'img/pueblos/mineral-del-chico.png',
      desc: 'Rodeado por el Parque Nacional El Chico. Ideal para senderismo, escalada y tirolesa entre pinos y enormes peñas de roca.',
      datos: ['🌡️ 8 – 18 °C', '🚗 30 min de Pachuca', '🧥 Lleva chamarra'],
      imperdibles: ['Peña del Cuervo', 'Parque Nacional El Chico', 'Presa El Cedral'],
      hotel: {
        id: 2,
        nombre: 'Hotel Mina Vieja', foto: 'img/hospedaje/hotel-2.jpg',
        precio: window.RDE_PRECIOS_HOTELES[2], etiquetas: ['Vista al bosque', 'Estacionamiento']
      }
    },
    real: {
      nombre: 'Real del Monte',
      frase: 'La cuna del paste y del fútbol en México',
      foto: 'img/pueblos/real-del-monte.png',
      desc: 'Calles empedradas, herencia minera inglesa y el aroma de los pastes recién horneados. Baja a una mina de verdad y visita el Panteón Inglés.',
      datos: ['🌡️ 10 – 20 °C', '🚗 20 min de Pachuca', '📅 Todo el año'],
      imperdibles: ['Mina de Acosta', 'Panteón Inglés', 'Museo del Paste'],
      hotel: {
        id: 3,
        nombre: 'Posada Real Minera', foto: 'img/hospedaje/hotel-3.jpg',
        precio: window.RDE_PRECIOS_HOTELES[3], etiquetas: ['Centro histórico', 'Wi-Fi gratis']
      }
    }
  };

  /* ======= Ayudantes ======= */
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const dinero = n => '$' + n.toLocaleString('es-MX');
  const foto = (src, alt, clase, extra = '') =>
    `<div class="${clase}">${extra}<img src="${esc(src)}" alt="${esc(alt)}" onerror="fotoVacia(this)"></div>`;
  const hoyFecha = new Date();
  hoyFecha.setMinutes(hoyFecha.getMinutes() - hoyFecha.getTimezoneOffset());
  const hoy = hoyFecha.toISOString().slice(0, 10);

  /* ======= 3. SLIDER DE PORTADA ======= */
  const slides = document.querySelectorAll('.slide');
  const puntos = document.querySelector('.slider-puntos');
  let actual = 0, timer;
  slides.forEach((_, i) => {
    const b = document.createElement('button');
    b.setAttribute('aria-label', 'Ver pueblo ' + (i + 1));
    b.addEventListener('click', () => { mostrar(i); reiniciar(); });
    puntos.appendChild(b);
  });
  function mostrar(i) {
    slides[actual].classList.remove('activo');
    puntos.children[actual].classList.remove('activo');
    actual = (i + slides.length) % slides.length;
    slides[actual].classList.add('activo');
    puntos.children[actual].classList.add('activo');
  }
  function reiniciar() {
    clearInterval(timer);
    timer = setInterval(() => {
      // Si la persona activó "Detener animaciones", el carrusel no avanza solo
      if (!document.documentElement.classList.contains('a11y-pausa')) mostrar(actual + 1);
    }, 6000);
  }
  document.querySelector('.slider-flecha.izq').addEventListener('click', () => { mostrar(actual - 1); reiniciar(); });
  document.querySelector('.slider-flecha.der').addEventListener('click', () => { mostrar(actual + 1); reiniciar(); });
  mostrar(0); reiniciar();

  /* ======= 4. ¿A DÓNDE IRÁS HOY? ======= */
  const panel = document.getElementById('panel-pueblo');
  const tabs = document.querySelectorAll('.tab-pueblo');
  let puebloActual = 'huasca';
  const catalogos = { guias: null, restaurantes: null };

  function tarjetaGuia(pueblo) {
    if (catalogos.guias === null) return '<p class="card-desc">Cargando…</p>';
    if (catalogos.guias === false) return '<p class="card-desc">No se pudieron cargar los guías.</p>';
    const guia = catalogos.guias.find(item => item.pueblo === pueblo.nombre);
    if (!guia) return '<p class="card-desc">Pronto tendremos guías en este pueblo</p>';
    return `
      ${guia.foto ? foto(guia.foto, guia.nombre, 'foto avatar') : '<div class="foto avatar sin-foto" data-ruta="Foto próximamente"></div>'}
      <div class="card-cuerpo card-centro">
        <span class="card-tipo">🧭 Tu guía local</span>
        <h3>${esc(guia.nombre)}</h3>
        <p class="card-desc">${esc(guia.actividades || '')}</p>
        ${guia.precio_aprox !== null ? `<p class="precio">Desde <strong>${dinero(Number(guia.precio_aprox))}</strong> por recorrido</p>` : ''}
        <a class="btn" href="guia.html?id=${encodeURIComponent(guia.id)}">Ver guía</a>
      </div>`;
  }

  function tarjetaRestaurante(pueblo) {
    if (catalogos.restaurantes === null) return '<p class="card-desc">Cargando…</p>';
    if (catalogos.restaurantes === false) return '<p class="card-desc">No se pudieron cargar los restaurantes.</p>';
    const restaurante = catalogos.restaurantes.find(item => item.pueblo === pueblo.nombre);
    if (!restaurante) return '<p class="card-desc">Pronto agregaremos restaurantes</p>';
    return `
      ${restaurante.foto ? foto(restaurante.foto, restaurante.nombre, 'foto') : '<div class="foto sin-foto" data-ruta="Foto próximamente"></div>'}
      <div class="card-cuerpo">
        <span class="card-tipo">🍽️ Restaurante</span>
        <h3>${esc(restaurante.nombre)}</h3>
        ${restaurante.descripcion ? `<p class="card-desc">${esc(restaurante.descripcion)}</p>` : ''}
        <a class="btn btn-bloque card-accion-final" href="restaurantes.html">Ver restaurante</a>
      </div>`;
  }

  function renderPanel(id) {
    puebloActual = id;
    const p = PUEBLOS[id], h = p.hotel;
    tabs.forEach(t => t.classList.toggle('activo', t.dataset.pueblo === id));
    panel.innerHTML = `
      <div class="panel-intro">
        ${foto(p.foto, p.nombre, 'foto panel-foto')}
        <div class="panel-info">
          <span class="pastilla">✨ PUEBLO MÁGICO</span>
          <h3>${esc(p.nombre)}</h3>
          <p class="frase-pueblo">${esc(p.frase)}</p>
          <p>${esc(p.desc)}</p>
          <div class="datos-pueblo">${p.datos.map(d => `<span>${esc(d)}</span>`).join('')}</div>
          <p class="imperdibles-titulo">Imperdibles:</p>
          <ul class="imperdibles">${p.imperdibles.map(i => `<li>${esc(i)}</li>`).join('')}</ul>
        </div>
      </div>

      <div class="panel-tarjetas">
        <article class="card">
          ${foto(`img/hospedaje/hotel-${h.id}.jpg`, h.nombre, 'foto', '<span class="badge">Recomendado</span>')}
          <div class="card-cuerpo">
            <span class="card-tipo">🛏️ Dónde dormir</span>
            <h3>${esc(h.nombre)}</h3>
            <div class="etiquetas">${h.etiquetas.map(e => `<span class="etiqueta">${esc(e)}</span>`).join('')}</div>
            <div class="card-pie">
              <p class="precio">desde <strong>${dinero(h.precio)}</strong> / noche</p>
              <button class="btn" data-reservar="${id}">Reservar</button>
            </div>
          </div>
        </article>

        <article class="card">
          ${tarjetaRestaurante(p)}
        </article>

        <article class="card">
          ${tarjetaGuia(p)}
        </article>
      </div>`;
    panel.classList.remove('animar'); void panel.offsetWidth; panel.classList.add('animar');
  }
  tabs.forEach(t => t.addEventListener('click', () => renderPanel(t.dataset.pueblo)));

  function cargarCatalogo(url, clave, propiedad) {
    fetch(url, { headers: { Accept: 'application/json' } })
      .then(async respuesta => {
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.ok || !Array.isArray(datos[propiedad])) throw new Error('No se pudo cargar el catálogo.');
        catalogos[clave] = datos[propiedad];
      })
      .catch(() => { catalogos[clave] = false; })
      .then(() => renderPanel(puebloActual));
  }
  cargarCatalogo('php/guias.php', 'guias', 'guias');
  cargarCatalogo('php/restaurantes.php', 'restaurantes', 'restaurantes');

  /* ======= 6. VENTANA EMERGENTE ======= */
  const modal = document.getElementById('modal');
  const contenido = document.getElementById('modal-contenido');
  function abrirModal(html) { contenido.innerHTML = html; modal.hidden = false; document.body.style.overflow = 'hidden'; }
  function cerrarModal() { modal.hidden = true; document.body.style.overflow = ''; }
  modal.addEventListener('click', e => { if (e.target === modal || e.target.closest('[data-cerrar]')) cerrarModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.hidden) cerrarModal(); });

  const SECRETO = 'rutas-de-encanto-2026';
  const fecha = s => new Date(s + 'T12:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: 'numeric' });

  async function cotizarHospedaje(hotelId, dias, huespedes) {
    const url = new URL('php/cotizar.php', window.location.href);
    Object.entries({
      hotel_id: hotelId,
      dias,
      huespedes,
      nivel: 'medio',
      guia: 'no'
    }).forEach(([clave, valor]) => url.searchParams.set(clave, valor));
    const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
    let resultado;
    try {
      resultado = await respuesta.json();
    } catch (error) {
      throw new Error('El servidor devolvió una respuesta inválida.');
    }
    if (!respuesta.ok || !resultado.ok) {
      const error = new Error(resultado.error || 'No se pudo calcular la cotización.');
      error.errores = resultado.errores;
      throw error;
    }
    return resultado;
  }

  function mensajeErrorCotizacion(error) {
    if (error.errores) return Object.values(error.errores).join(' ');
    if (error instanceof TypeError) return 'No se pudo conectar con el servidor. Inténtalo de nuevo.';
    return error.message;
  }

  function firmar(d) {
    const texto = [d.folio, d.hotel, d.nombre, d.telefono, d.llegada, d.salida, d.huespedes, d.total, d.necesidades, SECRETO].join('|');
    let h = 5381;
    for (let i = 0; i < texto.length; i++) h = ((h << 5) + h + texto.charCodeAt(i)) >>> 0;
    return h.toString(16).toUpperCase();
  }

  function dibujarQR(texto, escala = 6) {
    const qr = qrcode(0, 'M');
    qr.addData(texto);
    qr.make();
    const n = qr.getModuleCount(), margen = 4;
    const c = document.createElement('canvas');
    c.width = c.height = (n + margen * 2) * escala;
    const ctx = c.getContext('2d');
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, c.width, c.height);
    ctx.fillStyle = '#2F3A22';
    for (let f = 0; f < n; f++)
      for (let k = 0; k < n; k++)
        if (qr.isDark(f, k)) ctx.fillRect((k + margen) * escala, (f + margen) * escala, escala, escala);
    return c;
  }

  function mostrarQR(d) {
    contenido.innerHTML = `
      <div class="centrado">
        <div class="exito-icono" aria-hidden="true">✅</div>
        <h3>¡Reservación lista, ${esc(d.nombre.split(' ')[0])}!</h3>
        <p class="modal-sub">Presenta este código QR al llegar. El encargado lo escaneará para verificar tus datos.</p>
        <div class="qr-caja" id="qr" role="img" aria-label="Código QR de la reservación ${esc(d.folio)}"></div>
        <p class="qr-folio">Folio: <strong>${esc(d.folio)}</strong></p>
      </div>
      <ul class="info-lista">
        <li>🏡 ${esc(d.hotel)}</li>
        <li>📅 ${fecha(d.llegada)} → ${fecha(d.salida)} (${d.noches} noche${d.noches > 1 ? 's' : ''})</li>
        <li>👥 ${d.huespedes} huésped${d.huespedes > 1 ? 'es' : ''}</li>
        <li>💲 Total: ${dinero(d.total)}</li>
        ${d.necesidades ? `<li>♿ ${esc(d.necesidades)}</li>` : ''}
      </ul>
      <div class="dos-botones">
        <button class="btn" id="qr-descargar">⬇️ Descargar QR</button>
        <button class="btn-secundario" onclick="window.print()">🖨️ Imprimir</button>
      </div>`;

    const textoQR = JSON.stringify(d).replace(/[\u0080-\uffff]/g,
      c => '\\u' + c.charCodeAt(0).toString(16).padStart(4, '0'));
    const lienzo = dibujarQR(textoQR);
    document.getElementById('qr').append(lienzo);

    document.getElementById('qr-descargar').addEventListener('click', () => {
      const a = document.createElement('a');
      a.href = lienzo.toDataURL('image/png');
      a.download = `reservacion-${d.folio}.png`;
      a.click();
    });

    try {
      const lista = JSON.parse(localStorage.getItem('albaGuia_reservas')) || [];
      lista.push(d);
      localStorage.setItem('albaGuia_reservas', JSON.stringify(lista));
    } catch (e) {}

    AlbaAviso(`✅ Reservación ${d.folio} confirmada`);
    const aviso = document.getElementById('toast');
    if (aviso) {
      const enlace = document.createElement('a');
      enlace.href = 'mis-viajes.html';
      enlace.className = 'toast-enlace';
      enlace.textContent = 'Ver en Mis viajes';
      aviso.append(document.createTextNode(' '), enlace);
    }
  }

  /* ---- Reservar hospedaje ---- */
  function abrirReserva(id, pre = {}) {
    const p = PUEBLOS[id], h = p.hotel;
    const huespedes = Number.isInteger(Number(pre.huespedes)) && Number(pre.huespedes) >= 1 && Number(pre.huespedes) <= 10
      ? Number(pre.huespedes)
      : 2;
    const llegada = /^\d{4}-\d{2}-\d{2}$/.test(pre.llegada || '') ? pre.llegada : '';
    const salida = /^\d{4}-\d{2}-\d{2}$/.test(pre.salida || '') ? pre.salida : '';
    abrirModal(`
      ${foto(h.foto, h.nombre, 'foto modal-foto')}
      <h3>Reservar en ${h.nombre}</h3>
      <p class="modal-sub">📍 ${p.nombre}</p>
      <form id="form-reserva" class="form-grid" data-validar-form novalidate>
        <input type="hidden" name="hotel_id" value="${h.id}">
        <div class="campo"><label for="r-llegada">Llegada</label><input id="r-llegada" type="date" name="llegada" min="${hoy}" value="${llegada}" data-validacion="llegada" required aria-describedby="ayuda-r-llegada"><small class="ayuda" id="ayuda-r-llegada">Elige una fecha desde hoy.</small></div>
        <div class="campo"><label for="r-salida">Salida</label><input id="r-salida" type="date" name="salida" min="${hoy}" value="${salida}" data-validacion="salida" required aria-describedby="ayuda-r-salida"><small class="ayuda" id="ayuda-r-salida">Debe ser posterior a la llegada.</small></div>
        <div class="campo"><label for="r-huespedes">Huéspedes</label>
          <select id="r-huespedes" name="huespedes" data-validacion="huespedes" required aria-describedby="ayuda-r-huespedes">${Array.from({ length: 10 }, (_, i) => i + 1).map(n => `<option ${n === huespedes ? 'selected' : ''}>${n}</option>`).join('')}</select><small class="ayuda" id="ayuda-r-huespedes">Elige de 1 a 10 huéspedes.</small></div>
        <div class="campo"><label for="r-telefono">Teléfono</label><input id="r-telefono" type="tel" name="telefono" inputmode="numeric" maxlength="10" placeholder="Ej. 7711234567" autocomplete="tel" data-validacion="telefono" required aria-describedby="ayuda-r-telefono"><small class="ayuda" id="ayuda-r-telefono">10 dígitos, sin espacios ni guiones.</small></div>
        <div class="resumen completo" id="resumen" aria-live="polite"></div>
        <button class="btn btn-bloque completo" type="submit">Confirmar reservación</button>
      </form>`);

    const form = document.getElementById('form-reserva');
    const resumen = document.getElementById('resumen');
    const botonEnviar = form.querySelector('button[type="submit"]');
    const validarFechas = configurarFechas(form.llegada, form.salida);
    const noches = () => Math.round((new Date(form.salida.value) - new Date(form.llegada.value)) / 86400000);
    let temporizadorCotizacion;
    let versionCotizacion = 0;
    function calcular() {
      clearTimeout(temporizadorCotizacion);
      const version = ++versionCotizacion;
      const n = noches();
      if (!Number.isInteger(n) || n <= 0) {
        resumen.textContent = 'Elige tus fechas para ver el total.';
        return;
      }

      resumen.textContent = 'Calculando hospedaje…';
      temporizadorCotizacion = setTimeout(async () => {
        try {
          const cotizacion = await cotizarHospedaje(h.id, n + 1, form.elements.huespedes.value);
          if (version !== versionCotizacion) return;
          resumen.textContent = `🧾 ${cotizacion.noches} noche${cotizacion.noches === 1 ? '' : 's'} · ${cotizacion.habitaciones} habitación${cotizacion.habitaciones === 1 ? '' : 'es'} × ${dinero(cotizacion.precio_noche)} = ${dinero(cotizacion.hospedaje)}`;
        } catch (error) {
          if (version === versionCotizacion) resumen.textContent = mensajeErrorCotizacion(error);
        }
      }, 250);
    }
    form.addEventListener('input', calcular);
    calcular();

    function pedirSesion() {
      try {
        sessionStorage.setItem('rde_borrador', JSON.stringify({
          hotel_id: h.id,
          llegada: form.llegada.value,
          salida: form.salida.value,
          huespedes: Number(form.huespedes.value)
        }));
      } catch (error) {
        resumen.textContent = 'No se pudo guardar tu selección en esta pestaña. Inténtalo de nuevo.';
        return;
      }
      resumen.innerHTML = `
        <strong>Para reservar necesitas una cuenta. Tu selección se guardará</strong>
        <div class="dos-botones">
          <a class="btn" href="php/login.php?volver=index.html">Iniciar sesión</a>
          <a class="btn-secundario" href="php/registro.php?volver=index.html">Crear cuenta</a>
        </div>`;
    }

    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (botonEnviar.disabled) return;
      const errorFecha = validarFechas();
      if (errorFecha) { resumen.textContent = '⚠️ ' + errorFecha; return; }
      botonEnviar.disabled = true;
      let guardada = false;
      try {
        const sesion = await window.RDE_SESION;
        if (!sesion.logueado) { pedirSesion(); return; }
        const respuesta = await fetch('php/reservar.php', {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (respuesta.status === 401) { pedirSesion(); return; }
        if (respuesta.status === 422) {
          resumen.replaceChildren();
          const noAsignados = window.RDE_VALIDACION
            ? window.RDE_VALIDACION.mostrarErrores(form, resultado.errores)
            : (Array.isArray(resultado.errores) ? resultado.errores : Object.values(resultado.errores || {}));
          const lista = document.createElement('ul');
          noAsignados.forEach(mensaje => {
            const item = document.createElement('li');
            item.textContent = mensaje;
            lista.append(item);
          });
          if (noAsignados.length) resumen.append(lista);
          else resumen.textContent = 'Corrige los campos marcados e inténtalo de nuevo.';
          return;
        }
        if (respuesta.status === 201) {
          guardada = true;
          sessionStorage.removeItem('rde_borrador');
          const d = {
            app: 'AlbaGuia',
            folio: 'RDE-' + resultado.reservacion_id,
            hotel: resultado.hotel,
            lugar: resultado.pueblo,
            nombre: resultado.nombre,
            telefono: form.telefono.value.trim(),
            llegada: form.llegada.value,
            salida: form.salida.value,
            huespedes: Number(form.huespedes.value),
            noches: Number(resultado.noches),
            total: Number(resultado.total),
            necesidades: ''
          };
          d.firma = firmar(d);
          try {
            mostrarQR(d);
          } catch (error) {
            contenido.textContent =
              `Tu reservación quedó guardada con el folio ${d.folio}. No se pudo generar el código QR; revisa tu conexión.`;
            const enlace = document.createElement('a');
            enlace.href = 'mis-viajes.html';
            enlace.className = 'btn';
            enlace.textContent = 'Ver en Mis viajes';
            contenido.append(document.createElement('br'), enlace);
          }
          return;
        }
        resumen.textContent = resultado.error || 'No se pudo completar la reservación.';
      } catch (error) {
        resumen.textContent = 'No se pudo conectar con el servidor. Inténtalo de nuevo.';
      } finally {
        if (!guardada) botonEnviar.disabled = false;
      }
    });
  }

  /* ======= 7. CLICS EN TODOS LOS BOTONES ======= */
  document.addEventListener('click', e => {
    const t = e.target.closest('[data-reservar],[data-ir]');
    if (!t) return;
    if (t.dataset.reservar) { e.preventDefault(); abrirReserva(t.dataset.reservar); }
    else if (t.dataset.ir) renderPanel(t.dataset.ir);
  });

  /* ======= 8. BUSCADOR ======= */
  const buscador = document.getElementById('buscador');
  buscador.llegada.min = hoy;
  buscador.salida.min = hoy;
  buscador.addEventListener('submit', e => {
    e.preventDefault();
    abrirReserva(buscador.destino.value, {
      llegada: buscador.llegada.value,
      salida: buscador.salida.value,
      huespedes: buscador.huespedes.value
    });
  });

  renderPanel('huasca');

  window.RDE_SESION.then(sesion => {
    if (!sesion.logueado) return;
    let borrador;
    try { borrador = JSON.parse(sessionStorage.getItem('rde_borrador') || 'null'); }
    catch (error) { sessionStorage.removeItem('rde_borrador'); return; }
    if (!borrador) return;
    const destino = Object.keys(PUEBLOS).find(id => String(PUEBLOS[id].hotel.id) === String(borrador.hotel_id));
    const huespedes = Number(borrador.huespedes);
    if (!destino || !Number.isInteger(huespedes) || huespedes < 1 || huespedes > 10) return;
    renderPanel(destino);
    abrirReserva(destino, borrador);
    sessionStorage.removeItem('rde_borrador');
  });
})();