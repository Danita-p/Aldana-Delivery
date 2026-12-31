<?php
class Producto {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function obtenerMenuDisponible() {
        $sql = "SELECT 
                    p.id_producto, p.id_categoria, p.nombre_producto, p.descripcion_producto, p.imagen_producto,
                    p.disponibilidad_producto, pr.id_presentacion, pr.nombre_presentacion, pr.precio_presentacion
                FROM producto p
                INNER JOIN presentacion_producto pr ON p.id_producto = pr.id_producto
                WHERE p.disponibilidad_producto = ? AND pr.disponibilidad_presentacion = ?
                ORDER BY p.id_categoria, p.id_producto, pr.precio_presentacion ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([1, 1]);
        $filas = $stmt->fetchAll();

        $menu = [];
        foreach ($filas as $r) {
            $catId = $r['id_categoria'];
            $prodId = $r['id_producto'];

            if (!isset($menu[$catId][$prodId])) {
                $menu[$catId][$prodId] = [
                    'id_producto'          => $prodId,
                    'nombre_producto'      => $r['nombre_producto'],
                    'descripcion_producto' => $r['descripcion_producto'],
                    'imagen_producto'      => $r['imagen_producto'],
                    'opciones'             => []
                ];
            }

            $menu[$catId][$prodId]['opciones'][] = [
                'id_presentacion'     => $r['id_presentacion'],
                'nombre_presentacion' => $r['nombre_presentacion'],
                'precio_presentacion' => (float)$r['precio_presentacion']
            ];
        }
        return $menu;
    }

