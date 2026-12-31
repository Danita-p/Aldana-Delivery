<?php
session_start();
if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../clases/Conexion.php';
require_once __DIR__ . '/../clases/Pedido.php';
require_once __DIR__ . '/../clases/Producto.php';
require_once __DIR__ . '/../clases/PresentacionProducto.php';
require_once __DIR__ . '/../includes/horario.php';

$pdo             = (new Conexion())->getConexion();
$pedidoObj       = new Pedido($pdo);
$productoObj     = new Producto($pdo);
$presentacionObj = new PresentacionProducto($pdo);

$mensaje = '';

//procesamiento de acciones ajax
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['cambiar_estado'])) {
        $pedidoObj->cambiarEstadoPedido($_POST['id_pedido'], $_POST['nuevo_estado']);
        $mensaje = 'Estado del pedido #' . (int)$_POST['id_pedido'] . ' actualizado.';
    } elseif (isset($_POST['actualizar_precio'])) {
        if (ob_get_level()) { ob_clean(); } else { ob_start(); }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $presentacionObj->actualizarPrecio($_POST['id_presentacion'], $_POST['nuevo_precio']);
            ob_end_clean();
            echo json_encode(['ok' => true, 'mensaje' => 'Precio actualizado correctamente.'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            error_log('Error actualizar_precio: ' . $e->getMessage());
            ob_end_clean();
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar el precio.'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    } elseif (isset($_POST['toggle_stock'])) {
        $productoObj->toggleStock($_POST['id_producto'], $_POST['estado_actual']);
        exit;
    } elseif (isset($_POST['agregar_producto'])) {
        if (ob_get_level()) { ob_clean(); } else { ob_start(); }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $descripcion = $_POST['descripcion_producto'] ?? ($_POST['descripcion'] ?? '');
            $foto        = $_FILES['imagen_producto'] ?? ($_FILES['foto_producto'] ?? null);
            $precio      = $_POST['precio_presentacion'] ?? ($_POST['precio'] ?? 0);

            $productoObj->crearConPresentacion(
                $_POST['id_categoria'],
                $_POST['nombre_producto'],
                $descripcion,
                $foto,
                $_POST['nombre_presentacion'],
                $precio
            );

            ob_end_clean();
            echo json_encode(['ok' => true, 'mensaje' => 'Producto agregado al menú.'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            error_log('Error agregar_producto: ' . $e->getMessage());
            ob_end_clean();
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo agregar el producto.'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    } elseif (isset($_POST['agregar_presentacion'])) {
        if (ob_get_level()) { ob_clean(); } else { ob_start(); }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $precioOpcion = $_POST['precio_presentacion'] ?? ($_POST['precio'] ?? 0);
            $presentacionObj->agregar(
                $_POST['id_producto'],
                $_POST['nombre_presentacion'],
                $precioOpcion
            );
            ob_end_clean();
            echo json_encode(['ok' => true, 'mensaje' => 'Opción agregada al producto.'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            error_log('Error agregar_presentacion: ' . $e->getMessage());
            ob_end_clean();
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo agregar la opción.'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    } elseif (isset($_POST['actualizar_foto'])) {
        header('Content-Type: application/json; charset=utf-8');
        $foto = $_FILES['imagen_producto'] ?? ($_FILES['foto_producto'] ?? null);
        $ok = $productoObj->actualizarFoto((int)($_POST['id_producto'] ?? 0), $foto);
        echo json_encode(['ok' => (bool)$ok], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif (isset($_POST['eliminar_presentacion'])) {
        $presentacionObj->eliminar($_POST['id_presentacion']);
        exit;
    } elseif (isset($_POST['eliminar_producto'])) {
        $productoObj->eliminarProducto($_POST['id_producto']);
        exit;
    } elseif (isset($_POST['actualizar_producto'])) {
        $descripcion = $_POST['descripcion_producto'] ?? ($_POST['descripcion'] ?? '');
        $productoObj->actualizarDatos(
            $_POST['id_producto'],
            $_POST['nombre_producto'] ?? '',
            $descripcion
        );
        exit;
    }
}

//pestaña activa según el parámetro GET 'tab', por defecto 'pedidos'
$pestanasValidas = ['pedidos', 'menu', 'informes'];
$tabActiva = in_array($_GET['tab'] ?? '', $pestanasValidas, true) ? $_GET['tab'] : 'pedidos';

// Datos compartidos por seccion_pedido y pedido_manual
$datosCatalogo  = $productoObj->obtenerCatalogoAdmin();
$categorias     = $datosCatalogo['categorias'] ?? [];
$listaProductos = $datosCatalogo['listaProductos'] ?? [];

// Obtener pedidos y detalles según la fecha de turno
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
    $stmtDet      = $pdo->prepare(
        "SELECT id_pedido, cantidad_pedido, descripcion_pedido_vendido
         FROM detalle_pedido
         WHERE id_pedido IN ($placeholders)"
    );
    $stmtDet->execute($ids);

    foreach ($stmtDet->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $detallesPorPedido[(int)$row['id_pedido']][] = [
            'cantidad_pedido'              => (int)$row['cantidad_pedido'],
            'descripcion_pedido_vendido' => $row['descripcion_pedido_vendido'],
        ];
    }
}

// Informes
$filtroMes        = $_GET['mes'] ?? date('Y-m');
$resumenMes       = $pedidoObj->obtenerResumenMensual($filtroMes);
$rankingProductos = $pedidoObj->obtenerRankingMensual($filtroMes);
?>

<script>
    window.AldenaAdmin = (() => {
        const urlActual = window.location.href;

        const ACCIONES_SIN_FLASH_VERDE = new Set([
            "toggle_stock",
            "eliminar_presentacion",
            "eliminar_producto"
        ]);

        function resolverDestinoFlash(el) {
            if (!el) return null;
            const cardProd = el.closest?.(".card-prod-[class]") || el.closest?.('[class*="card-prod-"]');
            if (cardProd) return cardProd.querySelector(".card-body") || cardProd;
            if (el.matches?.('[class*="card-prod-"]')) return el.querySelector(".card-body") || el;
            return el;
        }

        function flash(el, bgColor = "#d1e7dd", ms = 600, opts = {}) {
            const accion = opts.accion || "";
            const esError = bgColor === "#f8d7da" || opts.tipo === "error";
            if (!esError && ACCIONES_SIN_FLASH_VERDE.has(accion)) return;

            const target = opts.exacto ? el : resolverDestinoFlash(el);
            if (!target) return;

            const prevTransition = target.style.transition;
            const prevBg = target.style.backgroundColor;

            target.style.transition = "background-color 0.25s ease";
            target.style.backgroundColor = bgColor;

            setTimeout(() => {
                target.style.backgroundColor = prevBg;
                setTimeout(() => {
                    target.style.transition = prevTransition;
                }, 250);
            }, ms);
        }

        async function postForm(form, extraFields = {}) {
            const fd = new FormData(form);
            for (const [k, v] of Object.entries(extraFields)) fd.append(k, v);
            return fetch(urlActual, { method: "POST", body: fd });
        }

        function escapeHtml(text) {
            if (!text) return "";
            return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
            }

        return { urlActual, flash, postForm, escapeHtml };
    })();

    //sincroniza la pestaña activa con el parámetro GET 'tab' y el localStorage
    document.addEventListener("DOMContentLoaded", () => {
    const STORAGE_TAB_KEY = "aldena_admin_tab";
    const params = new URLSearchParams(window.location.search);
    const tabServidor = <?= json_encode($tabActiva, JSON_HEX_TAG) ?>;
    let tabActual = params.get("tab") || tabServidor || localStorage.getItem(STORAGE_TAB_KEY) || "pedidos";
    if (!["pedidos", "menu", "informes"].includes(tabActual)) tabActual = "pedidos";

    if (!params.get("tab")) {
        const urlInit = new URL(window.location);
        urlInit.searchParams.set("tab", tabActual);
        window.history.replaceState({}, "", urlInit);
    }
    localStorage.setItem(STORAGE_TAB_KEY, tabActual);

    document.querySelectorAll('#adminTabs button[data-bs-toggle="tab"]').forEach((btn) => {
        btn.addEventListener("shown.bs.tab", (event) => {
            const target = event.target.getAttribute("data-bs-target");
            if (!target) return;
            const nombreTab = target.replace("#tab-", "");
            localStorage.setItem(STORAGE_TAB_KEY, nombreTab);
            const url = new URL(window.location);
            url.searchParams.set("tab", nombreTab);
            window.history.replaceState({}, "", url);
        });
    });
});
</script>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración | Aldena Delivery</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/estilos.css?v=2">
    <link rel="icon" href="../assets/img/logo_v2.jpg">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark px-2 py-2 shadow-sm header-aldena">
    <div class="d-flex align-items-center gap-2 overflow-hidden">
        <img src="../assets/img/logo_v2.jpg" alt="Logo" class="logo-admin">
        <span class="navbar-brand fw-bold fs-6 text-white m-0 text-truncate">Administración</span>
    </div>
    <div class="d-flex align-items-center gap-1 flex-shrink-0">
        <a href="../vista_cliente.php" target="_blank" class="btn btn-outline-light btn-sm px-2 py-1 text-nowrap d-flex align-items-center gap-1">
            <i class="bi bi-eye"></i> <span class="d-none d-sm-inline">Ver Tienda</span><span class="d-inline d-sm-none">Tienda</span>
        </a>
        <a href="logout.php" class="btn btn-danger btn-sm px-2 py-1 text-nowrap d-flex align-items-center gap-1">
            <i class="bi bi-box-arrow-right"></i> Salir
        </a>
    </div>
</nav>

<div class="container my-3 admin-contenedor">
    <?php if ($mensaje): ?>
        <div class="alert alert-success alert-dismissible fade show py-2">
            <?= htmlspecialchars($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Pestañas de navegación limpias -->
    <ul class="nav nav-underline nav-fill bg-white p-2 rounded shadow-sm mb-3" id="adminTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link fw-bold py-2 custom-tab <?= $tabActiva === 'pedidos' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-pedidos" type="button"
                aria-selected="<?= $tabActiva === 'pedidos' ? 'true' : 'false' ?>">
                Pedidos
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold py-2 custom-tab <?= $tabActiva === 'menu' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-menu" type="button"
                aria-selected="<?= $tabActiva === 'menu' ? 'true' : 'false' ?>">
                Menú
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold py-2 custom-tab <?= $tabActiva === 'informes' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#tab-informes" type="button"
                aria-selected="<?= $tabActiva === 'informes' ? 'true' : 'false' ?>">
                Informes
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <?php include __DIR__ . '/seccion_pedidos.php'; ?>
        <?php include __DIR__ . '/seccion_menu.php'; ?>
        <?php include __DIR__ . '/seccion_informes.php'; ?>
    </div>
</div>

<?php require_once __DIR__ . '/pedido_manual.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>