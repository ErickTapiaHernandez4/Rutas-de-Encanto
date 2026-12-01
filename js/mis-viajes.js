(function () {
  const mensaje = document.getElementById('mis-viajes-mensaje');
  const lista = document.getElementById('mis-viajes-lista');
  if (!mensaje || !lista) return;

  const formatoFecha = valor => new Date(valor + 'T12:00:00').toLocaleDateString('es-MX', {
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  });
  const dinero = valor => '$' + Number(valor).toLocaleString('es-MX', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });

  function crearEnlace(texto, href) {
    const enlace = document.createElement('a');
    enlace.className = 'btn';
    enlace.href = href;
    enlace.textContent = texto;
    return enlace;
  }

  function mostrarAcceso() {
    mensaje.textContent = '';
    const tarjeta = document.createElement('section');
    tarjeta.className = 'card';
    const cuerpo = document.createElement('div');
    cuerpo.className = 'card-cuerpo';
    const titulo = document.createElement('h2');
    titulo.textContent = 'Inicia sesión para ver tus viajes';
    const texto = document.createElement('p');
    texto.textContent = 'Tus reservaciones se muestran de forma privada en tu cuenta.';
    const acciones = document.createElement('div');
    acciones.className = 'dos-botones';
    const registro = crearEnlace('Crear cuenta', 'php/registro.php?volver=mis-viajes.html');
    registro.className = 'btn-secundario';
    acciones.append(
      crearEnlace('Iniciar sesión', 'php/login.php?volver=mis-viajes.html'),
      registro
    );
    cuerpo.append(titulo, texto, acciones);
    tarjeta.append(cuerpo);
    lista.replaceChildren(tarjeta);
  }

  function dibujarQR(texto) {
    if (typeof qrcode !== 'function') throw new Error('No se pudo cargar la librería del código QR.');
    const qr = qrcode(0, 'M');
    qr.addData(texto);
    qr.make();
    const escala = 6;
    const margen = 4;
    const modulos = qr.getModuleCount();
    const lienzo = document.createElement('canvas');
    lienzo.width = lienzo.height = (modulos + margen * 2) * escala;
    const contexto = lienzo.getContext('2d');
    if (!contexto) throw new Error('No se pudo generar el código QR.');
    contexto.fillStyle = '#FFFFFF';
    contexto.fillRect(0, 0, lienzo.width, lienzo.height);
    contexto.fillStyle = '#2F3A22';
    for (let fila = 0; fila < modulos; fila++) {
      for (let columna = 0; columna < modulos; columna++) {
        if (qr.isDark(fila, columna)) {
          contexto.fillRect(
            (columna + margen) * escala,
            (fila + margen) * escala,
            escala,
            escala
          );
        }
      }
    }
    return lienzo;
  }

  function mostrarQR(token, folio) {
    if (typeof token !== 'string' || !/^[a-f0-9]{48}$/.test(token)) {
      throw new Error('El servidor devolvió un token no válido.');
    }
    const plantilla = document.getElementById('mis-qr-modal-template');
    if (!plantilla || !window.AlbaModal) {
      throw new Error('No se pudo abrir la ventana del código QR.');
    }
    const urlQR = new URL('verificar.php', window.location.href);
    urlQR.searchParams.set('token', token);
    const lienzo = dibujarQR(urlQR.href);
    window.AlbaModal.abrir(plantilla.innerHTML);
    document.getElementById('mis-qr-caja').append(lienzo);
    document.getElementById('mis-qr-folio').textContent = `Folio: ${folio}`;
  }

  async function consultarQR(reservacion, boton) {
    boton.disabled = true;
    boton.textContent = 'Cargando QR…';
    try {
      const url = new URL('php/mi_qr.php', window.location.href);
      url.searchParams.set('id', reservacion.id);
      const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      let resultado;
      try {
        resultado = await respuesta.json();
      } catch (error) {
        throw new Error('El servidor devolvió una respuesta inválida.');
      }
      if (!respuesta.ok || !resultado.ok || typeof resultado.folio !== 'string') {
        throw new Error(resultado.error || 'No se pudo cargar el código QR.');
      }
      mostrarQR(resultado.token, resultado.folio);
      mensaje.textContent = '';
    } catch (error) {
      mensaje.textContent = error.message || 'No se pudo cargar el código QR.';
    } finally {
      boton.disabled = false;
      boton.textContent = 'Ver mi QR';
    }
  }

  function crearTarjeta(reservacion) {
    const tarjeta = document.createElement('article');
    tarjeta.className = 'card';
    const cuerpo = document.createElement('div');
    cuerpo.className = 'card-cuerpo';
    const estado = document.createElement('span');
    estado.className = 'pastilla';
    estado.textContent = {
      proxima: 'Próxima',
      en_curso: 'En curso',
      finalizada: 'Finalizada'
    }[reservacion.estado] || 'Reservación';
    const hotel = document.createElement('h3');
    hotel.textContent = reservacion.hotel;
    const pueblo = document.createElement('p');
    pueblo.className = 'card-desc';
    pueblo.textContent = reservacion.pueblo;
    const fechas = document.createElement('p');
    fechas.textContent = `${formatoFecha(reservacion.fecha_entrada)} – ${formatoFecha(reservacion.fecha_salida)}`;
    const noches = document.createElement('p');
    noches.textContent = `${reservacion.noches} noche${reservacion.noches === 1 ? '' : 's'} · ${reservacion.huespedes} huésped${reservacion.huespedes === 1 ? '' : 'es'}`;
    const total = document.createElement('p');
    total.textContent = reservacion.total === null
      ? 'Total no disponible'
      : `Total: ${reservacion.total_aproximado ? 'aprox. ' : ''}${dinero(reservacion.total)}`;
    const folio = document.createElement('p');
    folio.textContent = `Folio: ${reservacion.folio}`;
    cuerpo.append(estado, hotel, pueblo, fechas, noches, total, folio);
    if (reservacion.estado === 'proxima' || reservacion.estado === 'en_curso') {
      const botonQR = document.createElement('button');
      botonQR.type = 'button';
      botonQR.className = 'btn-secundario';
      botonQR.textContent = 'Ver mi QR';
      botonQR.addEventListener('click', () => consultarQR(reservacion, botonQR));
      cuerpo.append(botonQR);
    }
    tarjeta.append(cuerpo);
    return tarjeta;
  }

  function mostrarGrupo(tituloTexto, viajes) {
    const seccion = document.createElement('section');
    seccion.className = 'seccion--compacta';
    const titulo = document.createElement('h2');
    titulo.textContent = tituloTexto;
    const rejilla = document.createElement('div');
    rejilla.className = 'rejilla';
    viajes.forEach(viaje => rejilla.append(crearTarjeta(viaje)));
    seccion.append(titulo, rejilla);
    lista.append(seccion);
  }

  window.RDE_SESION.then(async sesion => {
    if (!sesion.logueado) {
      mostrarAcceso();
      return;
    }

    mensaje.textContent = 'Cargando tus viajes…';
    try {
      const respuesta = await fetch('php/mis_reservaciones.php', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      const resultado = await respuesta.json();
      if (!respuesta.ok || !resultado.ok || !Array.isArray(resultado.reservaciones)) {
        throw new Error(resultado.error || 'No se pudieron cargar tus viajes.');
      }

      mensaje.textContent = '';
      lista.replaceChildren();
      const proximas = resultado.reservaciones.filter(viaje => viaje.estado !== 'finalizada');
      const pasadas = resultado.reservaciones.filter(viaje => viaje.estado === 'finalizada');

      if (!resultado.reservaciones.length) {
        const tarjeta = document.createElement('section');
        tarjeta.className = 'card';
        const cuerpo = document.createElement('div');
        cuerpo.className = 'card-cuerpo';
        const texto = document.createElement('p');
        texto.textContent = 'Aún no tienes viajes reservados.';
        cuerpo.append(texto, crearEnlace('Planifica tu viaje', 'planificar.html'));
        tarjeta.append(cuerpo);
        lista.append(tarjeta);
        return;
      }

      mostrarGrupo('Próximas y en curso', proximas);
      mostrarGrupo('Pasadas', pasadas);
    } catch (error) {
      mensaje.textContent = error.message || 'No se pudieron cargar tus viajes.';
    }
  });
})();
