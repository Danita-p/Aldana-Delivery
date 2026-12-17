<?php
class Pedido {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function guardarPedido($datos, $items) {
        try {
            // Iniciamos una transacción para asegurar la integridad de los datos
            $this->pdo->beginTransaction();

            // 1. Insertar la cabecera del pedido (tabla pedidos simplificada)
            $sqlPedido = "INSERT INTO pedido (direccion_entrega_pedido, entre_calles_pedido, metodo_pago_pedido,
            observaciones_pedido, total_pedido, estado_pedido, fecha_pedido, nombre_cliente) 
                          VALUES (?, ?, ?, ?, ?, 'Pendiente', NOW(), ?)";
            
            $stmt = $this->pdo->prepare($sqlPedido);
            $stmt->execute([
                $datos['direccion_entrega_pedido'],
                $datos['entre_calles_pedido'],
                $datos['metodo_pago_pedido'],
                $datos['observaciones_pedido'],
                $datos['total_pedido'], 
                $datos['nombre_cliente'],
            ]);

            // Obtener el ID del pedido recién insertado
            $idPedidoNuevo = $this->pdo->lastInsertId();

            // 2. Insertar cada renglón en detalle_pedido
            $sqlDetalle = "INSERT INTO detalle_pedido (id_pedido, id_presentacion, descripcion_pedido_vendido, 
            cantidad_pedido, precio_unitario_pedido) 
                           VALUES (?, ?, ?, ?, ?)";
            
            $stmtDetalle = $this->pdo->prepare($sqlDetalle);

            foreach ($items as $item) {
                $stmtDetalle->execute([
                    $idPedidoNuevo,
                    $item['id_presentacion'],
                    $item['descripcion_pedido_vendido'],
                    $item['cantidad_pedido'],
                    $item['precio_unitario_pedido']
                ]);
            }

            // Confirmamos la transacción
            $this->pdo->commit();
            return ['ok' => true, 'id_pedido' => $idPedidoNuevo, 'total_pedido' => $datos['total_pedido']];

        } catch (Exception $e) {
            // Si algo falla, deshacemos todo
            $this->pdo->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function cambiarEstadoPedido($idPedido, $nuevoEstado) {
        $stmt = $this->pdo->prepare("UPDATE pedido SET estado_pedido = ? WHERE id_pedido = ?");
        return $stmt->execute([$nuevoEstado, $idPedido]);
    }

    public function obtenerUltimosConDetalles($limite = 30) {
        $limite = (int)$limite;
        $pedidos = $this->pdo->query("SELECT * FROM pedido ORDER BY id_pedido DESC LIMIT $limite")->fetchAll();

        $detallesPorPedido = [];
        if ($pedidos) {
            $ids = implode(',', array_map('intval', array_column($pedidos, 'id_pedido')));
            $dets = $this->pdo->query("SELECT * FROM detalle_pedido WHERE id_pedido IN ($ids)")->fetchAll();
            foreach ($dets as $d) {
                $detallesPorPedido[$d['id_pedido']][] = $d;
            }
        }

        return [
            'pedidos'           => $pedidos,
            'detallesPorPedido' => $detallesPorPedido
        ];
    }

    public function obtenerResumenMensual($mes) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) AS total_pedidos,
                COALESCE(SUM(total_pedido), 0) AS total_facturado
            FROM pedido 
            WHERE estado_pedido != 'Cancelado' AND DATE_FORMAT(fecha_pedido, '%Y-%m') = ?
        ");
        $stmt->execute([$mes]);
        return $stmt->fetch();
    }

    public function obtenerRankingMensual($mes) {
        $stmt = $this->pdo->prepare("
            SELECT 
                dp.descripcion_pedido_vendido,
                SUM(dp.cantidad_pedido) AS unidades_vendidas,
                COALESCE(SUM(dp.cantidad_pedido * dp.precio_unitario_pedido), 0) AS dinero_generado
            FROM detalle_pedido dp
            INNER JOIN pedido p ON dp.id_pedido = p.id_pedido
            WHERE p.estado_pedido != 'Cancelado' AND DATE_FORMAT(p.fecha_pedido, '%Y-%m') = ?
            GROUP BY dp.descripcion_pedido_vendido
            ORDER BY unidades_vendidas DESC
        ");
        $stmt->execute([$mes]);
        return $stmt->fetchAll();
    }
}
?>