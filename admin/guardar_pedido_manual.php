<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../clases/Conexion.php';
require_once __DIR__ . '/../clases/Pedido.php';

date_default_timezone_set('America/Argentina/Buenos_Aires');

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody ?: '', true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$nombreCliente = trim((string)($input['nombre_cliente'] ?? ''));
$metodoRaw     = trim((string)($input['metodo_pago_pedido'] ?? 'Efectivo'));
$metodoPago    = in_array($metodoRaw, ['Efectivo', 'Transferencia'], true) ? $metodoRaw : 'Efectivo';
$observaciones = trim((string)($input['observaciones_pedido'] ?? ''));
$itemsInput    = is_array($input['items'] ?? null) ? $input['items'] : [];

if ($nombreCliente === '' || empty($itemsInput)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Completá el nombre y al menos un producto.']);
    exit;
}

try {
    $pdo = (new Conexion())->getConexion();

    $stmtPrecio = $pdo->prepare('
        SELECT p.nombre_producto, pr.id_presentacion, pr.nombre_presentacion, pr.precio_presentacion
        FROM presentacion_producto pr
        INNER JOIN producto p ON p.id_producto = pr.id_producto
        WHERE pr.id_presentacion = ?
          AND p.disponibilidad_producto = 1
          AND pr.disponibilidad_presentacion = 1
    ');

    $totalPedido    = 0.0;
    $itemsValidados = [];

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

        $precioUnit  = (float)$row['precio_presentacion'];
        $descripcion = $row['nombre_producto'] . ' - ' . $row['nombre_presentacion'];

        //suma la segunda mitad si corresponde
        $idPres2 = (int)($item['mitad_2']['id_presentacion'] ?? 0);
        if ($idPres2 > 0) {
            $stmtPrecio->execute([$idPres2]);
            $row2 = $stmtPrecio->fetch(PDO::FETCH_ASSOC);
            if ($row2) {
                $precioUnit  += (float)$row2['precio_presentacion'];
                $descripcion = '1/2 ' . $row['nombre_producto'] . ' + 1/2 ' . $row2['nombre_producto'];
            }
        }

        $totalPedido += $precioUnit * $cantidad;

        $itemsValidados[] = [
            'id_presentacion'              => (int)$row['id_presentacion'],
            'descripcion_pedido_vendido' => $descripcion,
            'cantidad_pedido'              => $cantidad,
            'precio_unitario_pedido'       => $precioUnit,
        ];
    }

    if (empty($itemsValidados)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'No hay presentaciones disponibles en el pedido manual.']);
        exit;
    }

    $notaFinal = $observaciones !== ''
        ? 'Cargado a mano ' . $observaciones
        : 'Cargado a mano';

    $datosPedido = [
        'metodo_pago_pedido'   => $metodoPago,
        'observaciones_pedido' => $notaFinal,
        'total_pedido'         => $totalPedido,
        'nombre_cliente'       => $nombreCliente,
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
    error_log('Error en guardar_pedido_manual.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el pedido manual.'], JSON_UNESCAPED_UNICODE);
}
?>