<?php
// Panel de administrador: agregar, editar, ocultar y borrar restaurantes.
// Solo entra el rol admin (usa el login de php/login.php).
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';
require __DIR__ . '/_admin_comun.php';
requerir_permiso('*');

const CARPETA_REST = 'img/restaurantes';

// Mismas claves que js/restaurantes.js
$CARACTERISTICAS = [
    'wifi' => '📶 Wi-Fi', 'estacionamiento' => '🅿️ Estacionamiento', 'pet-friendly' => '🐾 Pet-friendly',
    'terraza' => '🌳 Terraza', 'accesible' => '♿ Accesible', 'tarjeta' => '💳 Acepta tarjeta',
    'vegetariano' => '🥗 Opción vegetariana', 'para-llevar' => '🥡 Para llevar', 'familiar' => '👨‍👩‍👧 Familiar',
    'musica' => '🎶 Música en vivo', 'reservaciones' => '📅 Reservaciones',
];

$errores = [];
$form = null;          // datos del restaurante que se está editando
$menuForm = [];        // platillos
$fotosMenu = [];       // fotos del menú ya guardadas

/* ===================== Acciones (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validar($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Token CSRF inválido. Recarga la página.');
    }
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    /* ----- Mostrar / ocultar ----- */
    if ($accion === 'alternar' && $id) {
        $pdo->prepare('UPDATE restaurantes SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        adm_aviso('ok', 'Se cambió la visibilidad del restaurante.');
        adm_ir('admin_restaurantes.php');
    }

    /* ----- Borrar ----- */
    if ($accion === 'borrar' && $id) {
        $stmt = $pdo->prepare('SELECT foto FROM restaurantes WHERE id = ?');
        $stmt->execute([$id]);
        $foto = $stmt->fetchColumn();
        $stmt = $pdo->prepare('SELECT foto FROM restaurante_menu_fotos WHERE restaurante_id = ?');
        $stmt->execute([$id]);
        $fotosBorrar = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $pdo->prepare('DELETE FROM restaurantes WHERE id = ?')->execute([$id]); // el menú se borra solo (CASCADE)
        adm_borrar_foto($foto ?: null, CARPETA_REST);
        foreach ($fotosBorrar as $f) adm_borrar_foto($f, CARPETA_REST);
        adm_aviso('ok', 'Restaurante eliminado.');
        adm_ir('admin_restaurantes.php');
    }

    /* ----- Guardar (nuevo o editar) ----- */
    if ($accion === 'guardar') {
        $form = [
            'id' => $id,
            'nombre' => adm_texto('nombre', 120, $errores, 'El nombre', true),
            'pueblo' => adm_texto('pueblo', 80, $errores, 'El pueblo', true),
            'descripcion' => adm_texto('descripcion', 1000, $errores, 'La descripción'),
            'direccion' => adm_texto('direccion', 200, $errores, 'La dirección'),
            'horario' => adm_texto('horario', 120, $errores, 'El horario'),
            'telefono' => adm_texto('telefono', 20, $errores, 'El teléfono'),
            'whatsapp' => adm_texto('whatsapp', 15, $errores, 'El WhatsApp'),
            'correo' => adm_texto('correo', 150, $errores, 'El correo'),
            'facebook' => adm_url('facebook', $errores, 'Facebook'),
            'instagram' => adm_url('instagram', $errores, 'Instagram'),
            'caracteristicas' => adm_casillas('caracteristicas', $CARACTERISTICAS),
            'orden' => (int) ($_POST['orden'] ?? 0),
            'activo' => isset($_POST['activo']) ? 1 : 0,
            'foto' => null,
        ];
        if ($form['whatsapp'] !== null) $form['whatsapp'] = preg_replace('/\D/', '', $form['whatsapp']);
        if ($form['correo'] !== null && !filter_var($form['correo'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Escribe un correo válido.';
        }

        // Platillos del menú
        $secciones = $_POST['menu_seccion'] ?? [];
        foreach (($_POST['menu_platillo'] ?? []) as $i => $platillo) {
            $platillo = is_string($platillo) ? trim($platillo) : '';
            if ($platillo === '') continue;
            $precio = trim((string) ($_POST['menu_precio'][$i] ?? ''));
            $fila = [
                'seccion' => trim((string) ($secciones[$i] ?? '')) ?: 'Platillos',
                'platillo' => mb_substr($platillo, 0, 120, 'UTF-8'),
                'descripcion' => mb_substr(trim((string) ($_POST['menu_descripcion'][$i] ?? '')), 0, 255, 'UTF-8') ?: null,
                'precio' => $precio === '' ? null : $precio,
            ];
            $fila['seccion'] = mb_substr($fila['seccion'], 0, 60, 'UTF-8');
            if ($fila['precio'] !== null && (!is_numeric($fila['precio']) || $fila['precio'] < 0)) {
                $errores[] = "El precio de “{$fila['platillo']}” no es válido.";
            }
            $menuForm[] = $fila;
        }

        // Foto actual (si se está editando)
        $fotoAnterior = null;
        if ($id) {
            $stmt = $pdo->prepare('SELECT foto FROM restaurantes WHERE id = ?');
            $stmt->execute([$id]);
            $fotoAnterior = $stmt->fetchColumn();
            if ($fotoAnterior === false) $errores[] = 'Ese restaurante ya no existe.';
        }

        // Fotos nuevas (solo si no hay errores en los datos)
        $fotoNueva = null;
        $menuNuevas = [];
        if (!$errores) {
            $fotoNueva = adm_subir_foto($_FILES['foto'] ?? null, CARPETA_REST, 'rest', $errores);
            foreach (adm_archivos_multiples('menu_fotos') as $archivo) {
                $ruta = adm_subir_foto($archivo, CARPETA_REST, 'menu', $errores);
                if ($ruta) $menuNuevas[] = $ruta;
            }
        }

        if ($errores) {
            // Si algo falló, no dejes fotos sueltas en la carpeta
            adm_borrar_foto($fotoNueva, CARPETA_REST);
            foreach ($menuNuevas as $f) adm_borrar_foto($f, CARPETA_REST);
            $form['foto'] = $fotoAnterior ?: null;
        } else {
            $quitarFoto = isset($_POST['quitar_foto']);
            $form['foto'] = $fotoNueva ?: ($quitarFoto ? null : ($fotoAnterior ?: null));
            $quitarMenu = array_map('intval', (array) ($_POST['quitar_menu_foto'] ?? []));

            $pdo->beginTransaction();
            $campos = ['nombre', 'pueblo', 'descripcion', 'foto', 'direccion', 'horario', 'telefono', 'whatsapp',
                       'correo', 'facebook', 'instagram', 'caracteristicas', 'activo', 'orden'];
            $valores = array_map(fn($c) => $form[$c], $campos);
            if ($id) {
                $sql = 'UPDATE restaurantes SET ' . implode(' = ?, ', $campos) . ' = ? WHERE id = ?';
                $pdo->prepare($sql)->execute([...$valores, $id]);
            } else {
                $sql = 'INSERT INTO restaurantes (' . implode(', ', $campos) . ') VALUES ('
                     . implode(', ', array_fill(0, count($campos), '?')) . ')';
                $pdo->prepare($sql)->execute($valores);
                $id = (int) $pdo->lastInsertId();
            }

            // El menú se reemplaza completo
            $pdo->prepare('DELETE FROM restaurante_menu WHERE restaurante_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO restaurante_menu (restaurante_id, seccion, platillo, descripcion, precio, orden)
                                  VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($menuForm as $n => $p) {
                $ins->execute([$id, $p['seccion'], $p['platillo'], $p['descripcion'], $p['precio'], $n + 1]);
            }

            // Fotos del menú: quitar las marcadas y agregar las nuevas
            $borrarDespues = [];
            if ($quitarMenu) {
                $marcas = implode(',', array_fill(0, count($quitarMenu), '?'));
                $stmt = $pdo->prepare("SELECT foto FROM restaurante_menu_fotos WHERE restaurante_id = ? AND id IN ($marcas)");
                $stmt->execute([$id, ...$quitarMenu]);
                $borrarDespues = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $pdo->prepare("DELETE FROM restaurante_menu_fotos WHERE restaurante_id = ? AND id IN ($marcas)")
                    ->execute([$id, ...$quitarMenu]);
            }
            $ins = $pdo->prepare('INSERT INTO restaurante_menu_fotos (restaurante_id, foto, orden) VALUES (?, ?, ?)');
            foreach ($menuNuevas as $n => $ruta) $ins->execute([$id, $ruta, 100 + $n]);
            $pdo->commit();

            // Ya guardado: borra del disco las fotos que se reemplazaron o quitaron
            if ($fotoAnterior && $fotoAnterior !== $form['foto']) adm_borrar_foto($fotoAnterior, CARPETA_REST);
            foreach ($borrarDespues as $f) adm_borrar_foto($f, CARPETA_REST);

            adm_aviso('ok', 'Restaurante guardado.');
            adm_ir('admin_restaurantes.php?editar=' . $id);
        }
    }
}

/* ===================== Cargar datos (GET) ===================== */
if ($form === null && isset($_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM restaurantes WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $form = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($form) {
        $stmt = $pdo->prepare('SELECT seccion, platillo, descripcion, precio FROM restaurante_menu
                               WHERE restaurante_id = ? ORDER BY orden, id');
        $stmt->execute([$form['id']]);
        $menuForm = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
if ($form === null && isset($_GET['nuevo'])) {
    $form = ['id' => 0, 'activo' => 1, 'orden' => 0];
}
if ($form && !empty($form['id'])) {
    $stmt = $pdo->prepare('SELECT id, foto FROM restaurante_menu_fotos WHERE restaurante_id = ? ORDER BY orden, id');
    $stmt->execute([$form['id']]);
    $fotosMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$lista = $pdo->query('SELECT id, nombre, pueblo, foto, activo FROM restaurantes ORDER BY orden, nombre')
             ->fetchAll(PDO::FETCH_ASSOC);
$pueblos = array_unique(array_merge(array_values(adm_pueblos($pdo)), array_column($lista, 'pueblo')));
sort($pueblos);
$marcadas = $form ? array_filter(explode(',', (string) ($form['caracteristicas'] ?? ''))) : [];
$aviso = adm_tomar_aviso();
$csrf = csrf_token();
$v = fn(string $c) => adm_h($form[$c] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar restaurantes | Rutas de Encanto</title>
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
        <h1>Restaurantes</h1>
        <p>Agrega los restaurantes con su foto, menú, contacto y características.</p>
        <div class="adorno"></div>
      </div>
      <?php adm_pestanas('admin_restaurantes.php'); ?>

      <?php if ($aviso): ?>
        <p class="auth-aviso <?= adm_h($aviso['tipo']) ?>" role="status"><?= adm_h($aviso['texto']) ?></p>
      <?php endif; ?>
      <?php if ($errores): ?>
        <div class="auth-aviso error" role="alert"><ul><?php foreach ($errores as $e): ?><li><?= adm_h($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <?php if ($form): ?>
      <!-- ============ FORMULARIO ============ -->
      <section class="card adm-form">
        <div class="card-cuerpo">
          <h2><?= empty($form['id']) ? 'Nuevo restaurante' : 'Editar: ' . $v('nombre') ?></h2>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">

            <h3 class="adm-sub">Datos</h3>
            <div class="form-grid">
              <div class="campo"><label for="nombre">Nombre *</label>
                <input id="nombre" name="nombre" maxlength="120" value="<?= $v('nombre') ?>" required></div>
              <div class="campo"><label for="pueblo">Pueblo *</label>
                <input id="pueblo" name="pueblo" maxlength="80" list="lista-pueblos" value="<?= $v('pueblo') ?>" required>
                <datalist id="lista-pueblos"><?php foreach ($pueblos as $p): ?><option value="<?= adm_h($p) ?>"><?php endforeach; ?></datalist></div>
              <div class="campo adm-ancho"><label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" maxlength="1000"><?= $v('descripcion') ?></textarea></div>
              <div class="campo"><label for="horario">Horario</label>
                <input id="horario" name="horario" maxlength="120" placeholder="Lunes a domingo · 9:00 – 19:00" value="<?= $v('horario') ?>"></div>
              <div class="campo"><label for="direccion">Dirección</label>
                <input id="direccion" name="direccion" maxlength="200" value="<?= $v('direccion') ?>"></div>
            </div>

            <h3 class="adm-sub">Foto del restaurante</h3>
            <div class="adm-foto">
              <?php if (!empty($form['foto'])): ?>
                <img src="../<?= $v('foto') ?>" alt="Foto actual">
                <label><input type="checkbox" name="quitar_foto"> Quitar foto</label>
              <?php endif; ?>
              <div class="campo"><label for="foto"><?= empty($form['foto']) ? 'Subir foto' : 'Cambiar foto' ?></label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                <small class="ayuda">JPG, PNG o WEBP, máximo 5 MB.</small></div>
            </div>

            <h3 class="adm-sub">Contacto</h3>
            <div class="form-grid">
              <div class="campo"><label for="telefono">Teléfono</label>
                <input id="telefono" name="telefono" maxlength="20" placeholder="771 000 0000" value="<?= $v('telefono') ?>"></div>
              <div class="campo"><label for="whatsapp">WhatsApp</label>
                <input id="whatsapp" name="whatsapp" maxlength="15" placeholder="527710000000" value="<?= $v('whatsapp') ?>">
                <small class="ayuda">Con 52 y lada, solo números.</small></div>
              <div class="campo"><label for="correo">Correo</label>
                <input id="correo" name="correo" type="email" maxlength="150" value="<?= $v('correo') ?>"></div>
              <div class="campo"><label for="facebook">Facebook</label>
                <input id="facebook" name="facebook" type="url" maxlength="200" placeholder="https://facebook.com/..." value="<?= $v('facebook') ?>"></div>
              <div class="campo"><label for="instagram">Instagram</label>
                <input id="instagram" name="instagram" type="url" maxlength="200" placeholder="https://instagram.com/..." value="<?= $v('instagram') ?>"></div>
            </div>

            <h3 class="adm-sub">Características</h3>
            <div class="adm-casillas">
              <?php foreach ($CARACTERISTICAS as $clave => $texto): ?>
                <label><input type="checkbox" name="caracteristicas[]" value="<?= $clave ?>" <?= in_array($clave, $marcadas, true) ? 'checked' : '' ?>> <?= $texto ?></label>
              <?php endforeach; ?>
            </div>

            <h3 class="adm-sub">Menú (platillos y precios)</h3>
            <p class="ayuda">Las filas con el platillo vacío no se guardan. La sección agrupa: Desayunos, Platillos, Bebidas…</p>
            <div class="adm-menu" id="adm-menu">
              <div class="adm-menu-fila adm-menu-titulos" aria-hidden="true"><span>Sección</span><span>Platillo</span><span>Descripción</span><span>Precio</span><span></span></div>
              <?php foreach (array_merge($menuForm, array_fill(0, 2, [])) as $p): ?>
                <div class="adm-menu-fila">
                  <input name="menu_seccion[]" maxlength="60" placeholder="Sección" aria-label="Sección" value="<?= adm_h($p['seccion'] ?? '') ?>">
                  <input name="menu_platillo[]" maxlength="120" placeholder="Platillo" aria-label="Platillo" value="<?= adm_h($p['platillo'] ?? '') ?>">
                  <input name="menu_descripcion[]" maxlength="255" placeholder="Descripción (opcional)" aria-label="Descripción" value="<?= adm_h($p['descripcion'] ?? '') ?>">
                  <input name="menu_precio[]" type="number" min="0" step="0.01" placeholder="$" aria-label="Precio" value="<?= adm_h($p['precio'] ?? '') ?>">
                  <button type="button" class="btn-secundario adm-quitar" aria-label="Quitar platillo">✕</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn-secundario" id="adm-agregar">+ Agregar platillo</button>

            <h3 class="adm-sub">Fotos del menú</h3>
            <?php if ($fotosMenu): ?>
              <div class="adm-galeria">
                <?php foreach ($fotosMenu as $f): ?>
                  <figure><img src="../<?= adm_h($f['foto']) ?>" alt="Foto del menú">
                    <label><input type="checkbox" name="quitar_menu_foto[]" value="<?= (int) $f['id'] ?>"> Quitar</label></figure>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <div class="campo"><label for="menu_fotos">Agregar fotos del menú</label>
              <input id="menu_fotos" name="menu_fotos[]" type="file" multiple accept="image/jpeg,image/png,image/webp">
              <small class="ayuda">Puedes elegir varias a la vez.</small></div>

            <h3 class="adm-sub">Publicación</h3>
            <div class="form-grid">
              <div class="campo"><label for="orden">Orden</label>
                <input id="orden" name="orden" type="number" value="<?= (int) ($form['orden'] ?? 0) ?>">
                <small class="ayuda">Menor número = aparece primero.</small></div>
              <label class="adm-check"><input type="checkbox" name="activo" <?= !empty($form['activo']) ? 'checked' : '' ?>> Mostrar en la página</label>
            </div>

            <div class="adm-acciones">
              <button class="btn" type="submit">Guardar restaurante</button>
              <a class="btn-secundario" href="admin_restaurantes.php">Cancelar</a>
            </div>
          </form>
        </div>
      </section>
      <?php endif; ?>

      <!-- ============ LISTA ============ -->
      <section class="card">
        <div class="card-cuerpo">
          <div class="adm-cabecera">
            <h2>Restaurantes (<?= count($lista) ?>)</h2>
            <a class="btn" href="admin_restaurantes.php?nuevo=1">+ Agregar restaurante</a>
          </div>
          <?php if (!$lista): ?>
            <p class="card-desc">Todavía no hay restaurantes.</p>
          <?php else: ?>
            <ul class="adm-lista">
              <?php foreach ($lista as $r): ?>
                <li class="<?= $r['activo'] ? '' : 'adm-oculto' ?>">
                  <?php if ($r['foto']): ?><img src="../<?= adm_h($r['foto']) ?>" alt=""><?php else: ?><span class="adm-sin-foto">🍽️</span><?php endif; ?>
                  <div><strong><?= adm_h($r['nombre']) ?></strong><small><?= adm_h($r['pueblo']) ?> · <?= $r['activo'] ? 'Visible' : 'Oculto' ?></small></div>
                  <div class="adm-botones">
                    <a class="btn-secundario btn-sm" href="admin_restaurantes.php?editar=<?= (int) $r['id'] ?>">Editar</a>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
                      <input type="hidden" name="accion" value="alternar">
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                      <button class="btn-secundario btn-sm" type="submit"><?= $r['activo'] ? 'Ocultar' : 'Mostrar' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('¿Borrar este restaurante y su menú?');">
                      <input type="hidden" name="csrf_token" value="<?= adm_h($csrf) ?>">
                      <input type="hidden" name="accion" value="borrar">
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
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
  <script>
    // Agregar y quitar filas del menú
    (function () {
      const menu = document.getElementById('adm-menu');
      const agregar = document.getElementById('adm-agregar');
      if (!menu || !agregar) return;
      agregar.addEventListener('click', () => {
        const filas = menu.querySelectorAll('.adm-menu-fila:not(.adm-menu-titulos)');
        const nueva = filas[filas.length - 1].cloneNode(true);
        nueva.querySelectorAll('input').forEach(i => { i.value = ''; });
        menu.appendChild(nueva);
        nueva.querySelector('input').focus();
      });
      menu.addEventListener('click', e => {
        const b = e.target.closest('.adm-quitar');
        if (!b) return;
        const filas = menu.querySelectorAll('.adm-menu-fila:not(.adm-menu-titulos)');
        if (filas.length > 1) b.parentElement.remove();
        else b.parentElement.querySelectorAll('input').forEach(i => { i.value = ''; });
      });
    })();
  </script>
  <script src="../js/main.js"></script>
  <script src="../js/accesibilidad.js"></script>
  <script src="../js/sesion.js" data-base="../"></script>
</body>
</html>