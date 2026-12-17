<?php
header('Content-Type: application/json');
require_once 'clases/Conexion.php';
require_once 'clases/Pedido.php'; 

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items']) || empty($input['nombre_cliente']) || empty($input['direccion_entrega_pedido'])) {
    echo json_encode(['ok' => false, 'error' => 'Faltan datos obligatorios del pedido.']);
    exit;
}

try {

    $conexionObj = new Conexion();
    $pdo = $conexionObj->getConexion();

    // Calcular total real consultando precios en la BD (evita manipulaciones desde el navegador)
    $totalPedido = 0;
    $itemsValidados = [];

    $stmtPrecio = $pdo->prepare("
        SELECT p.id_producto, p.nombre_producto, pr.id_presentacion, pr.nombre_presentacion, pr.precio_presentacion
        FROM presentacion_producto pr
        INNER JOIN producto p ON p.id_producto = pr.id_producto
        WHERE pr.id_presentacion = ?
    ");

    foreach ($input['items'] as $item) {
        $cantidad = (int)$item['cantidad'];
        if ($cantidad <= 0) continue;

        $stmtPrecio->execute([$item['id_presentacion']]);
        $row = $stmtPrecio->fetch();

        if ($row) {
            $subtotal = $row['precio_presentacion'] * $cantidad;
            $totalPedido += $subtotal;
            $itemsValidados[] = [
                'id_producto'     => $row['id_producto'],
                'id_presentacion' => $row['id_presentacion'],
                'descripcion_pedido_vendido'     => $row['nombre_producto'] . ' - ' . $row['nombre_presentacion'],
                'cantidad_pedido'        => $cantidad,
                'precio_unitario_pedido' => $row['precio_presentacion']
            ];
        }
    }

    if (empty($itemsValidados)) {
        throw new Exception("No hay productos válidos en el carrito.");
    }

    $datosPedido = [
        'direccion_entrega_pedido' => $input['direccion_entrega_pedido'],
        'entre_calles_pedido'      => $input['entre_calles_pedido'] ?? '',
        'metodo_pago_pedido'       => $input['metodo_pago_pedido'] ?? '',
        'observaciones_pedido'     => $input['observaciones_pedido'] ?? '',
        'total_pedido'             => $totalPedido,
        'nombre_cliente'           => $input['nombre_cliente']
    ];

    $pedidoObj = new Pedido($pdo);
    $resultado = $pedidoObj->guardarPedido($datosPedido, $itemsValidados);

    echo json_encode($resultado);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>