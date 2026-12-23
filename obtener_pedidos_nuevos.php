<?php
session_start();
ob_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    http_response_code(401);
    ob_end_clean();
    echo json_encode(['ok' => false, 'error' => 'No autorizado.']);
    exit;
}

try {
    require_once __DIR__ . '/clases/Conexion.php';
    $pdo = (new Conexion())->getConexion();

    require_once __DIR__ . '/includes/horario.php';
    $fechaHoyTurno = obtenerFechaJornadaActual();
    $fechaFiltro   = $_GET['fecha'] ?? $fechaHoyTurno;
    $rangoTurno    = obtenerRangoJornada($fechaFiltro);
    $fechaFiltro   = $rangoTurno['fecha'];

    $stmtPedidos = $pdo->prepare(
        'SELECT * FROM pedido
         WHERE fecha_pedido >= :desde
         AND fecha_pedido <= :hasta
         ORDER BY id_pedido DESC'
    );
    $stmtPedidos->execute([
        ':desde' => $rangoTurno['desde'],
        ':hasta' => $rangoTurno['hasta'],
    ]);
    $pedidos = $stmtPedidos->fetchAll(PDO::FETCH_ASSOC);
    $detallesPorPedido = [];
    if (!empty($pedidos)) {
        $ids          = array_map(fn($p) => (int)$p['id_pedido'], $pedidos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtDet = $pdo->prepare(
            "SELECT id_pedido, cantidad_pedido, descripcion_pedido_vendido
             FROM detalle_pedido
             WHERE id_pedido IN ($placeholders)"
        );
        $stmtDet->execute($ids);

        foreach ($stmtDet->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $idPed = (int)$row['id_pedido'];
            $detallesPorPedido[$idPed][] = [
                'cantidad_pedido'              => (int)$row['cantidad_pedido'],
                'descripcion_pedido_vendido' => $row['descripcion_pedido_vendido'],
            ];
        }
    }

    foreach ($pedidos as &$ped) {
        $ped['detalles'] = $detallesPorPedido[(int)$ped['id_pedido']] ?? [];
    }
    unset($ped);

    ob_end_clean();
    echo json_encode(
        ['ok' => true, 'pedidos' => $pedidos],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (Throwable $e) {
    http_response_code(500);
    ob_end_clean();
    echo json_encode(
        ['ok' => false, 'error' => $e->getMessage()],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
}