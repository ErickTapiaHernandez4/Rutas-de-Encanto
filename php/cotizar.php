<?php
require __DIR__ . '/conexion.php';
require __DIR__ . '/reglas.php';

function responder_cotizacion(int $codigo, array $datos): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    responder_cotizacion(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

$errores = [];
$hotelId = null;
$puebloId = null;
$tieneHotel = array_key_exists('hotel_id', $_GET);
$tienePueblo = array_key_exists('pueblo_id', $_GET);

if ($tieneHotel === $tienePueblo) {
    $errores['hotel_id'] = 'Indica un hospedaje o un pueblo válido.';
} elseif ($tieneHotel) {
    $hotelId = entero_en_rango($_GET['hotel_id'], 1, PHP_INT_MAX);
    if ($hotelId === null) {
        $errores['hotel_id'] = 'El hospedaje no es válido.';
    }
} else {
    $puebloId = entero_en_rango($_GET['pueblo_id'], 1, PHP_INT_MAX);
    if ($puebloId === null) {
        $errores['pueblo_id'] = 'El pueblo no es válido.';
    }
}

$diasRaw = $_GET['dias'] ?? null;
$dias = validar_dias($diasRaw)
    ? entero_en_rango($diasRaw, MIN_NOCHES + 1, MAX_NOCHES + 1)
    : null;
if ($dias === null) {
    $errores['dias'] = 'Los días deben estar entre ' . (MIN_NOCHES + 1) . ' y ' . (MAX_NOCHES + 1) . '.';
}

$huespedesRaw = $_GET['huespedes'] ?? null;
$huespedes = validar_huespedes($huespedesRaw)
    ? entero_en_rango($huespedesRaw, 1, MAX_HUESPEDES)
    : null;
if ($huespedes === null) {
    $errores['huespedes'] = 'Los huéspedes deben estar entre 1 y ' . MAX_HUESPEDES . '.';
}

$nivel = $_GET['nivel'] ?? null;
if (!validar_nivel($nivel)) {
    $errores['nivel'] = 'El nivel debe ser economico, medio o premium.';
}

$guiaRaw = $_GET['guia'] ?? null;
if (!is_string($guiaRaw) || !in_array($guiaRaw, ['si', 'no'], true)) {
    $errores['guia'] = 'Indica si necesitas guía.';
}

if ($errores) {
    responder_cotizacion(422, ['ok' => false, 'errores' => $errores]);
}

try {
    if ($tienePueblo) {
        $stmt = $pdo->prepare(
            'SELECT h.id, h.pueblo_id, h.nombre, h.precio_noche, p.nombre AS pueblo
             FROM hoteles h
             INNER JOIN pueblos p ON p.id = h.pueblo_id
             WHERE h.pueblo_id = ?
             ORDER BY h.precio_noche ASC, h.id ASC
             LIMIT 1'
        );
        $stmt->execute([$puebloId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT h.id, h.pueblo_id, h.nombre, h.precio_noche, p.nombre AS pueblo
             FROM hoteles h
             INNER JOIN pueblos p ON p.id = h.pueblo_id
             WHERE h.id = ?
             LIMIT 1'
        );
        $stmt->execute([$hotelId]);
    }
    $hotel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hotel) {
        responder_cotizacion(422, [
            'ok' => false,
            'errores' => [$tienePueblo ? 'pueblo_id' : 'hotel_id' => 'No hay un hospedaje disponible para esta selección.'],
        ]);
    }

    $viaje = calcular_viaje(
        $pdo,
        (int) $hotel['id'],
        $dias,
        $huespedes,
        $nivel,
        $guiaRaw === 'si'
    );
    $hotelSugerido = $viaje['hotel_sugerido'];

    responder_cotizacion(200, [
        'ok' => true,
        'hotel_id' => $hotelSugerido['id'],
        'hotel' => $hotelSugerido['nombre'],
        'pueblo_id' => (int) $hotel['pueblo_id'],
        'pueblo' => $hotelSugerido['pueblo'],
        'dias' => $dias,
        'huespedes' => $huespedes,
    ] + $viaje);
} catch (InvalidArgumentException $error) {
    responder_cotizacion(422, ['ok' => false, 'errores' => ['hotel_id' => $error->getMessage()]]);
} catch (PDOException $error) {
    error_log((string) $error);
    responder_cotizacion(500, ['ok' => false, 'error' => 'No se pudo calcular la cotización.']);
}
