<?php
ob_start();
header('Content-Type: application/json; charset=utf-8');

try {
    require_once 'clases/Conexion.php';

    $conexionObj = new Conexion();
    $pdo = $conexionObj->getConexion();

    $stmt = $pdo->query("SELECT * FROM pedido ORDER BY id_pedido DESC LIMIT 30");
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode(['ok' => true, 'pedidos' => $pedidos]);
} catch (Throwable $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}