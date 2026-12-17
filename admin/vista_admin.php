<?php
session_start();
// 1. Si no está logueado, lo mandamos al login
if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    header("Location: login.php");
    exit;
}

require_once '../clases/Conexion.php';
require_once '../clases/Pedido.php';
require_once '../clases/Producto.php';
require_once '../clases/PresentacionProducto.php';

$conexion = new Conexion();
$pdo = $conexion->getConexion();
$pedidoObj       = new Pedido($pdo);
$productoObj     = new Producto($pdo);
$presentacionObj = new PresentacionProducto($pdo);

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['cambiar_estado'])) {
        $pedidoObj->cambiarEstadoPedido($_POST['id_pedido'], $_POST['nuevo_estado']);
        $mensaje = "Estado del pedido #" . (int)$_POST['id_pedido'] . " actualizado.";
    } elseif (isset($_POST['actualizar_precio'])) {
        $presentacionObj->actualizarPrecio($_POST['id_presentacion'], $_POST['nuevo_precio']);
        $mensaje = "Precio actualizado correctamente.";
    } elseif (isset($_POST['toggle_stock'])) {
        $productoObj->toggleStock($_POST['id_producto'], $_POST['estado_actual']);
        exit;
    } elseif (isset($_POST['agregar_producto'])) {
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

            echo json_encode(['ok' => true, 'mensaje' => 'Producto agregado al menú.']);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    } elseif (isset($_POST['agregar_presentacion'])) {
        $precioOpcion = $_POST['precio_presentacion'] ?? ($_POST['precio'] ?? 0);
        $presentacionObj->agregar(
            $_POST['id_producto'],
            $_POST['nombre_presentacion'],
            $precioOpcion
        );
        $mensaje = "Opción agregada al producto.";
    } elseif (isset($_POST['actualizar_foto'])) {
        $fotoActualizada = $_FILES['imagen_producto'] ?? ($_FILES['foto_producto'] ?? null);
        $productoObj->actualizarFoto($_POST['id_producto'], $fotoActualizada);
        exit;
    } elseif (isset($_POST['eliminar_presentacion'])) {
        $presentacionObj->eliminar($_POST['id_presentacion']);
        exit;
    } elseif (isset($_POST['eliminar_producto'])) {
        $productoObj->eliminarProducto($_POST['id_producto']);
        exit;
    }
}

$pestanasValidas = ['pedidos', 'menu', 'informes'];
$tabActiva = $_GET['tab'] ?? 'pedidos';
if (!in_array($tabActiva, $pestanasValidas, true)) {
    $tabActiva = 'pedidos';
}

$datosPedidos      = $pedidoObj->obtenerUltimosConDetalles(30);
$pedidos           = $datosPedidos['pedidos'] ?? [];
$detallesPorPedido = $datosPedidos['detallesPorPedido'] ?? [];

$filtroMes        = $_GET['mes'] ?? date('Y-m');
$resumenMes       = $pedidoObj->obtenerResumenMensual($filtroMes);
$rankingProductos = $pedidoObj->obtenerRankingMensual($filtroMes);

