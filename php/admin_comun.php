<?php
// Funciones que comparten los paneles de administrador
// (admin_guias.php, admin_restaurantes.php, admin_hospedajes.php y admin_recepcion.php).
// Se incluye DESPUÉS de auth.php y conexion.php. No es una página.
require_once __DIR__ . '/subida.php';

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

/** Teléfono: se guardan solo los 10 dígitos (igual que la validación del sitio). */
function adm_telefono(string $campo, array &$errores, string $etiqueta): ?string {
    $valor = adm_texto($campo, 20, $errores, $etiqueta);
    if ($valor === null) return null;
    $digitos = preg_replace('/\D/', '', $valor);
    if (strlen($digitos) !== 10) {
        $errores[] = "$etiqueta debe tener exactamente 10 dígitos.";
    }
    return $digitos;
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

/** Lista de pueblos: [id => nombre]. */
function adm_pueblos(PDO $pdo): array {
    try {
        return $pdo->query('SELECT id, nombre FROM pueblos ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $e) {
        return [];
    }
}

/** Pestañas del panel. La entrada principal es admin_guias.php. */
function adm_pestanas(string $actual): void {
    $paginas = [
        'admin_guias.php' => '🧭 Guías',
        'admin_restaurantes.php' => '🍽️ Restaurantes',
        'admin_hospedajes.php' => '🛏️ Hospedajes',
        'admin_recepcion.php' => '🔑 Recepción',
    ];
    echo '<nav class="adm-pestanas" aria-label="Secciones de administración">';
    foreach ($paginas as $url => $texto) {
        $activa = $url === $actual ? ' aria-current="page"' : '';
        echo '<a href="' . $url . '"' . $activa . '>' . $texto . '</a>';
    }
    echo '</nav>';
}