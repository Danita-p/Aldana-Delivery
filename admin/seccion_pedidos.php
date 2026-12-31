<?php
require_once __DIR__ . '/../includes/horario.php';

$fechaHoyTurno     = obtenerFechaJornadaActual();
$fechaActualFiltro = obtenerRangoJornada($fechaFiltro ?? $fechaHoyTurno)['fecha'];
$tzBuenosAires     = new DateTimeZone('America/Argentina/Buenos_Aires');
$fechaObjeto       = DateTimeImmutable::createFromFormat('Y-m-d', $fechaActualFiltro, $tzBuenosAires)
    ?: new DateTimeImmutable('now', $tzBuenosAires);
?>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const { postForm, flash, escapeHtml } = window.AldenaAdmin;

    let audioCtx = null;
    let sonidoHabilitado = false;
    let cargaInicialCompleta = false;
    let huboPedidoNuevoEnCiclo = false;

    const btnSonido = document.getElementById("btnActivarSonidoPedidos");

    const CLASES_ESTADO = {
        "Pendiente": ["bg-warning", "text-dark"],
        "En preparacion": ["bg-info", "text-dark"],
        "Entregado": ["bg-success"],
        "Cancelado": ["bg-danger"]
    };

    function obtenerClaseBadge(estado) {
        return ["badge", ...(CLASES_ESTADO[estado] || ["bg-secondary"])].join(" ");
    }

    function esPedidoManual(ped) {
        const obs = String(ped?.observaciones_pedido || "").trim().toLowerCase();
        return obs.startsWith("cargado a mano");
    }

    async function enviarCambioEstado(form) {
        const res = await postForm(form, {cambiar_estado: "1"});
        if (!res.ok) return;

        const select = form.querySelector('select[name="nuevo_estado"]');
        const nuevoEstado = select.value;
        const badge = form.closest(".card")?.querySelector(".badge");

        if (badge && nuevoEstado) {
            badge.className = obtenerClaseBadge(nuevoEstado);
            badge.textContent = nuevoEstado;
        }

        select.value = "";
        flash(form);
    }

    document.querySelectorAll(".form-cambiar-estado").forEach((form) => {
        form.addEventListener("submit", function(e) {
            e.preventDefault();
            enviarCambioEstado(this);
        });
    });

    function actualizarDOMPedidos(pedidos) {
        const contenedor = document.getElementById("contenedor-pedidos");
        if (!contenedor || !Array.isArray(pedidos)) return;

        if (pedidos.length === 0) {
            if (!contenedor.querySelector("[data-id-pedido]")) {
                contenedor.innerHTML = '<div class="alert alert-secondary text-center">Todavía no hay pedidos registrados.</div>';
            }
            return;
        }

        contenedor.classList.remove("d-none");
        contenedor.querySelector(".alert-secondary")?.remove();

        pedidos.forEach((ped) => {
            const idPedido = String(ped.id_pedido);
            const tarjetaExistente = contenedor.querySelector(`[data-id-pedido="${idPedido}"]`);
            const badgeColor = obtenerClaseBadge(ped.estado_pedido).replace(/^badge\s*/, "");

            const rawItems = Array.isArray(ped.detalles) ? ped.detalles
                : Array.isArray(ped.items) ? ped.items
                : Array.isArray(ped.detalle) ? ped.detalle : [];

            const detallesHtml = rawItems.length
                ? `<ul class="list-group list-group-flush mb-2 small">${
                    rawItems.map((item) => {
                        const cant = item.cantidad_pedido ?? item.cantidad ?? 1;
                        const desc = item.descripcion_pedido_vendido ?? item.descripcion_producto ?? item.descripcion ?? "";
                        return `<li class="list-group-item px-0 py-1"><strong>${escapeHtml(cant)}x</strong> ${escapeHtml(desc)}</li>`;
                    }).join("")
                }</ul>`
                : "";

            if (tarjetaExistente) {
                const badge = tarjetaExistente.querySelector(".badge");
                if (badge && badge.textContent.trim() !== ped.estado_pedido) {
                    badge.className = `badge ${badgeColor}`;
                    badge.textContent = ped.estado_pedido;
                }
                if (detallesHtml) {
                    const cardBody = tarjetaExistente.querySelector(".card-body");
                    const listaActual = cardBody?.querySelector(".list-group");
                    const formEstado = cardBody?.querySelector(".form-cambiar-estado");
                    if (listaActual) listaActual.outerHTML = detallesHtml;
                    else if (cardBody && formEstado) formEstado.insertAdjacentHTML("beforebegin", detallesHtml);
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

            nuevaTarjeta.querySelector(".form-cambiar-estado").addEventListener("submit", function(e) {
                e.preventDefault();
                enviarCambioEstado(this);
            });

            contenedor.prepend(nuevaTarjeta);

            if (cargaInicialCompleta && !esPedidoManual(ped)) {
                huboPedidoNuevoEnCiclo = true;
            }
        });
    }

    //consulta periódica para verificar nuevos pedidos cada 10 segundos
    async function verificarNuevosPedidos() {
        try {
            const inputFecha = document.getElementById("filtroFechaPedidos");
            const fechaParam = inputFecha && inputFecha.value
                ? `?fecha=${encodeURIComponent(inputFecha.value)}`
                : "";

            const res = await fetch(`obtener_pedidos_nuevos.php${fechaParam}`, {
                cache: "no-store",
                credentials: "same-origin"
            });

            const texto = await res.text();
            if (!res.ok) {
                console.error(`Polling pedidos HTTP ${res.status}:`, texto.slice(0, 200));
                return;
            }

            let data;
            try {
                data = JSON.parse(texto);
            } catch {
                console.error("Respuesta no-JSON de obtener_pedidos_nuevos.php:", texto.slice(0, 200));
                return;
            }

            if (data && data.ok) {
                actualizarDOMPedidos(data.pedidos);
            } else if (data && data.error) {
                console.error("Error devuelto por obtener_pedidos_nuevos.php:", data.error);
            }

            if (cargaInicialCompleta && huboPedidoNuevoEnCiclo) {
                huboPedidoNuevoEnCiclo = false;
                sonarNuevoPedido();
            }
            cargaInicialCompleta = true;
        } catch (err) {
            console.error("Error al actualizar pedidos en segundo plano:", err);
        }
    }

    window.AldenaRefrescarPedidos = verificarNuevosPedidos;
    setInterval(verificarNuevosPedidos, 10000);

    function desbloquearAudio() {
        if (!audioCtx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            audioCtx = new Ctx();
        }
        if (audioCtx.state === "suspended") {
            audioCtx.resume();
        }
        sonidoHabilitado = true;
        if (btnSonido) {
            btnSonido.classList.remove("btn-outline-secondary");
            btnSonido.classList.add("btn-success");
            btnSonido.textContent = "🔔 Sonido activado";
        }
    }

    function sonarNuevoPedido() {
        if (!audioCtx || audioCtx.state === "suspended") return;
        const ahora = audioCtx.currentTime;

        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = "sine";
        osc.frequency.setValueAtTime(880, ahora);
        osc.frequency.setValueAtTime(1174.66, ahora + 0.12);

        gain.gain.setValueAtTime(0.22, ahora);
        gain.gain.exponentialRampToValueAtTime(0.001, ahora + 0.45);

        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(ahora);
        osc.stop(ahora + 0.45);
    }

    btnSonido?.addEventListener("click", () => {
        desbloquearAudio();
        setTimeout(sonarNuevoPedido, 60);
    });

    // Desbloqueo suave ante cualquier clic/tecla en el panel
    document.addEventListener("pointerdown", () => {
        if (!sonidoHabilitado) desbloquearAudio();
    }, { once: true });
});
</script>