$datosCatalogo  = $productoObj->obtenerCatalogoAdmin();
$categorias     = $datosCatalogo['categorias'] ?? [];
$listaProductos = $datosCatalogo['listaProductos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración | Aldena Delivery</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="icon" href="../assets/img/logo_v2.jpg">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark px-2 py-2 shadow-sm header-aldena" style="border-bottom: 2px solid var(--azul-principal);">
    <div class="d-flex align-items-center gap-2 overflow-hidden">
        <img src="../assets/img/logo_v2.jpg" alt="Logo" style="height: 30px; width: auto;">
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

<div class="container my-3" style="max-width: 900px;">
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const urlActual = window.location.href;

    function flash(el, bgColor = "#d1e7dd", ms = 600) {
        if (!el) return;
        el.style.transition = "all 0.3s ease";
        el.style.backgroundColor = bgColor;
        setTimeout(() => { el.style.backgroundColor = ""; }, ms);
    }

    async function postForm(form, extraFields = {}) {
        const fd = new FormData(form);
        for (const [k, v] of Object.entries(extraFields)) fd.append(k, v);
        return fetch(urlActual, { method: "POST", body: fd });
    }

    // --- PESTAÑAS (?tab=... + localStorage) ---
    const STORAGE_TAB_KEY = "aldena_admin_tab";
    const params = new URLSearchParams(window.location.search);
    const tabServidor = <?= json_encode($tabActiva) ?>;
    let tabActual = params.get("tab") || tabServidor || localStorage.getItem(STORAGE_TAB_KEY) || "pedidos";
    if (!["pedidos", "menu", "informes"].includes(tabActual)) tabActual = "pedidos";

    if (!params.get("tab")) {
        const urlInit = new URL(window.location);
        urlInit.searchParams.set("tab", tabActual);
        window.history.replaceState({}, "", urlInit);
    }
    localStorage.setItem(STORAGE_TAB_KEY, tabActual);

    document.querySelectorAll('#adminTabs button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener("shown.bs.tab", event => {
            const target = event.target.getAttribute("data-bs-target");
            if (!target) return;
            const nombreTab = target.replace("#tab-", "");
            localStorage.setItem(STORAGE_TAB_KEY, nombreTab);
            const url = new URL(window.location);
            url.searchParams.set("tab", nombreTab);
            window.history.replaceState({}, "", url);
        });
    });

    //PEDIDOS
    async function enviarCambioEstado(form) {
        const res = await postForm(form, { cambiar_estado: "1" });
        if (!res.ok) return;

        const select = form.querySelector('select[name="nuevo_estado"]');
        const nuevoEstado = select.value;
        const badge = form.closest(".card")?.querySelector(".badge");

        if (badge && nuevoEstado) {
            badge.className = "badge";
            const clases = {
                "Pendiente": ["bg-warning", "text-dark"],
                "En preparacion": ["bg-info", "text-dark"],
                "Entregado": ["bg-success"],
                "Cancelado": ["bg-danger"]
            };
            badge.classList.add(...(clases[nuevoEstado] || ["bg-secondary"]));
            badge.textContent = nuevoEstado;
        }

        select.value = "";
        flash(form);
    }

    document.querySelectorAll(".form-cambiar-estado").forEach(form => {
        form.addEventListener("submit", function(e) {
            e.preventDefault();
            enviarCambioEstado(this);
        });
    });

    function escapeHtml(text) {
        if (!text) return "";
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function actualizarDOMPedidos(pedidos) {
        const contenedor = document.getElementById("contenedor-pedidos");
        if (!contenedor || !Array.isArray(pedidos)) return;

        if (pedidos.length === 0) {
            if (!contenedor.querySelector("[data-id-pedido]")) {
                contenedor.innerHTML = '<div class="alert alert-secondary text-center">Todavía no hay pedidos registrados.</div>';
            }
            return;
        }

        contenedor.querySelector(".alert-secondary")?.remove();

        pedidos.forEach(ped => {
            const idPedido = String(ped.id_pedido);
            const tarjetaExistente = contenedor.querySelector(`[data-id-pedido="${idPedido}"]`);

            let badgeColor = "bg-secondary";
            if (ped.estado_pedido === "Pendiente") badgeColor = "bg-warning text-dark";
            else if (ped.estado_pedido === "En preparacion") badgeColor = "bg-info text-dark";
            else if (ped.estado_pedido === "Entregado") badgeColor = "bg-success";
            else if (ped.estado_pedido === "Cancelado") badgeColor = "bg-danger";

            if (tarjetaExistente) {
                const badge = tarjetaExistente.querySelector(".badge");
                if (badge && badge.textContent.trim() !== ped.estado_pedido) {
                    badge.className = `badge ${badgeColor}`;
                    badge.textContent = ped.estado_pedido;
                }
                return;
            }

            let fechaFormateada = ped.fecha_pedido || "";
            const partes = fechaFormateada.split(" ");
            if (partes.length === 2) {
                const f = partes[0].split("-");
                const h = partes[1].split(":");
                fechaFormateada = `${f[2]}/${f[1]} ${h[0]}:${h[1]}`;
            }

            const entreCalles = ped.entre_calles_pedido
                ? ` (${escapeHtml(ped.entre_calles_pedido)})`
                : "";

            const items = Array.isArray(ped.detalles) ? ped.detalles : [];
            const detallesHtml = items.length
                ? `<ul class="list-group list-group-flush mb-2 small">${
                    items.map(item => `
                        <li class="list-group-item px-0 py-1">
                            <strong>${escapeHtml(item.cantidad_pedido)}x</strong> ${escapeHtml(item.descripcion_pedido_vendido)}
                        </li>
                    `).join("")
                }</ul>`
                : "";

            const nuevaTarjeta = document.createElement("div");
            nuevaTarjeta.className = "card shadow-sm";
            nuevaTarjeta.setAttribute("data-id-pedido", idPedido);
            nuevaTarjeta.innerHTML = `
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Pedido #${escapeHtml(idPedido)}</strong> — ${escapeHtml(ped.nombre_cliente)}
                        <div class="text-muted small">${escapeHtml(fechaFormateada)} hs</div>
                    </div>
                    <span class="badge ${badgeColor}">${escapeHtml(ped.estado_pedido)}</span>
                </div>
                <div class="card-body py-2">
                    <p class="mb-1 small"><strong>📍 Dirección:</strong> ${escapeHtml(ped.direccion_entrega_pedido)}${entreCalles}</p>
                    <p class="mb-2 small"><strong>💳 Pago:</strong> ${escapeHtml(ped.metodo_pago_pedido)} | <strong>Total: $${Number(ped.total_pedido || 0).toLocaleString("es-AR", { maximumFractionDigits: 0 })}</strong></p>
                    ${detallesHtml}
                    ${ped.observaciones_pedido ? `<div class="alert alert-warning py-1 px-2 small mb-2"><strong>Nota:</strong> ${escapeHtml(ped.observaciones_pedido)}</div>` : ""}
                    <form method="POST" class="d-flex gap-2 mt-2 form-cambiar-estado">
                        <input type="hidden" name="id_pedido" value="${escapeHtml(idPedido)}">
                        <select name="nuevo_estado" class="form-select form-select-sm">
                            <option value="" disabled selected hidden>Cambiar estado...</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="En preparacion">En preparación</option>
                            <option value="Entregado">Entregado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                        <button type="submit" name="cambiar_estado" class="btn btn-dark btn-sm">Guardar</button>
                    </form>
                </div>
            `;

            const formNuevo = nuevaTarjeta.querySelector(".form-cambiar-estado");
            formNuevo.addEventListener("submit", function(e) {
                e.preventDefault();
                enviarCambioEstado(this);
            });

            contenedor.prepend(nuevaTarjeta);
        });
    }

   async function verificarNuevosPedidos() {
        try {
            const res = await fetch("../obtener_pedidos_nuevos.php", {
                cache: "no-store",
                credentials: "same-origin"
            });
            if (!res.ok) return;

            const tipo = res.headers.get("content-type") || "";
            if (!tipo.includes("application/json")) return;

            const data = await res.json();
            if (data && data.ok) {
                actualizarDOMPedidos(data.pedidos);
            }
        } catch (err) {
            console.error("Error al actualizar pedidos en segundo plano:", err);
        }
    }
    setInterval(verificarNuevosPedidos, 10000);

    // --- MENÚ: STOCK ---
    document.querySelectorAll(".form-toggle-stock").forEach(form => {
        form.addEventListener("submit", async function(e) {
            e.preventDefault();
            const res = await postForm(this, { toggle_stock: "1" });
            if (!res.ok) return;

            const boton = this.querySelector("button");
            const idProd = this.getAttribute("data-id-producto");
            const inputEstado = this.querySelector('input[name="estado_actual"]');
            const estabaActivo = inputEstado.value === "1";

            inputEstado.value = estabaActivo ? "0" : "1";
            boton.textContent = estabaActivo ? "Activar" : "Pausar (Sin stock)";
            boton.className = estabaActivo
                ? `btn btn-sm btn-success btn-stock-${idProd}`
                : `btn btn-sm btn-outline-danger btn-stock-${idProd}`;
        });
    });

    // --- MENÚ: PRECIOS Y NUEVAS OPCIONES ---
    document.querySelectorAll(".card-body form:not(.form-toggle-stock):not(.form-foto):not(#form-crear-producto):not(.form-eliminar-producto):not(.form-eliminar-presentacion)").forEach(form => {
        form.addEventListener("submit", async function(e) {
            e.preventDefault();
            const extra = {};
            if (e.submitter && e.submitter.name) extra[e.submitter.name] = e.submitter.value || "1";

            const esNuevaOpcion = !!(e.submitter && e.submitter.name === "agregar_presentacion");
            const res = await postForm(this, extra);
            if (!res.ok) return;

            if (esNuevaOpcion) {
                this.reset();
                const urlLista = new URL(window.location.href);
                urlLista.searchParams.set("tab", "menu");
                const html = await (await fetch(urlLista.toString())).text();
                const doc = new DOMParser().parseFromString(html, "text/html");
                const nuevaLista = doc.querySelector("#contenedor-lista-productos");
                const listaActual = document.querySelector("#contenedor-lista-productos");
                if (nuevaLista && listaActual) listaActual.innerHTML = nuevaLista.innerHTML;
                return;
            }

            flash(this);
        });
    });

    // --- MENÚ: FOTO DE PRODUCTO ---
    document.querySelectorAll(".form-foto").forEach(form => {
        form.addEventListener("submit", async function(e) {
            e.preventDefault();
            const extra = e.submitter && e.submitter.name ? { [e.submitter.name]: e.submitter.value || "1" } : { actualizar_foto: "1" };
            const res = await postForm(this, extra);
            if (!res.ok) return;

            const archivo = this.querySelector('input[type="file"]')?.files?.[0];
            if (archivo) {
                const reader = new FileReader();
                reader.onload = ev => {
                    const actual = this.querySelector("img") || this.querySelector("div");
                    if (!actual) return;
                    if (actual.tagName === "DIV") {
                        const img = document.createElement("img");
                        img.alt = "Foto";
                        img.style.cssText = "width: 48px; height: 48px; object-fit: cover; border-radius: 8px;";
                        img.src = ev.target.result;
                        actual.replaceWith(img);
                    } else {
                        actual.src = ev.target.result;
                    }
                };
                reader.readAsDataURL(archivo);
            }

            flash(this);
        });
    });

   // --- MENÚ: BORRAR OPCIÓN / PRODUCTO ---
    document.addEventListener("submit", async function(e) {
        const btn = e.submitter;
        const form = btn?.closest("form") || e.target.closest("form");
        if (!btn || !form) return;

        if (btn.name === "eliminar_presentacion") {
            e.preventDefault();
            const idPres = form.querySelector('input[name="id_presentacion"]')?.value;
            if (!idPres) {
                console.warn("Falta id_presentacion en la opción. Recargá la página si la creaste recién.");
                return;
            }

            const fd = new FormData(form);
            fd.set("id_presentacion", idPres);
            fd.append("eliminar_presentacion", "1");

            const res = await fetch(urlActual, { method: "POST", body: fd });
            if (!res.ok) return;

            form.style.opacity = "0";
            flash(form, "#f8d7da", 300);
            setTimeout(() => form.remove(), 300);
        }

        if (btn.name === "eliminar_producto") {
            e.preventDefault();
            const idProd = form.querySelector('input[name="id_producto"]')?.value || "";
            const card = (idProd && document.querySelector(`.card-prod-${idProd}`)) || form.closest(".card");
            const res = await postForm(form, { eliminar_producto: "1" });
            if (!res.ok) return;
            if (card) {
                card.style.opacity = "0";
                flash(card, "#f8d7da", 400);
                setTimeout(() => card.remove(), 400);
            }
        }
    });

    // --- MENÚ: CREAR PRODUCTO ---
    const formCrearProducto = document.getElementById("form-crear-producto");
    if (formCrearProducto) {
        let enviandoProducto = false;

        formCrearProducto.addEventListener("submit", async function(e) {
            e.preventDefault();
            if (enviandoProducto) return;
            enviandoProducto = true;

            try {
                const res = await postForm(this, { agregar_producto: "1" });
                const data = await res.json();
                if (!res.ok || !data.ok) return;

                this.reset();
                const collapseEl = document.getElementById("formNuevoProducto");
                if (collapseEl && window.bootstrap) bootstrap.Collapse.getInstance(collapseEl)?.hide();

                const urlLista = new URL(window.location.href);
                urlLista.searchParams.set("tab", "menu");
                const html = await (await fetch(urlLista.toString())).text();
                const doc = new DOMParser().parseFromString(html, "text/html");
                const nuevaLista = doc.querySelector("#contenedor-lista-productos");
                const listaActual = document.querySelector("#contenedor-lista-productos");
                if (nuevaLista && listaActual) {
                    listaActual.style.opacity = "0.4";
                    listaActual.innerHTML = nuevaLista.innerHTML;
                    listaActual.style.opacity = "1";
                }
            } finally {
                enviandoProducto = false;
            }
        });
    }

    // --- INFORMES: FILTRAR POR MES ---
    document.addEventListener("submit", async function(e) {
        const form = e.target;
        if (!form || form.id !== "form-filtro-informe") return;
        e.preventDefault();

        const params = new URLSearchParams(new FormData(form)).toString();
        const html = await (await fetch(`${window.location.pathname}?${params}`)).text();
        const doc = new DOMParser().parseFromString(html, "text/html");

        const nuevoInforme = doc.querySelector("#contenedor-informe");
        const informeActual = document.querySelector("#contenedor-informe");
        if (nuevoInforme && informeActual) informeActual.innerHTML = nuevoInforme.innerHTML;
    });
});
</script>
</body>
</html>