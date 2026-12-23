<?php
$categoriasManual     = (isset($categorias) && is_array($categorias)) ? $categorias : [];
$listaProductosManual = (isset($listaProductos) && is_array($listaProductos)) ? $listaProductos : [];

if (empty($listaProductosManual) && isset($pdo)) {
    require_once __DIR__ . '/../clases/Producto.php';
    $datosCatalogoManual  = (new Producto($pdo))->obtenerCatalogoAdmin();
    $categoriasManual     = $datosCatalogoManual['categorias'] ?? $categoriasManual;
    $listaProductosManual = $datosCatalogoManual['listaProductos'] ?? [];
}

$catalogoJson = json_encode(array_values($listaProductosManual), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?>
<div class="modal fade" id="modalPedidoManual" tabindex="-1" aria-labelledby="tituloPedidoManual" aria-hidden="true"
     data-catalogo="<?= htmlspecialchars($catalogoJson ?: '[]', ENT_QUOTES, 'UTF-8') ?>">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="formPedidoManual" class="modal-content modal-pedido-manual-content">
            <div class="modal-header modal-pedido-manual-header">
                <h5 class="modal-title" id="tituloPedidoManual">Cargar pedido manual</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="manualCliente" class="form-label small fw-semibold">Nombre del cliente</label>
                        <input type="text" id="manualCliente" name="nombre_cliente" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label for="manualMetodoPago" class="form-label small fw-semibold">Método de pago</label>
                        <select id="manualMetodoPago" name="metodo_pago_pedido" class="form-select form-select-sm">
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                        </select>
                    </div>
                </div>

                <div class="p-3 mb-3 modal-pedido-manual-box">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label for="manualCategoria" class="form-label small fw-semibold">Categoría</label>
                            <select id="manualCategoria" class="form-select form-select-sm">
                                <?php foreach ($categoriasManual as $cat): ?>
                                    <option value="<?= (int)$cat['id_categoria'] ?>">
                                        <?= htmlspecialchars($cat['nombre_categoria']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="manualProducto" class="form-label small fw-semibold">Producto</label>
                            <select id="manualProducto" class="form-select form-select-sm"></select>
                        </div>

                        <div class="col-md-3">
                            <label for="manualPresentacion" class="form-label small fw-semibold">Presentación</label>
                            <select id="manualPresentacion" name="id_presentacion" class="form-select form-select-sm"></select>
                        </div>

                        <div class="col-md-2">
                            <label for="manualCantidad" class="form-label small fw-semibold">Cant.</label>
                            <input type="number" id="manualCantidad" name="cantidad" class="form-control form-control-sm" value="1" min="1">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center fw-bold mb-3 px-1">
                    <span>Total del pedido:</span>
                    <span id="manualTotalTexto">$0</span>
                </div>

                <div>
                    <label for="manualObservaciones" class="form-label small fw-semibold">Observaciones</label>
                    <textarea id="manualObservaciones" name="observaciones_pedido" rows="2" class="form-control form-control-sm"
                              placeholder="Ej: Sin cebolla, timbre 2B..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnGuardarPedidoManual" class="btn btn-aldena btn-sm">Guardar pedido</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('modalPedidoManual');
    const formEl = document.getElementById('formPedidoManual');
    const selCat = document.getElementById('manualCategoria');
    const selProd = document.getElementById('manualProducto');
    const selPres = document.getElementById('manualPresentacion');
    const inputCant = document.getElementById('manualCantidad');
    const totalEl = document.getElementById('manualTotalTexto');
    const btnGuardar = document.getElementById('btnGuardarPedidoManual');

    if (!modalEl || !formEl || !selCat || !selProd || !selPres || !inputCant) return;

    let catalogoManual = [];
    try {
        catalogoManual = JSON.parse(modalEl.dataset.catalogo || '[]');
    } catch {
        catalogoManual = [];
    }

    const formatoPesos = (n) => '$' + Number(n || 0).toLocaleString('es-AR');
    const toArray = (v) => Array.isArray(v) ? v : (v && typeof v === 'object' ? Object.values(v) : []);

    function leerIdCategoria(prod) {
        if (prod?.id_categoria !== undefined && prod?.id_categoria !== null) {
            return Number(prod.id_categoria);
        }
        const catSel = selCat.selectedOptions[0]?.textContent.trim().toLowerCase() || '';
        const catProd = String(prod?.nombre_categoria || '').trim().toLowerCase();
        return (catSel && catProd === catSel) ? Number(selCat.value) : -1;
    }

    function cargarProductos() {
        const idCat = Number(selCat.value || 0);
        const productos = toArray(catalogoManual).filter((p) => leerIdCategoria(p) === idCat);

        selProd.innerHTML = '';
        if (productos.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Sin productos en esta categoría';
            selProd.appendChild(opt);
            cargarPresentaciones();
            return;
        }

        productos.forEach((prod) => {
            const opt = document.createElement('option');
            opt.value = String(prod.id_producto ?? '');
            opt.textContent = prod.nombre_producto ?? 'Producto sin nombre';
            selProd.appendChild(opt);
        });

        cargarPresentaciones();
    }

    function cargarPresentaciones() {
        const idProd = Number(selProd.value || 0);
        const prod = toArray(catalogoManual).find((p) => Number(p?.id_producto) === idProd);
        const opciones = toArray(prod?.presentaciones ?? prod?.opciones);

        selPres.innerHTML = '';
        if (!prod || opciones.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.dataset.precio = '0';
            opt.textContent = 'Sin presentaciones';
            selPres.appendChild(opt);
            actualizarTotalManual();
            return;
        }

        opciones.forEach((op) => {
            const precio = Number(op?.precio ?? op?.precio_presentacion ?? 0);
            const opt = document.createElement('option');
            opt.value = String(op?.id_presentacion ?? '');
            opt.dataset.precio = String(precio);
            opt.textContent = `${op?.nombre_presentacion ?? 'Opción'} (${formatoPesos(precio)})`;
            selPres.appendChild(opt);
        });

        actualizarTotalManual();
    }

    function actualizarTotalManual() {
        const precio = Number(selPres.selectedOptions[0]?.dataset.precio || 0);
        const cant = Math.max(1, parseInt(inputCant.value, 10) || 1);
        if (totalEl) totalEl.textContent = formatoPesos(precio * cant);
    }

    selCat.addEventListener('change', cargarProductos);
    selProd.addEventListener('change', cargarPresentaciones);
    selPres.addEventListener('change', actualizarTotalManual);
    inputCant.addEventListener('input', actualizarTotalManual);

    if (!modalEl.dataset.blurBound) {
        modalEl.dataset.blurBound = '1';
        modalEl.addEventListener('hide.bs.modal', () => {
            if (document.activeElement && modalEl.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
    }

    cargarProductos();

    formEl.addEventListener('submit', async (e) => {
        e.preventDefault();

        const idPres = Number(selPres.value || 0);
        const cantidad = Math.max(1, parseInt(inputCant.value, 10) || 1);
        const nombreCliente = formEl.nombre_cliente.value.trim();

        if (!idPres || !nombreCliente) {
            alert('Completá el cliente y seleccioná una presentación válida.');
            return;
        }

        if (btnGuardar) btnGuardar.disabled = true;

        try {
            const resp = await fetch('../guardar_pedido_manual.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    nombre_cliente: nombreCliente,
                    metodo_pago_pedido: formEl.metodo_pago_pedido.value,
                    observaciones_pedido: formEl.observaciones_pedido.value.trim(),
                    items: [{ id_presentacion: idPres, cantidad }]
                })
            });

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo guardar el pedido manual.');
            }

            if (document.activeElement && modalEl.contains(document.activeElement)) {
                document.activeElement.blur();
            }
            bootstrap.Modal.getInstance(modalEl)?.hide();
            formEl.reset();
            cargarProductos();
            location.reload();
        } catch (err) {
            alert(err.message || 'Error al guardar el pedido manual.');
        } finally {
            if (btnGuardar) btnGuardar.disabled = false;
        }
    });
});
</script>