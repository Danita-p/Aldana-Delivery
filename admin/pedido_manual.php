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

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('modalPedidoManual');
    const formEl = document.getElementById('formPedidoManual');
    const selCat = document.getElementById('manualCategoria');
    const selProd = document.getElementById('manualProducto');
    const selPres = document.getElementById('manualPresentacion');
    const inputCant = document.getElementById('manualCantidad');
    const bloqueMedia = document.getElementById('bloqueMediaPizza');
    const selProd2 = document.getElementById('manualProductoMitad2');
    const selPres2 = document.getElementById('manualPresentacionMitad2');
    const btnAgregar = document.getElementById('btnAgregarItemManual');
    const avisoEl = document.getElementById('manualAvisoError');
    const listaEl = document.getElementById('manualListaItems');
    const totalEl = document.getElementById('manualTotalTexto');
    const btnGuardar = document.getElementById('btnGuardarPedidoManual');
    const bloqueCant = document.getElementById('bloqueCantidadManual');

    if (!modalEl || !formEl || !selCat || !selProd || !selPres || !inputCant || !listaEl) return;

    let catalogoManual = [];
    try {
        catalogoManual = JSON.parse(modalEl.dataset.catalogo || '[]');
    } catch {
        catalogoManual = [];
    }

    const itemsPedido = [];
    const formatoPesos = (n) => '$' + Number(n || 0).toLocaleString('es-AR');
    const toArray = (v) => Array.isArray(v) ? v : (v && typeof v === 'object' ? Object.values(v) : []);
    const esMedia = (txt) => /media|1\/2|mitad/i.test(String(txt || ''));
    const opcionesDe = (prod) => toArray(prod?.presentaciones ?? prod?.opciones);

    function mostrarAviso(msg) {
        if (!avisoEl) return;
        avisoEl.textContent = msg || '';
        avisoEl.classList.toggle('d-none', !msg);
    }

    function leerIdCategoria(prod) {
        return (prod?.id_categoria !== undefined && prod?.id_categoria !== null)
            ? Number(prod.id_categoria)
            : -1;
    }

    function poblarSelectPresentaciones(selectEl, opciones, textoDefault) {
        selectEl.innerHTML = `<option value="">${textoDefault}</option>`;
        if (!opciones.length) {
            selectEl.disabled = true;
            return;
        }
        opciones.forEach((op) => {
            const precio = Number(op?.precio ?? op?.precio_presentacion ?? 0);
            const nombre = String(op?.nombre_presentacion ?? textoDefault);
            const opt = document.createElement('option');
            opt.value = String(op?.id_presentacion ?? '');
            opt.dataset.precio = String(precio);
            opt.dataset.nombre = nombre;
            opt.textContent = `${nombre} (${formatoPesos(precio)})`;
            selectEl.appendChild(opt);
        });
        selectEl.disabled = false;
    }

    function ocultarBloqueMedia() {
        bloqueMedia?.classList.add('d-none');
        if (selProd2) {
            selProd2.innerHTML = '<option value="">Seleccioná producto...</option>';
            selProd2.value = '';
        }
        if (selPres2) {
            selPres2.innerHTML = '<option value="">Seleccioná opción...</option>';
            selPres2.disabled = true;
        }
    }

    function resetearSelectorItems() {
        selCat.value = '';
        selProd.innerHTML = '<option value="">Seleccioná producto...</option>';
        selProd.disabled = true;
        selPres.innerHTML = '<option value="">Seleccioná opción...</option>';
        selPres.disabled = true;
        inputCant.value = '1';
        bloqueCant?.classList.remove('d-none');
        ocultarBloqueMedia();
        mostrarAviso('');
        renderListaYTotal();
    }

    //si es media pizza exige la otra mitad
    function evaluarItemActual({ estrictoMedia = false } = {}) {
        const idPres1 = Number(selPres.value || 0);
        const cant = Math.max(1, parseInt(inputCant.value, 10) || 1);
        const opt1 = selPres.selectedOptions[0];
        const nombreProd1 = selProd.selectedOptions[0]?.textContent?.trim() || '';
        const nombrePres1 = opt1?.dataset.nombre || '';
        const precio1 = Number(opt1?.dataset.precio || 0);

        if (!idPres1) {
            return { ok: false, motivo: 'Seleccioná categoría, producto y presentación.' };
        }

        if (esMedia(nombrePres1)) {
            const idPres2 = Number(selPres2?.value || 0);
            const opt2 = selPres2?.selectedOptions[0];
            const nombreProd2 = selProd2?.selectedOptions[0]?.textContent?.trim() || '';
            const precio2 = Number(opt2?.dataset.precio || 0);

            if (!idPres2) {
                return {
                    ok: false,
                    esMediaIncompleta: true,
                    motivo: 'Completá el segundo producto y su presentación de media para formar una pizza entera.'
                };
            }

            return {
                ok: true,
                item: {
                    id_presentacion: idPres1,
                    cantidad: cant,
                    precio_unitario: precio1 + precio2,
                    texto: `1/2 ${nombreProd1} + 1/2 ${nombreProd2}`,
                    mitad_2: { id_presentacion: idPres2 }
                }
            };
        }

        if (estrictoMedia && !idPres1) {
            return { ok: false, motivo: 'Completá el producto.' };
        }

        return {
            ok: true,
            item: {
                id_presentacion: idPres1,
                cantidad: cant,
                precio_unitario: precio1,
                texto: `${nombreProd1} - ${nombrePres1}`,
                mitad_2: null
            }
        };
    }

    function renderListaYTotal() {
        listaEl.innerHTML = '';
        let suma = 0;

        itemsPedido.forEach((it, idx) => {
            const subtotal = it.precio_unitario * it.cantidad;
            suma += subtotal;

            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between align-items-center py-2 small';
            li.innerHTML = `
                <span><strong>${it.cantidad}x</strong> ${it.texto} — <strong>${formatoPesos(subtotal)}</strong></span>
                <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-idx="${idx}">×</button>
            `;
            listaEl.appendChild(li);
        });

        const evalActual = evaluarItemActual();
        const subtotalActual = evalActual.ok ? (evalActual.item.precio_unitario * evalActual.item.cantidad) : 0;
        if (totalEl) totalEl.textContent = formatoPesos(suma + subtotalActual);
    }

    function cargarProductosMitad2() {
        if (!selProd2 || !selPres2) return;
        const candidatos = toArray(catalogoManual).filter((p) =>
            opcionesDe(p).some((op) => esMedia(op?.nombre_presentacion))
        );

        selProd2.innerHTML = '<option value="">Seleccioná producto...</option>';
        candidatos.forEach((prod) => {
            const opt = document.createElement('option');
            opt.value = String(prod.id_producto ?? '');
            opt.textContent = prod.nombre_producto ?? 'Producto';
            selProd2.appendChild(opt);
        });

        selPres2.innerHTML = '<option value="">Seleccioná opción...</option>';
        selPres2.disabled = true;
    }

    function cargarPresentacionesMitad2() {
        if (!selProd2 || !selPres2) return;
        const idProd2 = Number(selProd2.value || 0);
        const prod2 = toArray(catalogoManual).find((p) => Number(p?.id_producto) === idProd2);
        const ops = opcionesDe(prod2).filter((op) => esMedia(op?.nombre_presentacion));
        poblarSelectPresentaciones(selPres2, prod2 ? ops : [], 'Seleccioná opción...');
        renderListaYTotal();
    }

    function manejarCambioPresentacion() {
        const nombrePres = selPres.selectedOptions[0]?.dataset.nombre || '';
        mostrarAviso('');

        if (esMedia(nombrePres)) {
            inputCant.value = '1';
            bloqueCant?.classList.add('d-none');
            bloqueMedia?.classList.remove('d-none');
            cargarProductosMitad2();
        } else {
            bloqueCant?.classList.remove('d-none');
            ocultarBloqueMedia();
        }
        renderListaYTotal();
    }

    function cargarPresentaciones() {
        const idProd = Number(selProd.value || 0);
        const prod = toArray(catalogoManual).find((p) => Number(p?.id_producto) === idProd);
        ocultarBloqueMedia();
        poblarSelectPresentaciones(selPres, prod ? opcionesDe(prod) : [], 'Seleccioná opción...');
        renderListaYTotal();
    }

    function cargarProductos() {
        const idCat = Number(selCat.value || 0);
        selProd.innerHTML = '<option value="">Seleccioná producto...</option>';
        selPres.innerHTML = '<option value="">Seleccioná opción...</option>';
        selPres.disabled = true;
        ocultarBloqueMedia(); 

        if (!idCat) {
            selProd.disabled = true;
            renderListaYTotal();
            return;
        }

        const prods = toArray(catalogoManual).filter((p) => leerIdCategoria(p) === idCat);
        prods.forEach((prod) => {
            const opt = document.createElement('option');
            opt.value = String(prod.id_producto ?? '');
            opt.textContent = prod.nombre_producto ?? 'Producto';
            selProd.appendChild(opt);
        });

        selProd.disabled = prods.length === 0;
        renderListaYTotal();
    }

    btnAgregar?.addEventListener('click', () => {
        const evalActual = evaluarItemActual({ estrictoMedia: true });
        if (!evalActual.ok) {
            mostrarAviso(evalActual.motivo);
            return;
        }

        itemsPedido.push(evalActual.item);
        resetearSelectorItems();
    });

    listaEl.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-idx]');
        if (!btn) return;
        itemsPedido.splice(Number(btn.dataset.idx), 1);
        renderListaYTotal();
    });

    selCat.addEventListener('change', cargarProductos);
    selProd.addEventListener('change', cargarPresentaciones);
    selPres.addEventListener('change', manejarCambioPresentacion);
    selProd2?.addEventListener('change', cargarPresentacionesMitad2);
    selPres2?.addEventListener('change', () => {
        mostrarAviso('');
        renderListaYTotal();
    });
    inputCant.addEventListener('input', renderListaYTotal);

    modalEl.addEventListener('show.bs.modal', () => {
        itemsPedido.length = 0;
        resetearSelectorItems();
    });

    // Envía el pedido manual al endpoint JSON y refresca la pestaña de pedidos
    formEl.addEventListener('submit', async (e) => {
        e.preventDefault();
        mostrarAviso('');

        const nombreCliente = formEl.nombre_cliente.value.trim();
        if (!nombreCliente) {
            mostrarAviso('Completá el nombre del cliente.');
            return;
        }

        const listaFinal = [...itemsPedido];
        if (Number(selPres.value || 0) > 0) {
            const evalActual = evaluarItemActual({ estrictoMedia: true });
            if (!evalActual.ok) {
                mostrarAviso(evalActual.motivo);
                return;
            }
            listaFinal.push(evalActual.item);
        }

        if (listaFinal.length === 0) {
            mostrarAviso('Agregá al menos un producto al pedido.');
            return;
        }

        if (btnGuardar) btnGuardar.disabled = true;
        try {
            const payload = {
                nombre_cliente: nombreCliente,
                metodo_pago_pedido: formEl.metodo_pago_pedido.value,
                observaciones_pedido: formEl.observaciones_pedido.value.trim(),
                items: listaFinal.map(({ id_presentacion, cantidad, mitad_2 }) => ({
                    id_presentacion,
                    cantidad,
                    ...(mitad_2 ? { mitad_2 } : {})
                }))
            };

            const resp = await fetch('guardar_pedido_manual.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const texto = await resp.text();
            let data = null;
            try { data = JSON.parse(texto); } catch { data = null; }

            if (!resp.ok || !data?.ok) {
                throw new Error(data?.error || 'No se pudo guardar el pedido manual.');
            }

            itemsPedido.length = 0;
            bootstrap.Modal.getInstance(modalEl)?.hide();
            formEl.reset();

            if (typeof window.AldenaRefrescarPedidos === "function") {
                await window.AldenaRefrescarPedidos();
            }
        } catch (err) {
            mostrarAviso(err.message || 'Error al guardar el pedido manual.');
        } finally {
            if (btnGuardar) btnGuardar.disabled = false;
        }
    });
});
</script>