<!-- PESTAÑA 1: PEDIDOS -->
<div class="tab-pane fade <?= $tabActiva === 'pedidos' ? 'show active' : '' ?>" id="tab-pedidos">
    <!-- Barra de filtro por turno (12:00 del día elegido a 02:00 del día siguiente) -->
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <input type="hidden" name="tab" value="pedidos">
        <label for="filtroFechaPedidos" class="small fw-semibold mb-0">Filtrar por día:</label>
        <input type="date"
               id="filtroFechaPedidos"
               name="fecha"
               class="form-control form-control-sm input-filtro-fecha"
               value="<?= htmlspecialchars($fechaActualFiltro) ?>"
               onchange="this.form.submit()">
        <a href="?tab=pedidos&fecha=<?= urlencode($fechaHoyTurno) ?>"
           class="btn btn-sm <?= $fechaActualFiltro === $fechaHoyTurno ? 'btn-primary' : 'btn-outline-primary' ?>">
            Hoy
        </a>

        <button type="button"
            class="btn btn-sm btn-aldena"
            data-bs-toggle="modal"
            data-bs-target="#modalPedidoManual">
            + Pedido manual
        </button>
        <button type="button" id="btnActivarSonidoPedidos" class="btn btn-sm btn-outline-secondary">
            🔔 Activar sonido
        </button>
    </form>

    <?php if (empty($pedidos)): ?>
        <div class="alert alert-secondary text-center">
            No hay pedidos registrados para el dia <?= htmlspecialchars($fechaObjeto->format('d/m/Y')) ?> (20:00 a 02:00 hs).
        </div>
        <div id="contenedor-pedidos" class="d-flex flex-column gap-3 d-none"></div>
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
                            <strong>Pedido #<?= (int)$ped['id_pedido'] ?></strong> — <?= htmlspecialchars($ped['nombre_cliente']) ?>
                            <div class="text-muted small"><?= date('d/m H:i', strtotime($ped['fecha_pedido'])) ?> hs</div>
                        </div>
                        <span class="badge <?= $badgeColor ?>"><?= htmlspecialchars($ped['estado_pedido']) ?></span>
                    </div>
                    <div class="card-body py-2">
                        <p class="mb-2 small"><strong>💳 Pago:</strong> <?= htmlspecialchars($ped['metodo_pago_pedido']) ?> | <strong>Total: $<?= number_format((float)$ped['total_pedido'], 0, ',', '.') ?></strong></p>

                        <ul class="list-group list-group-flush mb-2 small">
                            <?php foreach ($detallesPorPedido[$ped['id_pedido']] ?? [] as $item): ?>
                                <li class="list-group-item px-0 py-1">
                                    <strong><?= (int)$item['cantidad_pedido'] ?>x</strong> <?= htmlspecialchars($item['descripcion_pedido_vendido']) ?>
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
                            <input type="hidden" name="id_pedido" value="<?= (int)$ped['id_pedido'] ?>">
                            <select name="nuevo_estado" class="form-select form-select-sm">
                                <option value="" disabled selected hidden>Cambiar estado...</option>
                                <option value="Pendiente" <?= $ped['estado_pedido'] === 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                <option value="En preparacion" <?= $ped['estado_pedido'] === 'En preparacion' ? 'selected' : '' ?>>En preparación</option>
                                <option value="Entregado" <?= $ped['estado_pedido'] === 'Entregado' ? 'selected' : '' ?>>Entregado</option>
                                <option value="Cancelado" <?= $ped['estado_pedido'] === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
                            </select>
                            <button type="submit" name="cambiar_estado" class="btn btn-dark btn-sm">Guardar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>