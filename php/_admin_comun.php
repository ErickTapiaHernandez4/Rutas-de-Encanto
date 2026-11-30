<?php
// Funciones que comparten admin_restaurantes.php y admin_hospedajes.php.
// Se incluye DESPUÉS de auth.php y conexion.php.

/** Escapa texto para imprimirlo en HTML. */
function adm_h($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Lee un campo de texto del formulario, lo recorta y valida su largo. */
function adm_texto(string $campo, int $max, array &$errores, string $etiqueta, bool $obligatorio = false): ?string {
    $valor = isset($_POST[$campo]) && is_string($_POST[$campo]) ? trim($_POST[$campo]) : '';
    if ($valor === '') {
        if ($obligatorio) $errores[] = "$etiqueta es obligatorio.";
        return null;
    }
    if (mb_strlen($valor, 'UTF-8') > $max) {
        $errores[] = "$etiqueta debe tener máximo $max caracteres.";
    }
    return $valor;
}

/** Valida que un enlace empiece con http:// o https:// */
function adm_url(string $campo, array &$errores, string $etiqueta): ?string {
    $url = adm_texto($campo, 200, $errores, $etiqueta);
    if ($url !== null && !preg_match('#\Ahttps?://#i', $url)) {
        $errores[] = "$etiqueta debe empezar con https://";
    }
    return $url;
}

/** Devuelve solo las opciones marcadas que existen en la lista permitida, separadas por coma. */
function adm_casillas(string $campo, array $permitidas): ?string {
    $marcadas = isset($_POST[$campo]) && is_array($_POST[$campo]) ? $_POST[$campo] : [];
    $marcadas = array_values(array_intersect(array_keys($permitidas), $marcadas));
    return $marcadas ? implode(',', $marcadas) : null;
}

/**
 * Guarda una foto subida y devuelve su ruta (ej. img/restaurantes/rest-abc123.jpg).
 * Devuelve null si no se subió nada. Agrega un error si el archivo no es válido.
 * $archivo es un elemento de $_FILES (o uno de varios cuando el input es "multiple").
 */
function adm_subir_foto(?array $archivo, string $carpeta, string $prefijo, array &$errores): ?string {
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;

    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE
        || $archivo['size'] > 5 * 1024 * 1024) {
        $errores[] = 'Cada foto debe pesar máximo 5 MB.';
        return null;
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        $errores[] = 'No se pudo subir la foto. Intenta de nuevo.';
        return null;
    }

    // Revisa el contenido real del archivo, no solo su nombre
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    if (!isset($tipos[$mime])) {
        $errores[] = 'La foto debe ser JPG, PNG o WEBP.';
        return null;
    }

    $destino = dirname(__DIR__) . '/' . $carpeta;
    if (!is_dir($destino) && !mkdir($destino, 0775, true)) {
        $errores[] = "No existe la carpeta $carpeta.";
        return null;
    }
    $nombre = $prefijo . '-' . bin2hex(random_bytes(6)) . '.' . $tipos[$mime];
    if (!move_uploaded_file($archivo['tmp_name'], "$destino/$nombre")) {
        $errores[] = 'No se pudo guardar la foto en el servidor.';
        return null;
    }
    return "$carpeta/$nombre";
}

/** Convierte $_FILES['x'] de un input "multiple" en una lista de archivos. */
function adm_archivos_multiples(string $campo): array {
    if (empty($_FILES[$campo]) || !is_array($_FILES[$campo]['name'])) return [];
    $lista = [];
    foreach ($_FILES[$campo]['name'] as $i => $nombre) {
        $lista[] = [
            'name' => $nombre,
            'tmp_name' => $_FILES[$campo]['tmp_name'][$i],
            'error' => $_FILES[$campo]['error'][$i],
            'size' => $_FILES[$campo]['size'][$i],
        ];
    }
    return $lista;
}

/** Borra del disco una foto subida desde el panel (solo dentro de su carpeta). */
function adm_borrar_foto(?string $ruta, string $carpeta): void {
    if (!$ruta || strpos($ruta, "$carpeta/") !== 0 || strpos($ruta, '..') !== false) return;
    $archivo = dirname(__DIR__) . '/' . $ruta;
    if (is_file($archivo)) @unlink($archivo);
}

/** Guarda un mensaje para mostrarlo después de redirigir. */
function adm_aviso(string $tipo, string $texto): void {
    $_SESSION['adm_aviso'] = ['tipo' => $tipo, 'texto' => $texto];
}

function adm_tomar_aviso(): ?array {
    $aviso = $_SESSION['adm_aviso'] ?? null;
    unset($_SESSION['adm_aviso']);
    return $aviso;
}

/** Redirige (así recargar la página no vuelve a enviar el formulario). */
function adm_ir(string $url): void {
    header('Location: ' . $url);
    exit;
}

/** Lista de pueblos de la tabla "pueblos" de tu compañera: [id => nombre]. */
function adm_pueblos(PDO $pdo): array {
    try {
        return $pdo->query('SELECT id, nombre FROM pueblos ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $e) {
        return [];
    }
}

/** Pestañas para pasar de un panel a otro. */
function adm_pestanas(string $actual): void {
    $paginas = [
        'admin_restaurantes.php' => '🍽️ Restaurantes',
        'admin_hospedajes.php' => '🛏️ Hospedajes',
    ];
    echo '<nav class="adm-pestanas" aria-label="Secciones de administración">';
    foreach ($paginas as $url => $texto) {
        $activa = $url === $actual ? ' aria-current="page"' : '';
        echo '<a href="' . $url . '"' . $activa . '>' . $texto . '</a>';
    }
    echo '</nav>';
}