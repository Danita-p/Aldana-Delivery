<!-- PESTAÑA 3: INFORMES DETALLADOS DE VENTAS -->
<div class="tab-pane fade <?= $tabActiva === 'informes' ? 'show active' : '' ?>" id="tab-informes">
    <div id="contenedor-informe">
        <div class="card shadow-sm border-0 p-3 mb-3">
            <form method="GET" class="d-flex align-items-center gap-2" id="form-filtro-informe">
                <input type="hidden" name="tab" value="informes">
                <label for="filtro_mes" class="fw-bold small mb-0">Filtrar por mes:</label>
                <input id="filtro_mes" type="month" name="mes" value="<?= htmlspecialchars($filtroMes ?? date('Y-m')) ?>" class="form-control form-control-sm input-filtro-mes">
                <button type="submit" class="btn btn-dark btn-sm">Ver Informe</button>
            </form>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6">
                <div class="card border-0 shadow-sm p-3 text-center bg-white">
                    <div class="text-muted small">Pedidos completados</div>
                    <div class="fs-3 fw-bold text-primary"><?= (int)($resumenMes['total_pedidos'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm p-3 text-center bg-white">
                    <div class="text-muted small">Total vendido</div>
                    <div class="fs-3 fw-bold text-success">$<?= number_format((float)($resumenMes['total_facturado'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">
                Cantidad vendida por producto (<?= htmlspecialchars($filtroMes ?? '') ?>)
            </div>
            <div class="table-responsive">
                <table class="table table-striped mb-0 small">
                    <thead>
                        <tr>
                            <th>Producto / Presentación</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rankingProductos)): ?>
                            <tr><td colspan="3" class="text-center py-3 text-muted">Sin ventas registradas en este mes.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rankingProductos as $rk): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($rk['descripcion_pedido_vendido']) ?></td>
                                    <td class="text-center"><span class="badge bg-primary fs-6"><?= (int)($rk['unidades_vendidas'] ?? 0) ?></span></td>
                                    <td class="text-end fw-bold">$<?= number_format((float)($rk['dinero_generado'] ?? 0), 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    //actualiza solo #contenedor-informe al enviar el formulario de filtro de mes
document.addEventListener("DOMContentLoaded", () => {
    document.addEventListener("submit", async (e) => {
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