<?php
class DetallePedido {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Método para traer todos los renglones/ítems que pertenecen a un pedido específico
    public function obtenerPorIdPedido($idPedido) {
        $sql = "SELECT id_detalle, id_pedido, id_presentacion, descripcion_pedido_vendido, cantidad_pedido, precio_unitario_pedido
                FROM detalle_pedido 
                WHERE id_pedido = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idPedido]);
        return $stmt->fetchAll();
    }
}
?>