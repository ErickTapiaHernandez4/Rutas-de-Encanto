<?php

const PERSONAS_POR_HABITACION = 2;
const MIN_NOCHES = 1;
const MAX_NOCHES = 30;
const MAX_HUESPEDES = 10;
const RECORRIDOS_GUIA = 1;

// TODO: confirmar con el equipo.
const RANGOS_ALIMENTACION = [
    'economico' => [
        'rango' => '$180 - $320 MXN / persona al día',
        'tarifa' => 250,
    ],
    'medio' => [
        'rango' => '$350 - $550 MXN / persona al día',
        'tarifa' => 450,
    ],
    'premium' => [
        'rango' => '$600 - $950 MXN / persona al día',
        'tarifa' => 750,
    ],
];

function entero_en_rango($valor, int $minimo, int $maximo): ?int
{
    if (is_int($valor)) {
        $entero = $valor;
    } elseif (is_string($valor) && preg_match('/\A[0-9]+\z/', $valor) === 1) {
        $entero = filter_var($valor, FILTER_VALIDATE_INT);
        if ($entero === false) {
            return null;
        }
    } else {
        return null;
    }

    return $entero >= $minimo && $entero <= $maximo ? $entero : null;
}

function validar_dias($dias): bool
{
    return entero_en_rango($dias, MIN_NOCHES + 1, MAX_NOCHES + 1) !== null;
}

function validar_huespedes($huespedes): bool
{
    return entero_en_rango($huespedes, 1, MAX_HUESPEDES) !== null;
}

function validar_nivel($nivel): bool
{
    return is_string($nivel) && in_array($nivel, ['economico', 'medio', 'premium'], true);
}

function fecha_iso_valida($fecha): bool
{
    if (!is_string($fecha) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $fecha) !== 1) {
        return false;
    }

    $fechaValida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    return $fechaValida instanceof DateTimeImmutable && $fechaValida->format('Y-m-d') === $fecha;
}

function validar_fechas($llegada, $salida): array
{
    $errores = [];
    $fechaLlegada = fecha_iso_valida($llegada)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $llegada)
        : false;
    $fechaSalida = fecha_iso_valida($salida)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $salida)
        : false;

    if (!$fechaLlegada) {
        $errores['llegada'] = 'Escribe una fecha de llegada válida.';
    } elseif ($fechaLlegada < new DateTimeImmutable('today')) {
        $errores['llegada'] = 'La llegada no puede ser anterior a hoy.';
    }

    if (!$fechaSalida) {
        $errores['salida'] = 'Escribe una fecha de salida válida.';
    }

    $noches = null;
    if ($fechaLlegada && $fechaSalida) {
        if ($fechaSalida <= $fechaLlegada) {
            $errores['salida'] = 'La salida debe ser posterior a la llegada.';
        } else {
            $noches = (int) $fechaLlegada->diff($fechaSalida)->days;
            if ($noches < MIN_NOCHES || $noches > MAX_NOCHES) {
                $errores['salida'] = 'La estancia debe ser de ' . MIN_NOCHES . ' a ' . MAX_NOCHES . ' noches.';
            }
        }
    }

    return ['errores' => $errores, 'noches' => $noches];
}

function obtener_hotel_reglas(PDO $pdo, int $hotelId): array
{
    $stmt = $pdo->prepare(
        'SELECT h.id, h.pueblo_id, h.nombre, h.precio_noche, p.nombre AS pueblo
         FROM hoteles h
         INNER JOIN pueblos p ON p.id = h.pueblo_id
         WHERE h.id = ?
         LIMIT 1'
    );
    $stmt->execute([$hotelId]);
    $hotel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hotel) {
        throw new InvalidArgumentException('El hospedaje no existe.');
    }

    return $hotel;
}

function seleccionar_hotel_sugerido(PDO $pdo, int $puebloId, string $nivel): array
{
    $orden = $nivel === 'premium' ? 'DESC' : 'ASC';
    $stmt = $pdo->prepare(
        'SELECT h.id, h.pueblo_id, h.nombre, h.precio_noche, p.nombre AS pueblo
         FROM hoteles h
         INNER JOIN pueblos p ON p.id = h.pueblo_id
         WHERE h.pueblo_id = ?
         ORDER BY h.precio_noche ' . $orden . ', h.id ASC'
    );
    $stmt->execute([$puebloId]);
    $hoteles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$hoteles) {
        throw new InvalidArgumentException('No hay hoteles disponibles en este pueblo.');
    }

    if ($nivel === 'economico') {
        return $hoteles[0];
    }
    if ($nivel === 'premium') {
        return $hoteles[0];
    }

    $indiceMedio = (int) floor((count($hoteles) - 1) / 2);
    return $hoteles[$indiceMedio];
}

