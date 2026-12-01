<?php
// Panel de administrador: cuentas de RECEPCIÓN de los hoteles.
// Cada cuenta queda ligada a un hotel (usuarios.hotel_id) y solo puede
// verificar los QR de las reservaciones de ESE hotel (php/verificar_qr.php).
// Antes importa database/migracion_catalogo.sql (agrega usuarios.hotel_id).
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';
require __DIR__ . '/admin_comun.php';
requerir_permiso('*');

$errores = [];
$form = ['nombre' => '', 'correo' => '', 'hotel_id' => 0];

$hoteles = $pdo->query(
    'SELECT h.id, h.nombre, p.nombre AS pueblo, h.activo
     FROM hoteles h INNER JOIN pueblos p ON p.id = h.pueblo_id
     ORDER BY h.nombre'
)->fetchAll(PDO::FETCH_ASSOC);
$hotelesPorId = array_column($hoteles, null, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validar($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Token CSRF inválido. Recarga la página.');
    }
    $accion = $_POST['accion'] ?? '';

    /* ----- Crear cuenta de recepción ----- */
    if ($accion === 'crear') {
        $form['nombre'] = adm_texto('nombre', 100, $errores, 'El nombre del establecimiento', true) ?? '';
        $form['correo'] = adm_texto('correo', 150, $errores, 'El correo', true) ?? '';
        $form['hotel_id'] = (int) ($_POST['hotel_id'] ?? 0);
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

        if ($form['correo'] !== '' && !filter_var($form['correo'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Escribe un correo válido.';
        }
        // Mismas reglas que php/registro.php
        if (mb_strlen($password, 'UTF-8') < 8 || strlen($password) > 72
            || preg_match('/\p{L}/u', $password) !== 1 || preg_match('/[0-9]/', $password) !== 1) {
            $errores[] = 'La contraseña debe tener al menos 8 caracteres (máximo 72 bytes), con al menos una letra y un número.';
        }
        if (!isset($hotelesPorId[$form['hotel_id']])) {
            $errores[] = 'Elige el hotel al que pertenece la cuenta.';
        }
        if (!$errores) {
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE correo = ?');
            $stmt->execute([$form['correo']]);
            if ($stmt->fetchColumn()) $errores[] = 'Ya existe una cuenta con ese correo.';
        }
        if (!$errores) {
            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nombre, correo, password_hash, rol, hotel_id) VALUES (?, ?, ?, 'recepcion', ?)"
            );
            $stmt->execute([$form['nombre'], $form['correo'], password_hash($password, PASSWORD_DEFAULT), $form['hotel_id']]);
            adm_aviso('ok', 'Cuenta de recepción creada. Entrégale al hotel su correo y contraseña.');
            adm_ir('admin_recepcion.php');
        }
    }

    /* ----- Cambiar el hotel de una cuenta ----- */
    if ($accion === 'cambiar_hotel') {
        $id = (int) ($_POST['id'] ?? 0);
        $hotelId = (int) ($_POST['hotel_id'] ?? 0);
        if (!isset($hotelesPorId[$hotelId])) {
            adm_aviso('error', 'Elige un hotel válido.');
        } else {
            $stmt = $pdo->prepare("UPDATE usuarios SET hotel_id = ? WHERE id = ? AND rol = 'recepcion'");
            $stmt->execute([$hotelId, $id]);
            adm_aviso('ok', 'Se actualizó el hotel de la cuenta.');
        }
        adm_ir('admin_recepcion.php');
    }

    /* ----- Eliminar cuenta (solo de recepción) ----- */
    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND rol = 'recepcion'");
        $stmt->execute([$id]);
        adm_aviso('ok', $stmt->rowCount() ? 'Cuenta de recepción eliminada.' : 'No se encontró esa cuenta.');
        adm_ir('admin_recepcion.php');
    }
}

