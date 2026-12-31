<?php
date_default_timezone_set('America/Argentina/Buenos_Aires');

const HORARIO_CONFIG = [
    'dias_abiertos' => [0, 1, 2, 3, 4, 5, 6], //0 domingo, 1 lunes, ..., 6 sábado
    'franjas' => [
        ['inicio' => '12:00', 'fin' => '15:00'],
        ['inicio' => '20:00', 'fin' => '02:00'],
    ],
    'hora_corte_madrugada' => 2, // 00:00 a 01:59 pertenecen a la jornada del día anterior
];

//devuelve la fecha de la jornada actual según la hora de corte definida en HORARIO_CONFIG
function obtenerFechaJornadaActual(?DateTimeImmutable $ahora = null): string
{
    $ref = $ahora ?? new DateTimeImmutable('now');
    $hora = (int)$ref->format('H');
    return ($hora < HORARIO_CONFIG['hora_corte_madrugada'])
        ? $ref->modify('-1 day')->format('Y-m-d')
        : $ref->format('Y-m-d');
}

//calcula el rango de 14 horas de la jornada según la fecha dada (desde 12:00 hasta 02:00 del día siguiente)
function obtenerRangoJornada(string $fechaYmd): array
{
    $fechaLimpia = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaYmd)
        ? $fechaYmd
        : obtenerFechaJornadaActual();

    $inicio = new DateTimeImmutable($fechaLimpia . ' 12:00:00');
    $fin    = $inicio->modify('+14 hours'); // 12:00 del día X -> 02:00 del día X+1

    return [
        'fecha' => $fechaLimpia,
        'desde' => $inicio->format('Y-m-d H:i:s'),
        'hasta' => $fin->format('Y-m-d H:i:s'),
    ];
}

function localEstaAbierto(?DateTimeImmutable $ahora = null): bool
{
    $ref = $ahora ?? new DateTimeImmutable('now');
    $dia = (int)$ref->format('w');

    if (!in_array($dia, HORARIO_CONFIG['dias_abiertos'], true)) {
        return false;
    }

    $hm = $ref->format('H:i');

    foreach (HORARIO_CONFIG['franjas'] as $franja) {
        $inicio = $franja['inicio'];
        $fin    = $franja['fin'];

        $enFranja = ($inicio <= $fin)
            ? ($hm >= $inicio && $hm <= $fin)
            : ($hm >= $inicio || $hm <= $fin);

        if ($enFranja) {
            return true;
        }
    }
    return false;
}

function obtenerProximaApertura(?DateTimeImmutable $ahora = null): string
{
    $ref = $ahora ?? new DateTimeImmutable('now');
    $hm  = $ref->format('H:i');

    if ($hm < '12:00') {
        return '12:00 hs';
    }
    if ($hm >= '15:00' && $hm < '20:00') {
        return '20:00 hs';
    }
    return '12:00 hs (mañana)';
}