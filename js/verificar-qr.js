(function () {
  const urlPagina = new URL(window.location.href);
  const tokenUrl = urlPagina.searchParams.get('token');
  const form = document.getElementById('verificar-form');
  const campoToken = document.getElementById('verificar-token');
  const csrf = document.getElementById('verificar-csrf');
  const resultado = document.getElementById('verificar-resultado');
  if (!form || !campoToken || !csrf || !resultado) return;
  if (tokenUrl !== null) {
    urlPagina.searchParams.delete('token');
    window.history.replaceState(null, '', urlPagina.pathname + urlPagina.search + urlPagina.hash);
  }

  const fecha = valor => new Date(valor + 'T12:00:00').toLocaleDateString('es-MX', {
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  });
  const dinero = valor => '$' + Number(valor).toLocaleString('es-MX', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });

  function mensaje(texto) {
    resultado.replaceChildren();
    const cuerpo = document.createElement('div');
    cuerpo.className = 'card-cuerpo';
    const parrafo = document.createElement('p');
    parrafo.textContent = texto;
    cuerpo.append(parrafo);
    resultado.append(cuerpo);
  }

  function agregarDato(lista, etiqueta, valor) {
    const item = document.createElement('li');
    const nombre = document.createElement('strong');
    nombre.textContent = `${etiqueta}: `;
    const dato = document.createElement('span');
    dato.textContent = valor;
    item.append(nombre, dato);
    lista.append(item);
  }

  function pintarFicha(datos) {
    resultado.replaceChildren();
    resultado.className = 'card verif-resultado';
    const cuerpo = document.createElement('div');
    cuerpo.className = 'card-cuerpo';
    const estado = document.createElement('span');
    estado.className = 'pastilla';
    estado.textContent = {
      valido: 'Válido',
      usado: 'Usado',
      invalido: 'Inválido'
    }[datos.estado] || 'Inválido';
    const titulo = document.createElement('h2');
    titulo.textContent = datos.estado === 'valido'
      ? 'Reservación válida'
      : (datos.estado === 'usado' ? 'Check-in ya registrado' : 'Código no válido');
    cuerpo.append(estado, titulo);

    if (datos.estado === 'invalido') {
      const nota = document.createElement('p');
      nota.textContent = 'El token no existe, venció o ya no está disponible.';
      cuerpo.append(nota);
      resultado.append(cuerpo);
      return;
    }

    const lista = document.createElement('ul');
    lista.className = 'info-lista';
    agregarDato(lista, 'Folio', datos.folio);
    agregarDato(lista, 'Huésped', datos.huesped);
    agregarDato(lista, 'Hospedaje', datos.hotel);
    agregarDato(lista, 'Pueblo', datos.pueblo);
    agregarDato(lista, 'Llegada', fecha(datos.fecha_entrada));
    agregarDato(lista, 'Salida', fecha(datos.fecha_salida));
    agregarDato(lista, 'Noches', String(datos.noches));
    agregarDato(lista, 'Huéspedes', String(datos.huespedes));
    agregarDato(lista, 'Teléfono', datos.telefono);
    agregarDato(lista, 'Necesidades especiales', datos.necesidades || 'No registradas en la reservación');
    agregarDato(lista, 'Total', datos.total === null ? 'No disponible' : dinero(datos.total));
    if (datos.estado === 'usado') {
      agregarDato(
        lista,
        'Fecha de uso',
        datos.fecha_uso ? new Date(datos.fecha_uso.replace(' ', 'T')).toLocaleString('es-MX') : 'No registrada'
      );
    }
    cuerpo.append(lista);

    if (datos.estado === 'valido') {
      const boton = document.createElement('button');
      boton.type = 'button';
      boton.className = 'btn';
      boton.textContent = 'Confirmar Check-in';
      boton.addEventListener('click', confirmarCheckin);
      cuerpo.append(boton);
    }
    resultado.append(cuerpo);
  }

  async function leerRespuesta(respuesta) {
    let datos;
    try {
      datos = await respuesta.json();
    } catch (error) {
      throw new Error('El servidor devolvió una respuesta inválida.');
    }
    if ((!respuesta.ok && respuesta.status !== 409) || !datos.ok) {
      throw new Error(datos.error || 'No se pudo verificar el código QR.');
    }
    return datos;
  }

  async function consultar(token) {
    if (!/^[a-f0-9]{48}$/.test(token)) {
      mensaje('Escribe un token válido o escanea el código QR.');
      return;
    }
    mensaje('Consultando reservación…');
    try {
      const url = new URL('php/verificar_qr.php', window.location.href);
      url.searchParams.set('token', token);
      const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      pintarFicha(await leerRespuesta(respuesta));
    } catch (error) {
      mensaje(error.message || 'No se pudo consultar la reservación.');
    }
  }

  async function confirmarCheckin(evento) {
    const boton = evento.currentTarget;
    boton.disabled = true;
    try {
      const datos = new FormData();
      datos.append('token', campoToken.value.trim());
      datos.append('csrf_token', csrf.value);
      const respuesta = await fetch('php/verificar_qr.php', {
        method: 'POST',
        body: datos,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      pintarFicha(await leerRespuesta(respuesta));
    } catch (error) {
      mensaje(error.message || 'No se pudo confirmar el check-in.');
    }
  }

  form.addEventListener('submit', evento => {
    evento.preventDefault();
    consultar(campoToken.value.trim());
  });

  if (tokenUrl) {
    campoToken.value = tokenUrl;
    consultar(tokenUrl);
  }
})();
