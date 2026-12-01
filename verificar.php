<?php
require __DIR__ . '/php/auth.php';
$usuario = usuario_actual();
$autorizado = $usuario
    && in_array($usuario['rol'], ['recepcion', 'admin'], true)
    && tiene_permiso('validar_checkin');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
if (!$usuario) {
    http_response_code(401);
} elseif (!$autorizado) {
    http_response_code(403);
}
$csrf = $autorizado ? csrf_token() : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verificar reservación | Rutas de Encanto</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Libre+Caslon+Text:wght@400;700&family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/styles.css">
  <link rel="stylesheet" href="css/accesibilidad.css">
</head>
<body>

  <header class="header">
    <div class="contenedor">
      <a href="index.html" class="logo">
        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M24 42V20"/><path d="M24 26c-8 0-13-6-13-14 8 0 13 6 13 14Z"/><path d="M24 26c8 0 13-6 13-14-8 0-13 6-13 14Z"/><path d="M24 20c-3-4-3-9 0-14 3 5 3 10 0 14Z"/></svg>
        Rutas de Encanto
      </a>
      <button class="menu-btn" aria-label="Abrir menú">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
      <nav class="nav" aria-label="Principal">
        <a href="index.html">Inicio</a>
        <a href="hospedaje.html">Hospedaje</a>
        <a href="restaurantes.html">Restaurantes</a>
        <a href="guia.html">Guías</a>
        <a href="mis-viajes.html" data-rol="turista" hidden>Mis viajes</a>
        <a href="php/panel_guia.php" data-rol="guia" hidden>Mi perfil de guía</a>
        <a href="verificar.php" class="activo" data-rol="recepcion" hidden>Verificar QR</a>
        <a href="php/admin_guias.php" data-rol="admin" hidden>Administración</a>
        <a href="planificar.html" class="btn">Planifica tu viaje</a>
        <a id="btn-sesion" href="php/login.php" class="btn">Iniciar sesión</a>
      </nav>
    </div>
  </header>

  <section class="cabecera-pagina cabecera-pagina--izquierda">
    <div class="contenedor">
      <span class="pastilla">🔐 ACCESO PARA PROPIETARIOS</span>
      <h1>Verificar reservación con QR</h1>
      <p>Escanea el código QR del huésped con la cámara de tu celular, tablet o computadora
         para confirmar sus datos antes de entregarle la habitación.</p>
    </div>
  </section>

  <section class="seccion seccion--compacta">
    <div class="contenedor verif-grid">
      <?php if (!$usuario): ?>
        <article class="card">
          <div class="card-cuerpo">
            <h2>Inicia sesión para verificar reservaciones</h2>
            <p>Este acceso es exclusivo para recepción y administración.</p>
            <a class="btn" href="php/login.php?volver=verificar.php">Iniciar sesión</a>
          </div>
        </article>
      <?php elseif (!$autorizado): ?>
        <article class="card">
          <div class="card-cuerpo">
            <h2>Acceso restringido</h2>
            <p>Tu cuenta no tiene permiso para verificar reservaciones.</p>
          </div>
        </article>
      <?php else: ?>
        <article class="card">
          <div class="card-cuerpo">
            <form id="verificar-form" class="campo">
              <label for="verificar-token">Token del código QR</label>
              <input id="verificar-token" name="token" type="text" inputmode="text"
                     autocomplete="off" maxlength="48" pattern="[a-f0-9]{48}" required
                     aria-describedby="ayuda-verificar-token">
              <small id="ayuda-verificar-token">Escanea el código QR o pega aquí su token.</small>
              <input id="verificar-csrf" type="hidden" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn" type="submit">Consultar reservación</button>
            </form>
          </div>
        </article>
        <div class="card verif-resultado" id="verificar-resultado" aria-live="polite">
          <div class="card-cuerpo">
            <p class="card-desc">Aquí aparecerá la información al consultar un código QR.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <footer class="footer">
    <div class="contenedor">
      <span>Rutas de Encanto • Turismo responsable en Hidalgo</span>
      <div class="footer-links">
        <span>© 2026 Rutas de Encanto</span>
        <a href="aviso-privacidad.html">Aviso de privacidad</a>
      </div>
    </div>
  </footer>

  <script src="js/main.js"></script>
  <script src="js/accesibilidad.js"></script>
  <script src="js/sesion.js" data-base=""></script>
  <script src="js/verificar-qr.js"></script>
</body>
</html>