function seleccionar_restaurante_sugerido(PDO $pdo, int $puebloId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT r.id, r.nombre, r.descripcion
         FROM restaurantes r
         INNER JOIN pueblos p
           ON r.pueblo COLLATE utf8mb4_unicode_ci = p.nombre COLLATE utf8mb4_unicode_ci
         WHERE p.id = ? AND r.activo = 1
         ORDER BY r.orden ASC, r.id ASC
         LIMIT 1'
    );
    $stmt->execute([$puebloId]);
    $restaurante = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$restaurante) {
        return null;
    }

    return [
        'id' => (int) $restaurante['id'],
        'nombre' => $restaurante['nombre'],
        'especialidad' => $restaurante['descripcion'] ?? '',
    ];
}

function seleccionar_guia_sugerido(PDO $pdo, int $puebloId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, nombre, precio_aprox, actividades
         FROM guias
         WHERE pueblo_id = ?
           AND activo = 1
           AND consentimiento_datos = 1
           AND precio_aprox IS NOT NULL
         ORDER BY precio_aprox ASC, id ASC
         LIMIT 1'
    );
    $stmt->execute([$puebloId]);
    $guia = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$guia) {
        return null;
    }

    return [
        'id' => (int) $guia['id'],
        'nombre' => $guia['nombre'],
        'precio_aprox' => (float) $guia['precio_aprox'],
        'actividades' => $guia['actividades'] ?? '',
    ];
}

function desglose_hospedaje(array $hotel, int $noches, int $huespedes): array
{
    if ($noches < MIN_NOCHES || $noches > MAX_NOCHES) {
        throw new InvalidArgumentException('El número de noches no es válido.');
    }
    if (!validar_huespedes($huespedes)) {
        throw new InvalidArgumentException('El número de huéspedes no es válido.');
    }

    $precioNoche = (float) $hotel['precio_noche'];
    $habitaciones = (int) ceil($huespedes / PERSONAS_POR_HABITACION);

    return [
        'precio_noche' => $precioNoche,
        'habitaciones' => $habitaciones,
        'hospedaje' => round($noches * $habitaciones * $precioNoche, 2),
    ];
}

function calcular_hospedaje(PDO $pdo, int $hotel_id, int $noches, int $huespedes): array
{
    return desglose_hospedaje(
        obtener_hotel_reglas($pdo, $hotel_id),
        $noches,
        $huespedes
    );
}

function calcular_viaje(
    PDO $pdo,
    int $hotel_id,
    int $dias,
    int $huespedes,
    string $nivel,
    bool $con_guia
): array {
    if (!validar_dias($dias)) {
        throw new InvalidArgumentException('El número de días no es válido.');
    }
    if (!validar_huespedes($huespedes)) {
        throw new InvalidArgumentException('El número de huéspedes no es válido.');
    }
    if (!validar_nivel($nivel)) {
        throw new InvalidArgumentException('El nivel de alimentación no es válido.');
    }

    $hotelBase = obtener_hotel_reglas($pdo, $hotel_id);
    $puebloId = (int) $hotelBase['pueblo_id'];
    $hotel = seleccionar_hotel_sugerido($pdo, $puebloId, $nivel);
    $noches = $dias - 1;
    $hospedaje = desglose_hospedaje($hotel, $noches, $huespedes);
    $tarifaComida = RANGOS_ALIMENTACION[$nivel]['tarifa'];
    $comida = round($dias * $huespedes * $tarifaComida, 2);

    $restauranteSugerido = seleccionar_restaurante_sugerido($pdo, $puebloId);
    $guiaSugerido = seleccionar_guia_sugerido($pdo, $puebloId);
    $guiaDisponible = $guiaSugerido !== null;
    $guia = $con_guia && $guiaDisponible
        ? round(RECORRIDOS_GUIA * $guiaSugerido['precio_aprox'], 2)
        : 0;

    return [
        'noches' => $noches,
        'precio_noche' => $hospedaje['precio_noche'],
        'habitaciones' => $hospedaje['habitaciones'],
        'hospedaje' => $hospedaje['hospedaje'],
        'comida' => $comida,
        'rango_alimentacion' => RANGOS_ALIMENTACION[$nivel]['rango'],
        'guia' => $guia,
        'guia_disponible' => $guiaDisponible,
        'hotel_sugerido' => [
            'id' => (int) $hotel['id'],
            'nombre' => $hotel['nombre'],
            'precio_noche' => (float) $hotel['precio_noche'],
            'pueblo' => $hotel['pueblo'],
        ],
        'restaurante_sugerido' => $restauranteSugerido,
        'guia_sugerido' => $guiaSugerido,
        'total' => round($hospedaje['hospedaje'] + $comida + $guia, 2),
    ];
}