<div class="modal fade" id="modalPedidoManual" tabindex="-1" aria-labelledby="tituloPedidoManual" aria-hidden="true"
     data-catalogo="<?= htmlspecialchars($catalogoJson ?: '[]', ENT_QUOTES, 'UTF-8') ?>">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="formPedidoManual" class="modal-content modal-pedido-manual-content">
            <div class="modal-header modal-pedido-manual-header">
                <h5 class="modal-title" id="tituloPedidoManual">Cargar pedido manual</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <!-- datos generales del pedido -->
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="manualCliente" class="form-label small fw-semibold">Nombre del cliente</label>
                        <input type="text" id="manualCliente" name="nombre_cliente" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label for="manualMetodoPago" class="form-label small fw-semibold">Método de pago</label>
                        <select id="manualMetodoPago" name="metodo_pago_pedido" class="form-select form-select-sm">
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                        </select>
                    </div>
                </div>

                <!-- seleccion de productos y presentaciones -->
                <div class="p-3 mb-3 modal-pedido-manual-box">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label for="manualCategoria" class="form-label small fw-semibold">Categoría</label>
                            <select id="manualCategoria" class="form-select form-select-sm">
                                <option value="">Seleccioná categoría...</option>
                                <?php foreach ($categoriasManual as $cat): ?>
                                    <option value="<?= (int)$cat['id_categoria'] ?>">
                                        <?= htmlspecialchars($cat['nombre_categoria']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="manualProducto" class="form-label small fw-semibold">Producto</label>
                            <select id="manualProducto" class="form-select form-select-sm" disabled>
                                <option value="">Seleccioná producto...</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="manualPresentacion" class="form-label small fw-semibold">Presentación</label>
                            <select id="manualPresentacion" class="form-select form-select-sm" disabled>
                                <option value="">Seleccioná opción...</option>
                            </select>
                        </div>

                        <div id="bloqueCantidadManual" class="col-md-2">
                            <label for="manualCantidad" class="form-label small fw-semibold">Cant.</label>
                            <input type="number" id="manualCantidad" class="form-control form-control-sm" value="1" min="1">
                        </div>
                    </div>

                    <!-- bloque condicional para media pizza -->
                    <div id="bloqueMediaPizza" class="row g-2 mt-2 pt-2 border-top d-none">
                        <div class="col-12 small fw-semibold text-primary">
                            Completá la otra media pizza para formar una entera:
                        </div>
                        <div class="col-md-6">
                            <label for="manualProductoMitad2" class="form-label small fw-semibold">Producto 2.ª mitad</label>
                            <select id="manualProductoMitad2" class="form-select form-select-sm">
                                <option value="">Seleccioná producto...</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="manualPresentacionMitad2" class="form-label small fw-semibold">Presentación 2.ª mitad</label>
                            <select id="manualPresentacionMitad2" class="form-select form-select-sm" disabled>
                                <option value="">Seleccioná opción...</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3 d-flex justify-content-end">
                        <button type="button" id="btnAgregarItemManual" class="btn btn-outline-primary btn-sm">
                            + Agregar al pedido
                        </button>
                    </div>
                </div>

                <!-- lista de items y total del pedido -->
                <div id="manualAvisoError" class="alert alert-warning py-2 px-3 small d-none mb-2"></div>
                <ul id="manualListaItems" class="list-group list-group-flush mb-3 border rounded"></ul>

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