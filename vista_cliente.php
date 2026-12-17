<?php
require_once 'clases/Conexion.php';
require_once 'clases/Categoria.php'; 
require_once 'clases/Producto.php'; 

$conexionObj = new Conexion();
$pdo = $conexionObj->getConexion();

$categoriaObj = new Categoria($pdo);
$categoria = $categoriaObj->obtenerTodas();

$productoObj  = new Producto($pdo);
$menu = $productoObj->obtenerMenuDisponible();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>

<?php include 'includes/header_vc.php'; ?>

<!-- Barra pegajosa de categorías -->
<nav class="bg-white shadow-sm sticky-top py-2 px-3 nav-categorias">
    <?php foreach ($categoria as $cat): ?>
        <?php if (!empty($menu[$cat['id_categoria']])): ?>
            <a href="javascript:void(0);" onclick="irACategoria(<?= $cat['id_categoria'] ?>)" class="btn btn-outline-primary btn-sm rounded-pill me-1 fw-semibold">
                <?= htmlspecialchars($cat['nombre_categoria']) ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<!-- Catálogo -->
<main class="container my-3" style="max-width: 720px;">
    <?php foreach ($categoria as $cat): ?>
    <?php $catId = $cat['id_categoria']; ?>
    <?php if (!empty($menu[$catId])): ?>
    <section id="cat-<?= $catId ?>" class="mb-4 pt-2">
        <h2 class="h5 fw-bold border-bottom pb-2 mb-3 text-uppercase text-secondary">
            <?= htmlspecialchars($cat['nombre_categoria']) ?>
        </h2>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($menu[$catId] as $prod): ?>
            <div class="card card-producto p-3">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div class="flex-grow-1">
                        <h3 class="h6 fw-bold mb-1"><?= htmlspecialchars($prod['nombre_producto']) ?></h3>
                        <?php if (!empty($prod['descripcion_producto'])): ?>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($prod['descripcion_producto']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($prod['imagen_producto']) && $prod['imagen_producto'] !== 'sin_foto.jpg' && file_exists('assets/img/' . $prod['imagen_producto'])): ?>
                    <img src="assets/img/<?= htmlspecialchars($prod['imagen_producto']) ?>" 
                    alt="<?= htmlspecialchars($prod['nombre_producto']) ?>" 
                    style="width: 85px; height: 85px; object-fit: cover; border-radius: 10px; flex-shrink: 0;">
                    <?php endif; ?>
                </div>

                <!-- Botones de presentaciones (Media/Entera, 1/2 Docena/Docena, etc.) -->
                <div class="d-flex flex-wrap gap-2 mt-1">
                    <?php foreach ($prod['opciones'] as $op): ?>
                    <button type="button" 
                        class="btn btn-opcion btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                        data-id-prod="<?= $prod['id_producto'] ?>"
                        data-id-pres="<?= $op['id_presentacion'] ?>"
                        data-nombre-prod="<?= htmlspecialchars($prod['nombre_producto']) ?>"
                        data-nombre-pres="<?= htmlspecialchars($op['nombre_presentacion']) ?>"
                        data-precio="<?= $op['precio_presentacion'] ?>"
                        onclick="toggleProductoCarrito(this)">
                        <i class="bi bi-cart-plus"></i> 
                        <span class="texto-btn"><?= htmlspecialchars($op['nombre_presentacion']) ?> — $<?= number_format($op['precio_presentacion'], 0, ',', '.') ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <?php endforeach; ?>
</main>
<div id="barraCarrito" class="barra-carrito" data-bs-toggle="modal" data-bs-target="#modalCarrito">
    <div class="d-flex align-items-center gap-2">
        <span><i class="bi bi-bag-check-fill me-1"></i>Ver pedido (<strong id="cantidadTotal">0</strong>)</span>
        <span class="total-barra" id="precioTotalBarra">$0</span>
    </div>
</div>

