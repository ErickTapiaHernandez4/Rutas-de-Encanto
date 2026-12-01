<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/conexion.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

requerir_permiso_json('reservar');
$usuario = usuario_actual();
$hoy = (new DateTimeImmutable('today'))->format('Y-m-d');

try {
    $stmt = $pdo->prepare(
        'SELECT r.id, h.nombre AS hotel, p.nombre AS pueblo,
                r.fecha_entrada, r.fecha_salida, r.huespedes, r.total,
                h.precio_noche, DATEDIFF(r.fecha_salida, r.fecha_entrada) AS noches
         FROM reservaciones r
         INNER JOIN hoteles h ON h.id = r.hotel_id
         INNER JOIN pueblos p ON p.id = h.pueblo_id
         WHERE r.usuario_id = ?
         ORDER BY
           CASE WHEN r.fecha_salida > ? THEN 0 ELSE 1 END ASC,
           CASE WHEN r.fecha_salida > ? THEN r.fecha_entrada END ASC,
           CASE WHEN r.fecha_salida <= ? THEN r.fecha_entrada END DESC,
           r.id DESC'
    );
    $stmt->execute([$usuario['id'], $hoy, $hoy, $hoy]);
    $reservaciones = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $noches = (int) $fila['noches'];
        if ($hoy < $fila['fecha_entrada']) {
            $estado = 'proxima';
        } elseif ($hoy < $fila['fecha_salida']) {
            $estado = 'en_curso';
        } else {
            $estado = 'finalizada';
        }

        $aproximado = $fila['total'] === null;
        $total = $aproximado
            ? ($fila['precio_noche'] === null ? null : round($noches * (float) $fila['precio_noche'], 2))
            : (float) $fila['total'];

        $reservaciones[] = [
            'id' => (int) $fila['id'],
            'folio' => 'RDE-' . $fila['id'],
            'hotel' => $fila['hotel'],
            'pueblo' => $fila['pueblo'],
            'fecha_entrada' => $fila['fecha_entrada'],
            'fecha_salida' => $fila['fecha_salida'],
            'noches' => $noches,
            'huespedes' => (int) $fila['huespedes'],
            'total' => $total,
            'total_aproximado' => $aproximado,
            'estado' => $estado,
        ];
    }

    responder(200, ['ok' => true, 'reservaciones' => $reservaciones]);
} catch (PDOException $error) {
    error_log((string) $error);
    responder(500, ['ok' => false, 'error' => 'No se pudieron cargar tus viajes.']);
}
