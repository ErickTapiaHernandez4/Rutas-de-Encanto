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