$cuentas = $pdo->query(
    "SELECT u.id, u.nombre, u.correo, u.hotel_id, u.creado_en, h.nombre AS hotel, p.nombre AS pueblo
     FROM usuarios u
     LEFT JOIN hoteles h ON h.id = u.hotel_id
     LEFT JOIN pueblos p ON p.id = h.pueblo_id
     WHERE u.rol = 'recepcion'
     ORDER BY h.nombre, u.nombre"
)->fetchAll(PDO::FETCH_ASSOC);
$aviso = adm_tomar_aviso();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cuentas de recepción | Rutas de Encanto</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Libre+Caslon+Text:wght@400;700&family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="../css/accesibilidad.css">
  <link rel="stylesheet" href="../css/auth.css">
  <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="auth">
  <?php require __DIR__ . '/_encabezado.php'; ?>
  <main class="seccion">
    <div class="contenedor">
      <div class="titulo-seccion titulo-pagina">
        <span class="pastilla">⚙️ ADMINISTRACIÓN</span>
        <h1>Cuentas de recepción</h1>
        <p>Cada hotel tiene su cuenta para escanear el QR de sus huéspedes. Solo puede verificar reservaciones de su propio hotel.</p>
        <div class="adorno"></div>
      </div>
      <?php adm_pestanas('admin_recepcion.php'); ?>

      <?php if ($aviso): ?>
        <p class="auth-aviso <?= adm_h($aviso['tipo']) ?>" role="status"><?= adm_h($aviso['texto']) ?></p>
      <?php endif; ?>
      <?php if ($errores): ?>
        <div class="auth-aviso error" role="alert"><ul><?php foreach ($errores as $e): ?><li><?= adm_h($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <section class="card adm-form">
        <div class="card-cuerpo">
          <h2>Nueva cuenta de recepción</h2>
          <form method="post" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
            <input type="hidden" name="accion" value="crear">
            <div class="form-grid">
              <div class="campo"><label for="nombre">Nombre del establecimiento *</label>
                <input id="nombre" name="nombre" maxlength="100" placeholder="Ej. Recepción Hotel Mina Vieja" value="<?= adm_h($form['nombre']) ?>" required></div>
              <div class="campo"><label for="hotel_id">Hotel *</label>
                <select id="hotel_id" name="hotel_id" required>
                  <option value="">— Elige —</option>
                  <?php foreach ($hoteles as $h): ?>
                    <option value="<?= (int) $h['id'] ?>" <?= $form['hotel_id'] === (int) $h['id'] ? 'selected' : '' ?>>
                      <?= adm_h($h['nombre'] . ' · ' . $h['pueblo'] . ((int) $h['activo'] ? '' : ' (oculto)')) ?>
                    </option>
                  <?php endforeach; ?>
                </select></div>
              <div class="campo"><label for="correo">Correo *</label>
                <input id="correo" name="correo" type="email" maxlength="150" autocomplete="off" data-validacion="correo" value="<?= adm_h($form['correo']) ?>" required></div>
              <div class="campo"><label for="password">Contraseña *</label>
                <input id="password" name="password" type="password" minlength="8" maxlength="144" autocomplete="new-password" data-validacion="password" required aria-describedby="ayuda-password">
                <small class="ayuda" id="ayuda-password">Mínimo 8 caracteres, con al menos una letra y un número.</small>
                <button class="btn-secundario btn-sm" type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Mostrar contraseña</button></div>
            </div>
            <div class="adm-acciones">
              <button class="btn" type="submit">Crear cuenta de recepción</button>
            </div>
          </form>
        </div>
      </section>

      <section class="card">
        <div class="card-cuerpo">
          <div class="adm-cabecera"><h2>Cuentas de recepción (<?= count($cuentas) ?>)</h2></div>
          <?php if (!$cuentas): ?>
            <p class="card-desc">Todavía no hay cuentas de recepción.</p>
          <?php else: ?>
            <ul class="adm-lista">
              <?php foreach ($cuentas as $c): ?>
                <li>
                  <span class="adm-sin-foto" aria-hidden="true">🔑</span>
                  <div><strong><?= adm_h($c['nombre']) ?></strong>
                    <small><?= adm_h($c['correo']) ?> · <?= $c['hotel'] ? adm_h($c['hotel'] . ', ' . $c['pueblo']) : '⚠️ Sin hotel asignado' ?></small></div>
                  <div class="adm-botones">
                    <form method="post" class="adm-cambiar-hotel">
                      <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
                      <input type="hidden" name="accion" value="cambiar_hotel">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <label class="a11y-oculto" for="hotel-<?= (int) $c['id'] ?>">Hotel de <?= adm_h($c['nombre']) ?></label>
                      <select id="hotel-<?= (int) $c['id'] ?>" name="hotel_id">
                        <?php foreach ($hoteles as $h): ?>
                          <option value="<?= (int) $h['id'] ?>" <?= (int) $c['hotel_id'] === (int) $h['id'] ? 'selected' : '' ?>><?= adm_h($h['nombre']) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button class="btn-secundario btn-sm" type="submit">Cambiar hotel</button>
                    </form>
                    <form method="post" onsubmit="return confirm('¿Eliminar esta cuenta de recepción?');">
                      <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
                      <input type="hidden" name="accion" value="eliminar">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button class="btn-sm adm-borrar" type="submit">Eliminar</button>
                    </form>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </main>
  <script src="../js/validacion-formularios.js"></script>
  <script src="../js/main.js"></script>
  <script src="../js/accesibilidad.js"></script>
  <script src="../js/sesion.js" data-base="../"></script>
</body>
</html>