<!-- Modal del Carrito y Checkout -->
<div class="modal fade" id="modalCarrito" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header header-aldena">
                <h5 class="modal-title"><i class="bi bi-cart3"></i> Tu Pedido - Aldana Delivery</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Lista de ítems -->
                <div id="listaCarrito" class="mb-3"></div>

                <div class="alert alert-success py-2 d-flex justify-content-between align-items-center">
                    <span>Envío: <strong>GRATIS</strong></span>
                    <span class="fs-5 fw-bold">Total: <span id="precioTotalModal">$0</span></span>
                </div>

                <hr>
                <!-- Formulario de datos del cliente -->
                <form id="formPedido">
                    <div class="mb-2">
                        <label for="nombre_cliente" class="form-label small fw-bold">Tu Nombre *</label>
                        <input type="text" id="nombre_cliente" class="form-control" placeholder="Ej: Lucía" oninput="this.value = this.value.replace(/[0-9]/g, '')" required>
                    </div>
                    <div class="mb-2">
                        <label for="direccion_entrega_pedido" class="form-label small fw-bold">Dirección de entrega *</label>
                        <input type="text" id="direccion_entrega_pedido" class="form-control" placeholder="Calle y número" required>
                    </div>
                    <div class="mb-2">
                        <label for="entre_calles_pedido" class="form-label small fw-bold">Entre calles (opcional)</label>
                        <input type="text" id="entre_calles_pedido" class="form-control" placeholder="Ej: Entre Urquiza y 25 de Mayo">
                    </div>
                    <div class="mb-2">
                        <label for="metodo_pago_pedido" class="form-label small fw-bold">Forma de pago *</label>
                        <select id="metodo_pago_pedido" class="form-select" required>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="observaciones_pedido" class="form-label small fw-bold">Aclaraciones (gustos de empanadas, sin cebolla, etc.)</label>
                        <textarea id="observaciones_pedido" class="form-control" rows="2" placeholder="Ej: 3 de carne y 3 de jamón y queso"></textarea>
                    </div>

                    <!-- AHORA (Usa la clase del CSS adaptada al azul institucional) -->
                    <button type="submit" id="btnConfirmar" class="btn btn-confirmar-pedido text-white w-100 py-2 fw-bold fs-6">
                        <i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // REEMPLAZAR POR EL WHATSAPP REAL DEL LOCAL (código país + área sin 0 ni 15)
    const TELEFONO_LOCAL = '5493884406261'; 

    let carrito = [];

    function formatoPesos(valor) {
        return '$' + valor.toLocaleString('es-AR');
    }

    // Función principal de Toggle (Seleccionar / Arrepentirse) con azul institucional
    function toggleProductoCarrito(btn) {
        const idProd = btn.getAttribute('data-id-prod');
        const idPres = btn.getAttribute('data-id-pres');
        const nombreProd = btn.getAttribute('data-nombre-prod');
        const nombrePres = btn.getAttribute('data-nombre-pres');
        const precio_presentacion = parseFloat(btn.getAttribute('data-precio'));

        const estaSeleccionado = btn.classList.contains('seleccionado');

        if (!estaSeleccionado) {
            // --- 1. LO AGREGAMOS AL PEDIDO ---
            agregarAlCarritoLogica(idProd, idPres, nombreProd, nombrePres, precio_presentacion);

            // Cambiamos visualmente el botón al azul institucional con tilde
            btn.classList.remove('btn-opcion');
            btn.classList.add('text-white', 'seleccionado');
            btn.style.backgroundColor = 'var(--azul-oscuro)';
            btn.style.borderColor = 'var(--azul-oscuro)';

            btn.innerHTML = `<i class="bi bi-check2-circle fs-6"></i> <span>${nombrePres} — $${precio_presentacion.toLocaleString('es-AR')} (Agregado)</span>`;

        } else {
            // --- 2. SE ARREPINTIÓ: LO QUITAMOS ---
            removerDelCarritoPorPresentacion(idPres);

            // Devolvemos el botón a su estado original celeste
            btn.classList.remove('text-white', 'seleccionado');
            btn.classList.add('btn-opcion');
            btn.style.backgroundColor = '';
            btn.style.borderColor = '';

            btn.innerHTML = `<i class="bi bi-cart-plus"></i> <span class="texto-btn">${nombrePres} — $${precio_presentacion.toLocaleString('es-AR')}</span>`;
        }
    }

    function agregarAlCarritoLogica(idProducto, idPresentacion, nombreProducto, nombrePresentacion, precio_presentacion) {
        const index = carrito.findIndex(item => item.id_presentacion == idPresentacion);
        if (index !== -1) {
            carrito[index].cantidad++;
        } else {
            carrito.push({
                id_producto: idProducto,
                id_presentacion: idPresentacion,
                descripcion_producto: `${nombreProducto} - ${nombrePresentacion}`,
                precio_presentacion: precio_presentacion,
                cantidad: 1
            });
        }
        actualizarVistaCarrito();
    }

    function removerDelCarritoPorPresentacion(idPresentacion) {
        carrito = carrito.filter(item => item.id_presentacion != idPresentacion);
        actualizarVistaCarrito();
        if (carrito.length === 0) {
            const modalElement = document.getElementById('modalCarrito');
            const modalBootstrap = bootstrap.Modal.getInstance(modalElement);
            if (modalBootstrap) {
                modalBootstrap.hide();
            }
        }
    }

    function cambiarCantidad(index, delta) {
        if (carrito[index].cantidad + delta <= 0) {
            return;
        }
        carrito[index].cantidad += delta;
        actualizarVistaCarrito();
    }

    function actualizarVistaCarrito() {
        const barra = document.getElementById('barraCarrito');
        const lista = document.getElementById('listaCarrito');
        let totalUnidades = 0;
        let totalPlata = 0;

        lista.innerHTML = '';

        carrito.forEach((item, idx) => {
            const subtotal = item.precio_presentacion * item.cantidad;
            totalUnidades += item.cantidad;
            totalPlata += subtotal;

            lista.innerHTML += `
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div class="me-2">
                        <div class="fw-semibold small">${item.descripcion_producto}</div>
                        <div class="text-muted small">${formatoPesos(item.precio_presentacion)} c/u</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cambiarCantidad(${idx}, -1)">-</button>
                        <span class="fw-bold">${item.cantidad}</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cambiarCantidad(${idx}, 1)">+</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removerDelCarritoPorPresentacion('${item.id_presentacion}')" title="Eliminar producto">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });

        document.getElementById('cantidadTotal').innerText = totalUnidades;
        document.getElementById('precioTotalBarra').innerText = formatoPesos(totalPlata);
        document.getElementById('precioTotalModal').innerText = formatoPesos(totalPlata);

        barra.style.display = totalUnidades > 0 ? 'block' : 'none';
        sincronizarBotonesCatalogo();
    }

    // Sincroniza visualmente los botones del catálogo si se modifica o borra algo desde el modal
    function sincronizarBotonesCatalogo() {
        const botones = document.querySelectorAll('.btn-opcion, button.seleccionado');
        botones.forEach(btn => {
            const idPres = btn.getAttribute('data-id-pres');
            if (!idPres) return;

            const estaEnCarrito = carrito.some(item => item.id_presentacion == idPres);
            const nombrePres = btn.getAttribute('data-nombre-pres');
            const precio_presentacion = parseFloat(btn.getAttribute('data-precio') || 0);

            if (!estaEnCarrito && btn.classList.contains('seleccionado')) {
                btn.classList.remove('text-white', 'seleccionado');
                btn.classList.add('btn-opcion');
                btn.style.backgroundColor = '';
                btn.style.borderColor = '';
                btn.innerHTML = `<i class="bi bi-cart-plus"></i> <span class="texto-btn">${nombrePres} — $${precio_presentacion.toLocaleString('es-AR')}</span>`;
            }
        });
    }

    // Enviar pedido a PHP -> MySQL -> WhatsApp
    document.getElementById('formPedido').addEventListener('submit', async function(e) {
        e.preventDefault();
        if (carrito.length === 0) return alert('El carrito está vacío.');

        const btn = document.getElementById('btnConfirmar');
        btn.disabled = true;
        btn.innerText = 'Guardando pedido...';

        const datosPedido = {
            nombre_cliente: document.getElementById('nombre_cliente').value.trim(),
            direccion_entrega_pedido: document.getElementById('direccion_entrega_pedido').value.trim(),
            entre_calles_pedido: document.getElementById('entre_calles_pedido').value.trim(),
            metodo_pago_pedido: document.getElementById('metodo_pago_pedido').value,
            observaciones_pedido: document.getElementById('observaciones_pedido').value.trim(),
            items: carrito
        };

        try {
            const respuesta = await fetch('guardar_pedido.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datosPedido)
            });
            const resultado = await respuesta.json();

            if (resultado.ok) {
                // Armar mensaje formateado para WhatsApp
                let texto = `*NUEVO PEDIDO #${resultado.id_pedido}*\n`;
                texto += `*Cliente:* ${datosPedido.nombre_cliente}\n`;
                texto += `*Dirección:* ${datosPedido.direccion_entrega_pedido}`;
                if (datosPedido.entre_calles_pedido) texto += ` (${datosPedido.entre_calles_pedido})`;
                texto += `\n*Pago:* ${datosPedido.metodo_pago_pedido}\n\n`;
                texto += `*Detalle:*\n`;
                carrito.forEach(it => {
                    texto += `• ${it.cantidad}x ${it.descripcion_producto} (${formatoPesos(it.precio_presentacion * it.cantidad)})\n`;
                });
                if (datosPedido.observaciones_pedido) {
                    texto += `\n*Notas:* ${datosPedido.observaciones_pedido}\n`;
                }
                texto += `\n*Envío:* Gratis\n`;
                texto += `*TOTAL: ${formatoPesos(resultado.total_pedido)}*`;

                // Limpiamos el teléfono de cualquier carácter que no sea número
                const telefonoLimpio = TELEFONO_LOCAL.replace(/\D/g, '');
                const urlWa = `https://wa.me/${telefonoLimpio}?text=${encodeURIComponent(texto)}`;
                
                // Limpiar carrito, cerrar modal y abrir WhatsApp en pestaña limpia
                carrito = [];
                actualizarVistaCarrito();
                
                // Opcional: Cerrar el modal de Bootstrap automáticamente
                const modalElement = document.getElementById('modalCarrito');
                const modalBootstrap = bootstrap.Modal.getInstance(modalElement);
                if (modalBootstrap) modalBootstrap.hide();

                // Restaurar botón
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp';

                // Abrir chat de WhatsApp
                window.open(urlWa, '_blank');
            } else {
                alert('Error al guardar el pedido: ' + resultado.error);
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp';
            }
        } catch (err) {
            alert('Error de conexión con el servidor.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp';
        }
    });
    function irACategoria(idCat) {
        const seccion = document.getElementById('cat-' + idCat);
        if (seccion) {
            seccion.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    window.addEventListener("scroll", function () {
    const barraNombre = document.getElementById("nombreFijoScroll");
    if (!barraNombre) return;
    if (window.scrollY > 90) {
        barraNombre.classList.add("visible");
    } else {
        barraNombre.classList.remove("visible");
    }
}, { passive: true });
</script>
<?php include 'includes/footer_vc.php'; ?>
</body>
</html>