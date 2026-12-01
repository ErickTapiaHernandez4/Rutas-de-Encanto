<?php

const PERSONAS_POR_HABITACION = 2;
const MIN_NOCHES = 1;
const MAX_NOCHES = 30;
const MAX_HUESPEDES = 10;
const RECORRIDOS_GUIA = 1;

// TODO: confirmar con el equipo.
const TARIFA_COMIDA = [
    1 => ['economico' => 220, 'medio' => 450, 'premium' => 850],
    2 => ['economico' => 220, 'medio' => 450, 'premium' => 850],
    3 => ['economico' => 200, 'medio' => 400, 'premium' => 800],
    4 => ['economico' => 200, 'medio' => 400, 'premium' => 800],
    5 => ['economico' => 180, 'medio' => 350, 'premium' => 700],
    6 => ['economico' => 200, 'medio' => 400, 'premium' => 800],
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
        'SELECT id, pueblo_id, nombre, precio_noche FROM hoteles WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$hotelId]);
    $hotel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hotel) {
        throw new InvalidArgumentException('El hospedaje no existe.');
    }

    return $hotel;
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

    $hotel = obtener_hotel_reglas($pdo, $hotel_id);
    $puebloId = (int) $hotel['pueblo_id'];
    if (!isset(TARIFA_COMIDA[$puebloId][$nivel])) {
        throw new InvalidArgumentException('No hay una tarifa de comida para este pueblo.');
    }

    $noches = $dias - 1;
    $hospedaje = desglose_hospedaje($hotel, $noches, $huespedes);
    $comida = round($dias * $huespedes * TARIFA_COMIDA[$puebloId][$nivel], 2);

    $stmt = $pdo->prepare(
        'SELECT MIN(precio_aprox)
         FROM guias
         WHERE pueblo_id = ? AND activo = 1 AND consentimiento_datos = 1'
    );
    $stmt->execute([$puebloId]);
    $precioGuia = $stmt->fetchColumn();
    $guiaDisponible = $precioGuia !== false && $precioGuia !== null;
    $guia = $con_guia && $guiaDisponible
        ? round(RECORRIDOS_GUIA * (float) $precioGuia, 2)
        : 0;

    return [
        'noches' => $noches,
        'precio_noche' => $hospedaje['precio_noche'],
        'habitaciones' => $hospedaje['habitaciones'],
        'hospedaje' => $hospedaje['hospedaje'],
        'comida' => $comida,
        'guia' => $guia,
        'guia_disponible' => $guiaDisponible,
        'total' => round($hospedaje['hospedaje'] + $comida + $guia, 2),
    ];
}
