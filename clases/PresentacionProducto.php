<?php
class PresentacionProducto {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function obtenerPorProducto($idProducto) {
        $sql = "SELECT id_presentacion, id_producto, nombre_presentacion, precio_presentacion, disponibilidad_presentacion 
                FROM presentacion_producto 
                WHERE id_producto = ? 
                ORDER BY precio_presentacion ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idProducto]);
        return $stmt->fetchAll();
    }

    public function actualizarPrecioYDisponibilidad($idPresentacion, $nuevoPrecio, $disponible) {
        $sql = "UPDATE presentacion_producto 
                SET precio_presentacion = ?, disponibilidad_presentacion = ? 
                WHERE id_presentacion = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$nuevoPrecio, $disponible, $idPresentacion]);
    }

    public function actualizarPrecio($idPresentacion, $nuevoPrecio) {
        $sql = "UPDATE presentacion_producto 
                SET precio_presentacion = ? 
                WHERE id_presentacion = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$nuevoPrecio, (int)$idPresentacion]);
    }

    public function agregar($idProducto, $nombrePresentacion, $precio) {
    $precioLimpio = (float)str_replace(',', '.', (string)$precio);
    $sql = "INSERT INTO presentacion_producto (id_producto, nombre_presentacion, precio_presentacion, disponibilidad_presentacion) 
            VALUES (?, ?, ?, 1)";
    $stmt = $this->pdo->prepare($sql);
    return $stmt->execute([(int)$idProducto, trim($nombrePresentacion), $precioLimpio]);
}

   public function eliminar($idPresentacion) {
        $idPresentacion = (int)$idPresentacion;
        if ($idPresentacion <= 0) {
            return false;
        }

        $this->pdo->beginTransaction();
        try {
            $stmtDet = $this->pdo->prepare("DELETE FROM detalle_pedido WHERE id_presentacion = ?");
            $stmtDet->execute([$idPresentacion]);

            $sql = "DELETE FROM presentacion_producto WHERE id_presentacion = ?";
            $stmt = $this->pdo->prepare($sql);
            $ok = $stmt->execute([$idPresentacion]);

            if ($ok) {
                $this->pdo->commit();
            } else {
                $this->pdo->rollBack();
            }

            return $ok;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
?>