<?php
class Pedido {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function guardarPedido($datos, $items) {
        try {
            // iniciamos una transacción para asegurar que pedido y detalle_pedido se realicen correctamente
            $this->pdo->beginTransaction();

            //fecha fija que no dependa de la zona horaria del servidor
            $fechaPedido = (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $sqlPedido = "INSERT INTO pedido (metodo_pago_pedido, observaciones_pedido, total_pedido,
            estado_pedido, fecha_pedido, nombre_cliente)
              VALUES (?, ?, ?, 'Pendiente', ?, ?)";

            $stmt = $this->pdo->prepare($sqlPedido);
            $stmt->execute([
                $datos['metodo_pago_pedido'],
                $datos['observaciones_pedido'],
                $datos['total_pedido'],
                $fechaPedido,
                $datos['nombre_cliente']
            ]);

            // Obtener el ID del pedido recién insertado
            $idPedidoNuevo = $this->pdo->lastInsertId();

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

            $this->pdo->commit();
            return ['ok' => true, 'id_pedido' => $idPedidoNuevo, 'total_pedido' => $datos['total_pedido']];

        } catch (Throwable $e) {
            // Revierte cabecera y detalles si ocurrió cualquier error
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Error al guardar pedido: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'No se pudo guardar el pedido.'];
        }
    }

    public function cambiarEstadoPedido($idPedido, $nuevoEstado) {
        $stmt = $this->pdo->prepare("UPDATE pedido SET estado_pedido = ? WHERE id_pedido = ?");
        return $stmt->execute([$nuevoEstado, $idPedido]);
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