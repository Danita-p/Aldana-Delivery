<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/includes/horario.php';

$abierto = localEstaAbierto();

echo json_encode([
    'ok'               => true,
    'abierto'          => $abierto,
    'proxima_apertura' => $abierto ? '' : obtenerProximaApertura(),
], JSON_UNESCAPED_UNICODE);