<?php
// API pública de hoteles (solo lectura, sin login). Solo hoteles activos.
//   GET php/hoteles.php
//   → {"ok":true,"hoteles":[{"id","nombre","pueblo_id","pueblo","precio_noche","servicios":[],"foto"}]}
// hoteles.precio_noche es la ÚNICA fuente de precios del sitio.
// Los hoteles se capturan en php/admin_hospedajes.php
require __DIR__ . '/auth.php';      // solo por responder()
require __DIR__ . '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

try {
    $filas = $pdo->query(
        'SELECT h.id, h.nombre, h.pueblo_id, p.nombre AS pueblo, h.precio_noche, h.servicios, h.foto
         FROM hoteles h
         INNER JOIN pueblos p ON p.id = h.pueblo_id
         WHERE h.activo = 1
         ORDER BY h.orden, h.id'
    )->fetchAll(PDO::FETCH_ASSOC);

    $hoteles = array_map(static function (array $h): array {
        return [
            'id' => (int) $h['id'],
            'nombre' => $h['nombre'],
            'pueblo_id' => (int) $h['pueblo_id'],
            'pueblo' => $h['pueblo'],
            'precio_noche' => (float) $h['precio_noche'],
            'servicios' => $h['servicios'] ? array_values(array_filter(explode(',', $h['servicios']))) : [],
            'foto' => $h['foto'] ?: null,
        ];
    }, $filas);

    responder(200, ['ok' => true, 'hoteles' => $hoteles]);
} catch (PDOException $e) {
    responder(500, ['ok' => false, 'error' => 'No se pudieron cargar los hoteles. ¿Importaste database/migracion_catalogo.sql?']);
}