    public function obtenerCatalogoAdmin() {
        $categorias = $this->pdo->query("SELECT * FROM categoria ORDER BY orden_categoria ASC")->fetchAll();

        $productosRaw = $this->pdo->query("
            SELECT 
                p.id_producto, p.id_categoria, p.nombre_producto, p.descripcion_producto,
                p.imagen_producto, p.disponibilidad_producto, c.nombre_categoria,
                pr.id_presentacion, pr.nombre_presentacion, pr.precio_presentacion, pr.disponibilidad_presentacion
            FROM producto p
            INNER JOIN categoria c ON p.id_categoria = c.id_categoria
            LEFT JOIN presentacion_producto pr ON p.id_producto = pr.id_producto
            ORDER BY c.orden_categoria, p.id_producto, pr.precio_presentacion ASC
        ")->fetchAll();

        $listaProductos = [];
        foreach ($productosRaw as $r) {
            $pid = $r['id_producto'];
            if (!isset($listaProductos[$pid])) {
                $listaProductos[$pid] = [
                    'id_producto'      => $pid,
                    'id_categoria'     => (int)$r['id_categoria'],
                    'nombre_producto'  => $r['nombre_producto'],
                    'descripcion_producto' => $r['descripcion_producto'],
                    'nombre_categoria' => $r['nombre_categoria'],
                    'disponible'       => $r['disponibilidad_producto'],
                    'imagen'           => $r['imagen_producto'],
                    'presentaciones'   => []
                ];
            }
            if ($r['id_presentacion']) {
                $listaProductos[$pid]['presentaciones'][] = [
                    'id_presentacion'     => $r['id_presentacion'],
                    'nombre_presentacion' => $r['nombre_presentacion'],
                    'precio'              => $r['precio_presentacion'],
                    'disponible'          => $r['disponibilidad_presentacion']
                ];
            }
        }

        return [
            'categorias'     => $categorias,
            'listaProductos' => $listaProductos
        ];
    }

    public function actualizarDatos($idProducto, $nombreProducto, $descripcionProducto) {
    $idProducto = (int)$idProducto;
    $nombre = trim((string)$nombreProducto);
    $descripcion = trim((string)$descripcionProducto);

    if ($idProducto <= 0 || $nombre === '') {
        return false;
    }

    $stmt = $this->pdo->prepare("
        UPDATE producto
        SET nombre_producto = ?, descripcion_producto = ?
        WHERE id_producto = ?
    ");
    return $stmt->execute([$nombre, $descripcion, $idProducto]);
}

    public function toggleStock($idProducto, $estadoActual) {
        $nuevoEstado = (int)$estadoActual === 1 ? 0 : 1;
        $stmt = $this->pdo->prepare("UPDATE producto SET disponibilidad_producto = ? WHERE id_producto = ?");
        return $stmt->execute([$nuevoEstado, (int)$idProducto]);
    }

    public function subirImagen($archivo) {
        if (!isset($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        require_once __DIR__ . '/../includes/imagenes.php';

        $carpetaDestino = __DIR__ . '/../assets/img';
        $baseNombre = 'prod_' . uniqid();
        $res = guardarImagenOptimizada($archivo, $carpetaDestino, $baseNombre, 900, 80);

        return !empty($res['ok']) ? $res['archivo'] : null;
    }

    private function borrarImagenSiExiste($nombreArchivo) {
        if ($nombreArchivo && $nombreArchivo !== 'sin_foto.jpg') {
            $ruta = __DIR__ . '/../assets/img/' . basename($nombreArchivo);
            if (file_exists($ruta)) {
                unlink($ruta);
            }
        }
    }

    public function crearConPresentacion($idCategoria, $nombreProducto, $descripcion, $archivoFoto, $nombrePresentacion, $precio) {
        $nombreFoto = $this->subirImagen($archivoFoto) ?? 'sin_foto.jpg';

        $this->pdo->beginTransaction();
        try {
            $stmtP = $this->pdo->prepare("
                INSERT INTO producto (id_categoria, nombre_producto, descripcion_producto, imagen_producto, disponibilidad_producto)
                VALUES (?, ?, ?, ?, 1)
            ");
            $stmtP->execute([(int)$idCategoria, trim($nombreProducto), trim($descripcion), $nombreFoto]);
            $nuevoProdId = $this->pdo->lastInsertId();

            $stmtPr = $this->pdo->prepare("
                INSERT INTO presentacion_producto (id_producto, nombre_presentacion, precio_presentacion, disponibilidad_presentacion)
                VALUES (?, ?, ?, 1)
            ");
            $stmtPr->execute([$nuevoProdId, trim($nombrePresentacion), $precio]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $this->borrarImagenSiExiste($nombreFoto);
            throw $e;
        }
    }

    public function actualizarFoto($idProducto, $archivoFoto) {
        $nombreFoto = $this->subirImagen($archivoFoto);
        if (!$nombreFoto) {
            return false;
        }

        $stmtOld = $this->pdo->prepare("SELECT imagen_producto FROM producto WHERE id_producto = ?");
        $stmtOld->execute([(int)$idProducto]);
        $fotoVieja = $stmtOld->fetchColumn();

        $stmt = $this->pdo->prepare("UPDATE producto SET imagen_producto = ? WHERE id_producto = ?");
        $stmt->execute([$nombreFoto, (int)$idProducto]);

        $this->borrarImagenSiExiste($fotoVieja);
        return true;
    }

    public function eliminarProducto($idProducto) {
        $idProducto = (int)$idProducto;
        if ($idProducto <= 0) {
            return false;
        }

        $stmtOld = $this->pdo->prepare("SELECT imagen_producto FROM producto WHERE id_producto = ?");
        $stmtOld->execute([$idProducto]);
        $fotoVieja = $stmtOld->fetchColumn();

        $this->pdo->beginTransaction();
        try {
            // limpia primero las presentaciones 
            try {
                $stmtDetProd = $this->pdo->prepare("DELETE FROM detalle_pedido WHERE id_producto = ?");
                $stmtDetProd->execute([$idProducto]);
            } catch (Throwable $e) {
                // sigue si la tabla no tiene id_producto
            }

            $stmtPres = $this->pdo->prepare("DELETE FROM presentacion_producto WHERE id_producto = ?");
            $stmtPres->execute([$idProducto]);

            $stmt = $this->pdo->prepare("DELETE FROM producto WHERE id_producto = ?");
            $ok = $stmt->execute([$idProducto]);

            if ($ok) {
                $this->pdo->commit();
                $this->borrarImagenSiExiste($fotoVieja);
            } else {
                $this->pdo->rollBack();
            }

            return $ok;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
?>