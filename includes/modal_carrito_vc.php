<!-- modal para ver el carrito de compras y confirmar pedido -->
<div class="modal fade" id="modalCarrito" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header header-aldena">
                <h5 class="modal-title"><i class="bi bi-cart3"></i> Tu Pedido - Aldana Delivery</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="listaCarrito" class="mb-3"></div>

                <div id="avisoMediaPizza" class="alert alert-warning py-2 px-3 small mb-2 d-none" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    Solo se venden pizzas enteras, agregá una mitad.
                </div>

                <div class="d-flex justify-content-start mb-3">
                    <button type="button"
                        class="btn btn-sm rounded-pill fw-semibold btn-anadir-mas"
                        data-bs-dismiss="modal"
                        onclick="this.blur()">
                        <i class="bi bi-plus-circle me-1"></i>Añadir más productos
                    </button>
                </div>

                <div class="d-flex justify-content-between align-items-center fw-bold mb-3 resumen-total-verde">
                    <span>Total del pedido:</span>
                    <span id="precioTotalModal">$0</span>
                </div>

                <hr>
                <form id="formPedido">
                    <div class="mb-2">
                        <label for="nombre_cliente" class="form-label small fw-bold">Tu Nombre *</label>
                        <input type="text" id="nombre_cliente" class="form-control" placeholder="Ej: Lucía" oninput="this.value = this.value.replace(/[0-9]/g, '')" required>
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

                    <div class="alert alert-info py-2 px-3 small mb-3" role="alert">
                        <i class="bi bi-whatsapp"></i> <strong>Mandar ubicacion por WhatsApp:</strong> al confirmar, enviá tu ubicación por el chat para calcular el envío.
                    </div>

                    <button type="submit" id="btnConfirmar" class="btn btn-confirmar-pedido text-white w-100 py-2 fw-bold fs-6">
                        <i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para ver la foto del producto ampliada -->
<div class="modal fade" id="modalImagenProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header header-aldena">
                <h5 class="modal-title" id="tituloModalImagen"></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center">
                <img id="imgModalProducto" src="" alt="" class="img-fluid rounded modal-img-ampliada">
            </div>
        </div>
    </div>
</div>