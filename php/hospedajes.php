<?php
// API pública de hospedajes (solo lectura, sin login). La usa js/hospedaje.js
//   GET php/hospedajes.php  → lista de hoteles visibles
// Se capturan en php/admin_hospedajes.php
require __DIR__ . '/auth.php';      // solo por responder()
require __DIR__ . '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

try {
    $lista = $pdo->query(
        'SELECT h.id, h.nombre, h.precio_noche, h.descripcion, h.foto, h.servicios, h.direccion, h.telefono,
                p.nombre AS pueblo
         FROM hoteles h LEFT JOIN pueblos p ON p.id = h.pueblo_id
         WHERE h.activo = 1
         ORDER BY h.orden, h.nombre'
    )->fetchAll(PDO::FETCH_ASSOC);

    $lista = array_map(function (array $h): array {
        $h['id'] = (int) $h['id'];
        $h['precio_noche'] = (float) $h['precio_noche'];
        $h['servicios'] = $h['servicios'] ? array_values(array_filter(explode(',', $h['servicios']))) : [];
        return $h;
    }, $lista);

    $pueblos = array_values(array_unique(array_filter(array_column($lista, 'pueblo'))));
    sort($pueblos);

    responder(200, ['ok' => true, 'total' => count($lista), 'pueblos' => $pueblos, 'hospedajes' => $lista]);
} catch (PDOException $e) {
    responder(500, ['ok' => false, 'error' => 'No se pudieron cargar los hospedajes. ¿Importaste database/migracion_admin.sql?']);
}