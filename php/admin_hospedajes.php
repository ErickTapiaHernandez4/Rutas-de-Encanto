<?php
// Panel de administrador: agregar, editar, ocultar y borrar hospedajes (tabla "hoteles").
// Solo entra el rol admin. Antes importa database/migracion_catalogo.sql
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';
require __DIR__ . '/admin_comun.php';
requerir_permiso('*');

const CARPETA_HOTEL = 'img/hospedaje';
// Ojo: los hoteles 1 a 6 conservan su id (el sitio los usa como data-hotel-id).

// Claves de servicios (php/hoteles.php las devuelve en "servicios")
$SERVICIOS = [
    'desayuno' => '🍳 Desayuno incluido', 'pet-friendly' => '🐾 Pet-friendly', 'alberca' => '🏊 Alberca',
    'centro' => '🏛️ Centro histórico', 'wifi' => '📶 Wi-Fi', 'estacionamiento' => '🅿️ Estacionamiento',
    'chimenea' => '🔥 Chimenea', 'jacuzzi' => '🛁 Jacuzzi', 'restaurante' => '🍽️ Restaurante',
    'accesible' => '♿ Accesible',
];

$errores = [];
$form = null;
$pueblos = adm_pueblos($pdo);

/* ===================== Acciones (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validar($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Token CSRF inválido. Recarga la página.');
    }
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($accion === 'alternar' && $id) {
        $pdo->prepare('UPDATE hoteles SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        adm_aviso('ok', 'Se cambió la visibilidad del hospedaje.');
        adm_ir('admin_hospedajes.php');
    }

    if ($accion === 'borrar' && $id) {
        // Un hotel con reservaciones NO se borra: se desactiva
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM reservaciones WHERE hotel_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $pdo->prepare('UPDATE hoteles SET activo = 0 WHERE id = ?')->execute([$id]);
            adm_aviso('ok', 'Este hospedaje tiene reservaciones, así que se desactivó en lugar de borrarse.');
            adm_ir('admin_hospedajes.php');
        }
        $stmt = $pdo->prepare('SELECT foto FROM hoteles WHERE id = ?');
        $stmt->execute([$id]);
        $foto = $stmt->fetchColumn();
        try {
            $pdo->prepare('DELETE FROM hoteles WHERE id = ?')->execute([$id]);
            subida_borrar($foto ?: null, CARPETA_HOTEL);
            adm_aviso('ok', 'Hospedaje eliminado.');
        } catch (PDOException $e) {
            $pdo->prepare('UPDATE hoteles SET activo = 0 WHERE id = ?')->execute([$id]);
            adm_aviso('ok', 'El hospedaje está en uso, así que se desactivó en lugar de borrarse.');
        }
        adm_ir('admin_hospedajes.php');
    }

    if ($accion === 'guardar') {
        $form = [
            'id' => $id,
            'nombre' => adm_texto('nombre', 120, $errores, 'El nombre', true),
            'pueblo_id' => (int) ($_POST['pueblo_id'] ?? 0),
            'precio_noche' => trim((string) ($_POST['precio_noche'] ?? '')),
            'descripcion' => adm_texto('descripcion', 1000, $errores, 'La descripción'),
            'direccion' => adm_texto('direccion', 200, $errores, 'La dirección'),
            'telefono' => adm_telefono('telefono', $errores, 'El teléfono'),
            'servicios' => adm_casillas('servicios', $SERVICIOS),
            'orden' => (int) ($_POST['orden'] ?? 0),
            'activo' => isset($_POST['activo']) ? 1 : 0,
            'foto' => null,
        ];
        $puebloNuevo = adm_texto('pueblo_nuevo', 80, $errores, 'El pueblo nuevo');

        if (!$puebloNuevo && !isset($pueblos[$form['pueblo_id']])) $errores[] = 'Elige el pueblo.';
        if (!is_numeric($form['precio_noche']) || $form['precio_noche'] <= 0) {
            $errores[] = 'Escribe el precio por noche (mayor a 0).';
        }

        $fotoAnterior = null;
        if ($id) {
            $stmt = $pdo->prepare('SELECT foto FROM hoteles WHERE id = ?');
            $stmt->execute([$id]);
            $fotoAnterior = $stmt->fetchColumn();
            if ($fotoAnterior === false) $errores[] = 'Ese hospedaje ya no existe.';
        }

        $fotoNueva = $errores ? null : subida_foto($_FILES['foto'] ?? null, CARPETA_HOTEL, $errores);

        if ($errores) {
            subida_borrar($fotoNueva, CARPETA_HOTEL);
            $form['foto'] = $fotoAnterior ?: null;
        } else {
            $form['foto'] = $fotoNueva ?: (isset($_POST['quitar_foto']) ? null : ($fotoAnterior ?: null));

            // Si escribió un pueblo que no estaba en la lista, se agrega a la tabla pueblos
            if ($puebloNuevo) {
                $stmt = $pdo->prepare('SELECT id FROM pueblos WHERE nombre = ?');
                $stmt->execute([$puebloNuevo]);
                $form['pueblo_id'] = (int) $stmt->fetchColumn();
                if (!$form['pueblo_id']) {
                    $pdo->prepare('INSERT INTO pueblos (nombre) VALUES (?)')->execute([$puebloNuevo]);
                    $form['pueblo_id'] = (int) $pdo->lastInsertId();
                }
            }

            $campos = ['pueblo_id', 'nombre', 'precio_noche', 'descripcion', 'foto', 'direccion',
                       'telefono', 'servicios', 'activo', 'orden'];
            $valores = array_map(fn($c) => $form[$c], $campos);
            if ($id) {
                $pdo->prepare('UPDATE hoteles SET ' . implode(' = ?, ', $campos) . ' = ? WHERE id = ?')
                    ->execute([...$valores, $id]);
            } else {
                $pdo->prepare('INSERT INTO hoteles (' . implode(', ', $campos) . ') VALUES ('
                              . implode(', ', array_fill(0, count($campos), '?')) . ')')
                    ->execute($valores);
                $id = (int) $pdo->lastInsertId();
            }
            if ($fotoAnterior && $fotoAnterior !== $form['foto']) subida_borrar($fotoAnterior, CARPETA_HOTEL);

            adm_aviso('ok', 'Hospedaje guardado.');
            adm_ir('admin_hospedajes.php?editar=' . $id);
        }
    }
}

/* ===================== Cargar datos (GET) ===================== */
if ($form === null && isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM hoteles WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $form = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
if ($form === null && isset($_GET['nuevo'])) {
    $form = ['id' => 0, 'activo' => 1, 'orden' => 0];
}

$lista = $pdo->query('SELECT h.id, h.nombre, h.precio_noche, h.foto, h.activo, p.nombre AS pueblo
                      FROM hoteles h LEFT JOIN pueblos p ON p.id = h.pueblo_id
                      ORDER BY h.orden, h.nombre')->fetchAll(PDO::FETCH_ASSOC);
$marcados = $form ? array_filter(explode(',', (string) ($form['servicios'] ?? ''))) : [];
$aviso = adm_tomar_aviso();
$csrf = csrf_token();
$v = fn(string $c) => adm_h($form[$c] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar hospedajes | Rutas de Encanto</title>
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
        <h1>Hospedajes</h1>
        <p>Agrega los hoteles y cabañas con su foto, precio y servicios.</p>
        <div class="adorno"></div>
      </div>
      <?php adm_pestanas('admin_hospedajes.php'); ?>

      <?php if ($aviso): ?>
        <p class="auth-aviso <?= adm_h($aviso['tipo']) ?>" role="status"><?= adm_h($aviso['texto']) ?></p>
      <?php endif; ?>
      <?php if ($errores): ?>
        <div class="auth-aviso error" role="alert"><ul><?php foreach ($errores as $e): ?><li><?= adm_h($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <?php if ($form): ?>
      <section class="card adm-form">
        <div class="card-cuerpo">
          <h2><?= empty($form['id']) ? 'Nuevo hospedaje' : 'Editar: ' . $v('nombre') ?></h2>
          <form method="post" enctype="multipart/form-data" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">

            <h3 class="adm-sub">Datos</h3>
            <div class="form-grid">
              <div class="campo"><label for="nombre">Nombre *</label>
                <input id="nombre" name="nombre" maxlength="120" value="<?= $v('nombre') ?>" required></div>
              <div class="campo"><label for="precio_noche">Precio por noche *</label>
                <input id="precio_noche" name="precio_noche" inputmode="decimal" data-validacion="precio" value="<?= $v('precio_noche') ?>" required></div>
              <div class="campo"><label for="pueblo_id">Pueblo *</label>
                <select id="pueblo_id" name="pueblo_id" data-validacion="pueblo">
                  <option value="">— Elige —</option>
                  <?php foreach ($pueblos as $pid => $pnombre): ?>
                    <option value="<?= (int) $pid ?>" <?= (int) ($form['pueblo_id'] ?? 0) === (int) $pid ? 'selected' : '' ?>><?= adm_h($pnombre) ?></option>
                  <?php endforeach; ?>
                </select></div>
              <div class="campo"><label for="pueblo_nuevo">¿No está? Escribe el pueblo</label>
                <input id="pueblo_nuevo" name="pueblo_nuevo" maxlength="80" placeholder="Ej. Acaxochitlán"></div>
              <div class="campo adm-ancho"><label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" maxlength="1000" data-validacion="descripcion"><?= $v('descripcion') ?></textarea></div>
              <div class="campo"><label for="direccion">Dirección</label>
                <input id="direccion" name="direccion" maxlength="200" value="<?= $v('direccion') ?>"></div>
              <div class="campo"><label for="telefono">Teléfono</label>
                <input id="telefono" name="telefono" type="tel" inputmode="numeric" maxlength="10" placeholder="7710000000" data-validacion="telefono" value="<?= $v('telefono') ?>"></div>
            </div>

            <h3 class="adm-sub">Foto</h3>
            <div class="adm-foto">
              <?php if (!empty($form['foto'])): ?>
                <img src="../<?= $v('foto') ?>" alt="Foto actual">
                <label><input type="checkbox" name="quitar_foto"> Quitar foto</label>
              <?php endif; ?>
              <div class="campo"><label for="foto"><?= empty($form['foto']) ? 'Subir foto' : 'Cambiar foto' ?></label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" data-validacion="fotos" data-max-files="1">
                <small class="ayuda">JPG, PNG o WebP, máximo 2 MB.</small></div>
            </div>

            <h3 class="adm-sub">Servicios</h3>
            <div class="adm-casillas">
              <?php foreach ($SERVICIOS as $clave => $texto): ?>
                <label><input type="checkbox" name="servicios[]" value="<?= $clave ?>" <?= in_array($clave, $marcados, true) ? 'checked' : '' ?>> <?= $texto ?></label>
              <?php endforeach; ?>
            </div>

            <h3 class="adm-sub">Publicación</h3>
            <div class="form-grid">
              <div class="campo"><label for="orden">Orden</label>
                <input id="orden" name="orden" type="number" value="<?= (int) ($form['orden'] ?? 0) ?>">
                <small class="ayuda">Menor número = aparece primero.</small></div>
              <label class="adm-check"><input type="checkbox" name="activo" <?= !empty($form['activo']) ? 'checked' : '' ?>> Mostrar en la página</label>
            </div>

            <div class="adm-acciones">
              <button class="btn" type="submit">Guardar hospedaje</button>
              <a class="btn-secundario" href="admin_hospedajes.php">Cancelar</a>
            </div>
          </form>
        </div>
      </section>
      <?php endif; ?>

      <section class="card">
        <div class="card-cuerpo">
          <div class="adm-cabecera">
            <h2>Hospedajes (<?= count($lista) ?>)</h2>
            <a class="btn" href="admin_hospedajes.php?nuevo=1">+ Agregar hospedaje</a>
          </div>
          <?php if (!$lista): ?>
            <p class="card-desc">Todavía no hay hospedajes.</p>
          <?php else: ?>
            <ul class="adm-lista">
              <?php foreach ($lista as $h): ?>
                <li class="<?= $h['activo'] ? '' : 'adm-oculto' ?>">
                  <?php if ($h['foto']): ?><img src="../<?= adm_h($h['foto']) ?>" alt=""><?php else: ?><span class="adm-sin-foto">🛏️</span><?php endif; ?>
                  <div><strong><?= adm_h($h['nombre']) ?></strong>
                    <small><?= adm_h($h['pueblo'] ?? 'Sin pueblo') ?> · $<?= number_format((float) $h['precio_noche'], 0) ?>/noche · <?= $h['activo'] ? 'Visible' : 'Oculto' ?></small></div>
                  <div class="adm-botones">
                    <a class="btn-secundario btn-sm" href="admin_hospedajes.php?editar=<?= (int) $h['id'] ?>">Editar</a>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
                      <input type="hidden" name="accion" value="alternar">
                      <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                      <button class="btn-secundario btn-sm" type="submit"><?= $h['activo'] ? 'Ocultar' : 'Mostrar' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('¿Borrar este hospedaje? Si tiene reservaciones solo se desactiva.');">
                      <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
                      <input type="hidden" name="accion" value="borrar">
                      <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                      <button class="btn-sm adm-borrar" type="submit">Borrar</button>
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
