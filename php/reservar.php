<?php
// Recibe la reservación (POST) y valida TODO en el servidor.
// Las validaciones del navegador se pueden saltar; estas no.
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';
require __DIR__ . '/reglas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

requerir_permiso_json('reservar');       // 401 si no hay sesión, 403 si el rol no puede
$usuario = usuario_actual();

$hotelRaw = $_POST['hotel_id'] ?? '';
$llegadaRaw = $_POST['llegada'] ?? '';
$salidaRaw = $_POST['salida'] ?? '';
$huespedesRaw = $_POST['huespedes'] ?? '';
$telefonoRaw = $_POST['telefono'] ?? '';
$hotel_id = is_string($hotelRaw) ? entero_en_rango($hotelRaw, 1, PHP_INT_MAX) : null;
$llegada = is_string($llegadaRaw) ? $llegadaRaw : '';
$salida = is_string($salidaRaw) ? $salidaRaw : '';
$huespedes = validar_huespedes($huespedesRaw)
    ? entero_en_rango($huespedesRaw, 1, MAX_HUESPEDES)
    : null;
$telefono = is_string($telefonoRaw) ? $telefonoRaw : '';

$validacionFechas = validar_fechas($llegada, $salida);
$errores = $validacionFechas['errores'];

if ($huespedes === null) {
    $errores['huespedes'] = 'El número de huéspedes debe estar entre 1 y ' . MAX_HUESPEDES . '.';
}
if (!preg_match('/^\d{10}$/', $telefono)) {
    $errores['telefono'] = 'El teléfono debe contener exactamente 10 dígitos, sin espacios ni guiones.';
}
if ($hotel_id === null) {
    $errores['hotel_id'] = 'Hospedaje no válido.';
} else {
    $stmt = $pdo->prepare(
        'SELECT h.id, h.nombre, p.nombre AS pueblo
         FROM hoteles h
         INNER JOIN pueblos p ON p.id = h.pueblo_id
         WHERE h.id = ?'
    );
    $stmt->execute([$hotel_id]);
    $hotel = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$hotel) {
        $errores['hotel_id'] = 'El hospedaje no existe.';
    }
}

if ($errores) {
    responder(422, ['ok' => false, 'errores' => $errores]);
}

$calculo = calcular_hospedaje($pdo, $hotel_id, $validacionFechas['noches'], $huespedes);

$pdo->beginTransaction();
try {
    // El nombre y el usuario salen de la SESIÓN, nunca del formulario.
    $stmt = $pdo->prepare(
        'INSERT INTO reservaciones (usuario_id, hotel_id, fecha_entrada, fecha_salida, huespedes, telefono, total)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $usuario['id'],
        $hotel_id,
        $llegada,
        $salida,
        $huespedes,
        $telefono,
        $calculo['hospedaje'],
    ]);
    $reservacionId = (int) $pdo->lastInsertId();
    $token = bin2hex(random_bytes(24));

    $stmt = $pdo->prepare(
        'INSERT INTO checkin_tokens (reservacion_id, token, expira_en, usado)
         VALUES (?, ?, ?, 0)'
    );
    $stmt->execute([$reservacionId, $token, $salida . ' 23:59:59']);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}

responder(201, [
    'ok' => true,
    'reservacion_id' => $reservacionId,
    'nombre' => $usuario['nombre'],
    'hotel' => $hotel['nombre'],
    'pueblo' => $hotel['pueblo'],
    'noches' => $validacionFechas['noches'],
    'total' => $calculo['hospedaje'],
    'token' => $token,
]);
