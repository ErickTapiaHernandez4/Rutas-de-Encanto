<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

requerir_permiso_json('reservar');
$usuario = usuario_actual();
$idRaw = $_GET['id'] ?? null;
$id = is_string($idRaw) && preg_match('/\A[1-9][0-9]*\z/', $idRaw) === 1
    ? filter_var($idRaw, FILTER_VALIDATE_INT)
    : false;
if ($id === false || $id === null) {
    responder(422, ['ok' => false, 'error' => 'La reservación no es válida.']);
}

try {
    $stmt = $pdo->prepare(
        'SELECT r.id
         FROM reservaciones r
         WHERE r.id = :id AND r.usuario_id = :uid
         LIMIT 1'
    );
    $stmt->execute(['id' => $id, 'uid' => $usuario['id']]);
    $reservacionId = $stmt->fetchColumn();
    if ($reservacionId === false) {
        responder(404, ['ok' => false, 'error' => 'No se encontró un QR vigente para esta reservación.']);
    }

    $stmt = $pdo->prepare(
        'SELECT token
         FROM checkin_tokens
         WHERE reservacion_id = ?
           AND usado = 0
           AND usado_en IS NULL
           AND expira_en >= NOW()
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->execute([(int) $reservacionId]);
    $token = $stmt->fetchColumn();
    if ($token === false) {
        responder(404, ['ok' => false, 'error' => 'No se encontró un QR vigente para esta reservación.']);
    }

    responder(200, [
        'ok' => true,
        'token' => $token,
        'folio' => 'RDE-' . $reservacionId,
    ]);
} catch (PDOException $error) {
    error_log((string) $error);
    responder(500, ['ok' => false, 'error' => 'No se pudo cargar el código QR.']);
}
