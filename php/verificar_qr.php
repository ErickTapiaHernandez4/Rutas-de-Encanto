<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';

function cargar_reservacion_qr(PDO $pdo, string $token, bool $bloquear = false): ?array
{
    $sql = 'SELECT ct.id AS token_id, ct.expira_en, ct.usado, ct.usado_en,
                   CASE WHEN ct.expira_en >= NOW() THEN 1 ELSE 0 END AS vigente,
                   r.id AS reservacion_id, r.hotel_id, r.fecha_entrada, r.fecha_salida,
                   r.huespedes, r.telefono, r.total, NULL AS necesidades,
                   h.nombre AS hotel, p.nombre AS pueblo, u.nombre AS huesped,
                   DATEDIFF(r.fecha_salida, r.fecha_entrada) AS noches
            FROM checkin_tokens ct
            INNER JOIN reservaciones r ON r.id = ct.reservacion_id
            INNER JOIN hoteles h ON h.id = r.hotel_id
            INNER JOIN pueblos p ON p.id = h.pueblo_id
            INNER JOIN usuarios u ON u.id = r.usuario_id
            WHERE ct.token = ?
            LIMIT 1';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}

function estado_reservacion_qr(array $fila): string
{
    if ((int) $fila['usado'] === 1 || $fila['usado_en'] !== null) {
        return 'usado';
    }
    return (int) $fila['vigente'] === 1 ? 'valido' : 'invalido';
}

function respuesta_reservacion_qr(array $fila): array
{
    $estado = estado_reservacion_qr($fila);
    if ($estado === 'invalido') {
        return ['ok' => true, 'estado' => 'invalido'];
    }

    return [
        'ok' => true,
        'estado' => $estado,
        'folio' => 'RDE-' . $fila['reservacion_id'],
        'huesped' => $fila['huesped'],
        'hotel' => $fila['hotel'],
        'pueblo' => $fila['pueblo'],
        'fecha_entrada' => $fila['fecha_entrada'],
        'fecha_salida' => $fila['fecha_salida'],
        'noches' => (int) $fila['noches'],
        'huespedes' => (int) $fila['huespedes'],
        'telefono' => $fila['telefono'],
        'necesidades' => $fila['necesidades'],
        'total' => $fila['total'] === null ? null : (float) $fila['total'],
        'fecha_uso' => $fila['usado_en'],
    ];
}

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

requerir_permiso_json('validar_checkin');
$usuario = usuario_actual();
if (!in_array($usuario['rol'], ['recepcion', 'admin'], true)) {
    responder(403, ['ok' => false, 'error' => 'Tu cuenta no puede verificar reservaciones.']);
}

try {
    $hotelAsignado = null;
    if ($usuario['rol'] === 'recepcion') {
        $stmt = $pdo->prepare('SELECT hotel_id FROM usuarios WHERE id = ? AND rol = ? LIMIT 1');
        $stmt->execute([$usuario['id'], 'recepcion']);
        $hotelAsignado = $stmt->fetchColumn();
        if ($hotelAsignado === false || $hotelAsignado === null) {
            responder(403, ['ok' => false, 'error' => 'Tu cuenta no tiene un hotel asignado.']);
        }
        $hotelAsignado = (int) $hotelAsignado;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $token = $_GET['token'] ?? null;
        if (!is_string($token) || preg_match('/\A[a-f0-9]{48}\z/', $token) !== 1) {
            responder(200, ['ok' => true, 'estado' => 'invalido']);
        }
        $fila = cargar_reservacion_qr($pdo, $token);
        if (!$fila) {
            responder(200, ['ok' => true, 'estado' => 'invalido']);
        }
        if ($hotelAsignado !== null && (int) $fila['hotel_id'] !== $hotelAsignado) {
            responder(403, ['ok' => false, 'error' => 'Esta reservación no pertenece a tu hotel.']);
        }
        responder(200, respuesta_reservacion_qr($fila));
    }

    if (!csrf_validar($_POST['csrf_token'] ?? null)) {
        responder(403, ['ok' => false, 'error' => 'La solicitud no pasó la validación de seguridad.']);
    }
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || preg_match('/\A[a-f0-9]{48}\z/', $token) !== 1) {
        responder(409, ['ok' => true, 'estado' => 'invalido']);
    }

    $pdo->beginTransaction();
    $fila = cargar_reservacion_qr($pdo, $token, true);
    if (!$fila) {
        $pdo->rollBack();
        responder(409, ['ok' => true, 'estado' => 'invalido']);
    }
    if ($hotelAsignado !== null && (int) $fila['hotel_id'] !== $hotelAsignado) {
        $pdo->rollBack();
        responder(403, ['ok' => false, 'error' => 'Esta reservación no pertenece a tu hotel.']);
    }
    if (estado_reservacion_qr($fila) !== 'valido') {
        $pdo->rollBack();
        responder(409, respuesta_reservacion_qr($fila));
    }

    $stmt = $pdo->prepare(
        'UPDATE checkin_tokens
         SET usado = 1, usado_en = NOW(), verificado_por = ?
         WHERE id = ? AND usado = 0 AND expira_en >= NOW()'
    );
    $stmt->execute([$usuario['id'], $fila['token_id']]);
    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();
        $fila = cargar_reservacion_qr($pdo, $token);
        responder(409, $fila ? respuesta_reservacion_qr($fila) : ['ok' => true, 'estado' => 'invalido']);
    }

    $pdo->commit();
    $fila = cargar_reservacion_qr($pdo, $token);
    responder(200, $fila ? respuesta_reservacion_qr($fila) : ['ok' => true, 'estado' => 'invalido']);
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log((string) $error);
    responder(500, ['ok' => false, 'error' => 'No se pudo verificar el código QR.']);
}
