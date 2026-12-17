<div class="tab-pane fade <?= $tabActiva === 'pedidos' ? 'show active' : '' ?>" id="tab-pedidos">
    <?php if (empty($pedidos)): ?>
        <div class="alert alert-secondary text-center">Todavía no hay pedidos registrados.</div>
        <?php else: ?>
            <div id="contenedor-pedidos" class="d-flex flex-column gap-3">
            <?php foreach ($pedidos as $ped): ?>
                <?php
                    $badgeColor = match($ped['estado_pedido']) {
                        'Pendiente'      => 'bg-warning text-dark',
                        'En preparacion' => 'bg-info text-dark',
                        'Entregado'      => 'bg-success',
                        'Cancelado'      => 'bg-danger',
                        default          => 'bg-secondary'
                    };
                ?>
                <div class="card shadow-sm" data-id-pedido="<?= (int)$ped['id_pedido'] ?>">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <strong>Pedido #<?= $ped['id_pedido'] ?></strong> — <?= htmlspecialchars($ped['nombre_cliente']) ?>
                            <div class="text-muted small"><?= date('d/m H:i', strtotime($ped['fecha_pedido'])) ?> hs</div>
                        </div>
                        <span class="badge <?= $badgeColor ?>"><?= $ped['estado_pedido'] ?></span>
                    </div>
                    <div class="card-body py-2">
                        <p class="mb-1 small"><strong>📍 Dirección:</strong> <?= htmlspecialchars($ped['direccion_entrega_pedido']) ?> <?= $ped['entre_calles_pedido'] ? '(' . htmlspecialchars($ped['entre_calles_pedido']) . ')' : '' ?></p>
                        <p class="mb-2 small"><strong>💳 Pago:</strong> <?= $ped['metodo_pago_pedido'] ?> | <strong>Total: $<?= number_format($ped['total_pedido'], 0, ',', '.') ?></strong></p>
                                
                        <ul class="list-group list-group-flush mb-2 small">
                            <?php foreach ($detallesPorPedido[$ped['id_pedido']] ?? [] as $item): ?>
                                <li class="list-group-item px-0 py-1">
                                    <strong><?= $item['cantidad_pedido'] ?>x</strong> <?= htmlspecialchars($item['descripcion_pedido_vendido']) ?> 
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <?php if (!empty($ped['observaciones_pedido'])): ?>
                            <div class="alert alert-warning py-1 px-2 small mb-2">
                                <strong>Nota:</strong> <?= htmlspecialchars($ped['observaciones_pedido']) ?>
                            </div>
                        <?php endif; ?>

                        <!-- Cambiar estado -->
                        <form method="POST" class="d-flex gap-2 mt-2 form-cambiar-estado">
                            <input type="hidden" name="id_pedido" value="<?= $ped['id_pedido'] ?>">
                                <select name="nuevo_estado" class="form-select form-select-sm">
                                    <option value="" disabled selected hidden>Cambiar estado...</option>
                                    <option value="Pendiente" <?= $ped['estado_pedido']=='Pendiente'?'selected':'' ?>>Pendiente</option>
                                    <option value="En preparacion" <?= $ped['estado_pedido']=='En preparacion'?'selected':'' ?>>En preparación</option>
                                    <option value="Entregado" <?= $ped['estado_pedido']=='Entregado'?'selected':'' ?>>Entregado</option>
                                    <option value="Cancelado" <?= $ped['estado_pedido']=='Cancelado'?'selected':'' ?>>Cancelado</option>
                                </select>
                                <button type="submit" name="cambiar_estado" class="btn btn-dark btn-sm">Guardar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
