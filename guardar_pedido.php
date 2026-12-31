<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/clases/Conexion.php';
require_once __DIR__ . '/clases/Pedido.php';
require_once __DIR__ . '/includes/horario.php';

//evita guardar pedidos si el local está cerrado
if (!localEstaAbierto()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'El local está cerrado en este horario.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '', true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$nombreCliente = trim((string)($input['nombre_cliente'] ?? ''));
$itemsInput    = is_array($input['items'] ?? null) ? $input['items'] : [];

if ($nombreCliente === '' || empty($itemsInput)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Faltan datos obligatorios del pedido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = (new Conexion())->getConexion();

    // Calcular total real y verificar disponibilidad de productos y presentaciones
    $totalPedido    = 0.0;
    $itemsValidados = [];

    $stmtPrecio = $pdo->prepare('
        SELECT p.id_producto, p.nombre_producto, pr.id_presentacion, pr.nombre_presentacion, pr.precio_presentacion
        FROM presentacion_producto pr
        INNER JOIN producto p ON p.id_producto = pr.id_producto
        WHERE pr.id_presentacion = ?
          AND p.disponibilidad_producto = 1
          AND pr.disponibilidad_presentacion = 1
    ');

    foreach ($itemsInput as $item) {
        if (!is_array($item)) {
            continue;
        }

        $idPres   = (int)($item['id_presentacion'] ?? 0);
        $cantidad = (int)($item['cantidad'] ?? 0);
        if ($idPres <= 0 || $cantidad <= 0) {
            continue;
        }

        $stmtPrecio->execute([$idPres]);
        $row = $stmtPrecio->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            continue;
        }

        $precioUnit    = (float)$row['precio_presentacion'];
        $totalPedido  += $precioUnit * $cantidad;
        $itemsValidados[] = [
            'id_producto'                  => (int)$row['id_producto'],
            'id_presentacion'              => (int)$row['id_presentacion'],
            'descripcion_pedido_vendido' => $row['nombre_producto'] . ' - ' . $row['nombre_presentacion'],
            'cantidad_pedido'              => $cantidad,
            'precio_unitario_pedido'       => $precioUnit
        ];
    }

    if (empty($itemsValidados)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'No hay productos válidos en el carrito.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $datosPedido = [
        'metodo_pago_pedido'   => trim((string)($input['metodo_pago_pedido'] ?? '')),
        'observaciones_pedido' => trim((string)($input['observaciones_pedido'] ?? '')),
        'total_pedido'         => $totalPedido,
        'nombre_cliente'       => $nombreCliente
    ];

    $pedidoObj = new Pedido($pdo);
    $resultado = $pedidoObj->guardarPedido($datosPedido, $itemsValidados);

    if (is_array($resultado)) {
        $resultado['ok'] = $resultado['ok'] ?? true;
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['ok' => (bool)$resultado], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    error_log('Error en guardar_pedido.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo registrar el pedido.'], JSON_UNESCAPED_UNICODE);
}