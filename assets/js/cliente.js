//logica del cliente 
const TEL = '5493884406261';
let abierto = document.body?.dataset.localAbierto === '1';
let proxApertura = document.body?.dataset.proximaApertura || '12:00 hs';
let carrito = [];
let timerEstado = null;

const $ = (id) => document.getElementById(id);
const pesos = (v) => '$' + Number(v || 0).toLocaleString('es-AR');
const esc = (s) => String(s || '').replace(/[&<>"']/g, m => 
    ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));

//cierra modales abiertos y limpia el backdrop, para evitar que queden abiertos cambiando de pestaña o volviendo a la página
function limpiarModales() {
    document.querySelectorAll('.modal.show').forEach(el => {
        if (el.contains(document.activeElement)) document.activeElement.blur();
        bootstrap.Modal.getInstance(el)?.hide();
        el.classList.remove('show');
        el.setAttribute('aria-hidden', 'true');
        el.removeAttribute('aria-modal');
        el.style.display = 'none';
    });
    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
}

//muestra un aviso de que el pedido fue registrado y da el link de contacto por WhatsApp
function pintarAvisoPedido(datos) {
    const box = $('avisoPedidoRegistrado');
    if (!box || !datos) return;

    const telLimpio = TEL.replace(/\D/g, '');
    const hrefWa = `https://wa.me/${telLimpio}?text=${encodeURIComponent('Hola, tengo una consulta sobre mi pedido')}`;

    if (!box.querySelector('.alert')) {
        box.innerHTML = `
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-0" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i>
                <strong>Pedido registrado</strong>, por cualquier consulta comunicarse al
                <a id="enlaceConsultaPedido" href="#" target="_blank" rel="noopener" class="alert-link fw-bold"></a>.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar" onclick="limpiarAvisoPedido()"></button>
            </div>
        `;
    }

    const link = $('enlaceConsultaPedido');
    if (link) {
        link.textContent = '+' + telLimpio;
        link.href = hrefWa;
    }

    box.classList.remove('d-none');
    box.classList.add('is-visible');
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function limpiarAvisoPedido() {
    sessionStorage.removeItem('aldana_ultimo_pedido');
    const box = $('avisoPedidoRegistrado');
    if (box) { box.classList.remove('is-visible'); box.classList.add('d-none'); }
}

function ocultarCerrado() {
    const box = $('avisoLocalCerrado');
    if (box) { box.classList.add('d-none'); box.classList.remove('is-visible'); }
}

function mostrarCerrado() {
    const box = $('avisoLocalCerrado'), txt = $('textoAvisoCerrado');
    if (!box || !txt) return alert(`Cerrado, no podés hacer pedidos hasta las ${proxApertura}.`);
    txt.innerHTML = `<strong>Cerrado</strong>, no podés hacer pedidos hasta las <strong>${esc(proxApertura)}</strong>.`;
    box.classList.remove('d-none');
    navigator.vibrate?.(70);
}

//habilita o marca como bloqueados los botones según el estado del local
function aplicarBloqueo() {
    document.body.classList.toggle('pedido-bloqueado', !abierto);
    const barra = $('barraCarrito'), btn = $('btnConfirmar');
    const btns = document.querySelectorAll('main button, .btn-opcion');

    if (abierto) {
        if (barra) {delete barra.dataset.bloqueado; 
            barra.removeAttribute('aria-disabled'); 
            barra.setAttribute('data-bs-toggle', 'modal'); 
            barra.classList.toggle('is-visible', carrito.length > 0); 
        }
        if (btn) {delete btn.dataset.bloqueado; 
            btn.removeAttribute('aria-disabled'); 
            btn.disabled = false; 
            btn.innerHTML = '<i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp'; 
        }
        btns.forEach(b => { 
            if (!b.closest('.thumb-producto-cliente')) {
                delete b.dataset.bloqueado; 
                b.removeAttribute('aria-disabled'); 
                b.disabled = false; 
            }
        });
        ocultarCerrado();
        return;
    }

    if (barra) { 
        barra.dataset.bloqueado = '1'; 
        barra.setAttribute('aria-disabled', 'true'); 
        barra.removeAttribute('data-bs-toggle'); 
    }
    if (btn) { 
        btn.dataset.bloqueado = '1'; 
        btn.setAttribute('aria-disabled', 'true'); 
        btn.disabled = false; 
        btn.innerHTML = `<i class="bi bi-clock"></i> Cerrado (hasta las ${esc(proxApertura)})`; }
    btns.forEach(b => { 
        if (!b.closest('.thumb-producto-cliente')) { 
            b.disabled = false; 
            b.dataset.bloqueado = '1'; 
            b.setAttribute('aria-disabled', 'true'); 
        } 
    });
}

function setEstadoVivo(esAbierto, proxima = '') {
    const cambio = Boolean(esAbierto) !== abierto;
    abierto = Boolean(esAbierto);
    if (proxima) proxApertura = proxima;
    document.body.dataset.localAbierto = abierto ? '1' : '0';
    document.body.dataset.proximaApertura = proxApertura;

    const est = $('estadoLocal') || document.querySelector('[data-estado-local]');
    if (est) { 
        est.textContent = abierto ? 'Abierto' : 'Cerrado'; 
        est.classList.toggle('is-abierto', abierto); 
        est.classList.toggle('is-cerrado', !abierto); 
    }
    aplicarBloqueo();
    if (abierto) actualizarMediaPizza();
    else if (cambio) limpiarModales();
}

async function consultarEstado() {
    try {
        const r = await fetch('estado_local.php', { cache: 'no-store', credentials: 'same-origin' });
        const d = r.ok ? await r.json() : null;
        if (d?.ok) setEstadoVivo(d.abierto, d.proxima_apertura || proxApertura);
    } catch {}
}

function renderBtn(btn, sel) {
    const nom = btn.getAttribute('data-nombre-pres') || '';
    const pre = parseFloat(btn.getAttribute('data-precio') || 0);
    btn.classList.add('btn-opcion');
    btn.classList.toggle('seleccionado', sel);
    btn.classList.toggle('text-white', sel);
    btn.innerHTML = sel
        ? `<i class="bi bi-check2-circle fs-6"></i> <span>${esc(nom)} — ${pesos(pre)} (Agregado)</span>`
        : `<i class="bi bi-cart-plus"></i> <span class="texto-btn">${esc(nom)} — ${pesos(pre)}</span>`;
}

function toggleProductoCarrito(btn) {
    const idPres = String(btn.getAttribute('data-id-pres') || '');
    if (!btn.classList.contains('seleccionado')) {
        const idx = carrito.findIndex(i => String(i.id_presentacion) === idPres);
        if (idx !== -1) carrito[idx].cantidad++;
        else carrito.push({
            id_producto: btn.getAttribute('data-id-prod'),
            id_presentacion: idPres,
            descripcion_producto: `${btn.getAttribute('data-nombre-prod')} - ${btn.getAttribute('data-nombre-pres')}`,
            precio_presentacion: parseFloat(btn.getAttribute('data-precio')),
            cantidad: 1,
            es_media_pizza: btn.getAttribute('data-es-media-pizza') === '1'
        });
        renderBtn(btn, true);
    } else {
        removerDelCarritoPorPresentacion(idPres);
        renderBtn(btn, false);
    }
    actualizarVistaCarrito();
}

function removerDelCarritoPorPresentacion(idPres) {
    const clave = String(idPres);
    carrito = carrito.filter(i => String(i.id_presentacion) !== clave);
    actualizarVistaCarrito();
    if (!carrito.length) bootstrap.Modal.getInstance($('modalCarrito'))?.hide();
}

function cambiarCantidad(idx, delta) {
    if (!carrito[idx] || carrito[idx].cantidad + delta <= 0) return;
    carrito[idx].cantidad += delta;
    actualizarVistaCarrito();
}

//las medias pizzas deben ir de a pares, si hay una suelta se muestra un aviso y se bloquea el botón de confirmar
function tieneMediaPizzaSuelta() {
    return carrito.filter(i => i.es_media_pizza).reduce((a, i) => a + i.cantidad, 0) % 2 !== 0;
}

function actualizarMediaPizza() {
    const suelta = tieneMediaPizzaSuelta();
    $('avisoMediaPizza')?.classList.toggle('d-none', !suelta);
    const btn = $('btnConfirmar');
    if (btn && abierto) { 
        btn.disabled = false; 
        btn.classList.toggle('bloqueado-media-pizza', suelta); 
        btn.setAttribute('aria-disabled', suelta ? 'true' : 'false'); 
    }
}

function enfocarMediaPizza() {
    const av = $('avisoMediaPizza');
    if (!av) return;
    av.classList.remove('d-none', 'vibrar-aviso');
    av.scrollIntoView({ behavior: 'smooth', block: 'center' });
    void av.offsetWidth;
    av.classList.add('vibrar-aviso');
    navigator.vibrate?.(90);
}

function actualizarVistaCarrito() {
    const barra = $('barraCarrito'), lista = $('listaCarrito');
    let uds = 0, total = 0;
    if (lista) {
        lista.innerHTML = carrito.map((it, idx) => {
            uds += it.cantidad; total += it.precio_presentacion * it.cantidad;
            return `<div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <div class="me-2"><div class="fw-semibold small">${esc(it.descripcion_producto)}</div><div class="text-muted small">${pesos(it.precio_presentacion)} c/u</div></div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cambiarCantidad(${idx}, -1)">-</button>
                    <span class="fw-bold">${it.cantidad}</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cambiarCantidad(${idx}, 1)">+</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removerDelCarritoPorPresentacion('${esc(it.id_presentacion)}')"><i class="bi bi-trash"></i></button>
                </div></div>`;
        }).join('');
    }
    if ($('cantidadTotal')) $('cantidadTotal').textContent = uds;
    if ($('precioTotalBarra')) $('precioTotalBarra').textContent = pesos(total);
    if ($('precioTotalModal')) $('precioTotalModal').textContent = pesos(total);
    barra?.classList.toggle('is-visible', uds > 0);

    document.querySelectorAll('.btn-opcion, button.seleccionado').forEach(b => {
        const id = b.getAttribute('data-id-pres');
        if (id && b.classList.contains('seleccionado') && !carrito.some(i => i.id_presentacion == id)) renderBtn(b, false);
    });
    actualizarMediaPizza();
}

function irACategoria(idCat) {
    const seccion = document.getElementById('cat-' + idCat);
    if (!seccion) return;

    const nav = document.querySelector('.nav-categorias');
    const fijo = document.getElementById('nombreFijoScroll');
    const offsetNav = nav ? nav.getBoundingClientRect().height : 0;
    const offsetFijo = fijo && fijo.classList.contains('visible') ? fijo.getBoundingClientRect().height : 0;
    const margenExtra = 10;

    const top = seccion.getBoundingClientRect().top + window.scrollY - offsetNav - offsetFijo - margenExtra;
    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
}

function abrirImagen(imgEl) {
    const mod = $('modalImagenProducto'), img = $('imgModalProducto');
    const src = imgEl?.dataset.imgSrc || imgEl?.getAttribute('src') || '';
    if (!mod || !img || !src) return;
    img.src = src;
    img.alt = imgEl.dataset.imgAlt || imgEl.getAttribute('alt') || 'Producto';
    if ($('tituloModalImagen')) $('tituloModalImagen').textContent = img.alt;
    bootstrap.Modal.getOrCreateInstance(mod).show();
}

//intercepta fotos ampliadas y bloquea acciones cuando el local está cerrado
document.addEventListener('click', (e) => {
    const thumb = e.target.closest('.thumb-producto-cliente');
    if (thumb) { 
        e.preventDefault(); 
        e.stopPropagation(); 
        e.stopImmediatePropagation(); 
        abrirImagen(thumb); 
        return; 
    }
    if (e.target.closest('#avisoLocalCerrado .btn-close, #btnCerrarAvisoCerrado, [data-cerrar-aviso-cerrado]')) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        ocultarCerrado();
        return;
    }
    if (!abierto && e.target.closest('[data-bloqueado="1"], #barraCarrito, main button, .btn-opcion, #btnConfirmar')) {
        e.preventDefault(); 
        e.stopPropagation(); 
        e.stopImmediatePropagation(); 
        mostrarCerrado();
    }
}, true);

document.addEventListener('keydown', (e) => {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.closest('.thumb-producto-cliente')) {
        e.preventDefault(); 
        abrirImagen(e.target.closest('.thumb-producto-cliente'));
    }
});

//mensaje del pedido enviado a wasap
document.addEventListener('DOMContentLoaded', () => {
    aplicarBloqueo();

    const syncAviso = () => {
        try {
            const d = JSON.parse(sessionStorage.getItem('aldana_ultimo_pedido') || 'null');
            if (d && Date.now() - (d.timestamp || 0) < 7200000) pintarAvisoPedido(d);
            else limpiarAvisoPedido();
        } catch { limpiarAvisoPedido(); }
    };
    syncAviso();

    ['modalImagenProducto', 'modalCarrito'].forEach(id => {
        const el = $(id);
        el?.addEventListener('hide.bs.modal', () => { 
            if (el.contains(document.activeElement)) document.activeElement.blur(); 
        });
    });
    $('modalImagenProducto')?.addEventListener('hidden.bs.modal', () => { 
        const img = $('imgModalProducto'); 
        if (img) { img.src = ''; img.alt = ''; } 
    });

    window.addEventListener('focus', () => { 
        if (!document.querySelector('.modal.show')) limpiarModales(); 
        syncAviso(); 
    });
    window.addEventListener('pageshow', syncAviso);

    $('btnConfirmar')?.addEventListener('click', (e) => {
        if (abierto && tieneMediaPizzaSuelta()) { e.preventDefault(); e.stopPropagation(); enfocarMediaPizza(); }
    }, true);

    $('formPedido')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!abierto) return;
        if (tieneMediaPizzaSuelta()) return enfocarMediaPizza();
        if (!carrito.length) return alert('El carrito está vacío.');

        const btn = $('btnConfirmar');
        btn.disabled = true; btn.textContent = 'Guardando pedido...';

        const payload = {
            nombre_cliente: $('nombre_cliente').value.trim(),
            metodo_pago_pedido: $('metodo_pago_pedido').value,
            observaciones_pedido: $('observaciones_pedido').value.trim(),
            items: carrito
        };

        try {
            const r = await fetch('guardar_pedido.php', { 
                method: 'POST', headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify(payload) 
            });

            const res = await r.json();
            if (!res.ok) return alert('Error al guardar el pedido: ' + res.error);

            const lineas = [
                `🛵 *ALDANA DELIVERY — PEDIDO #${res.id_pedido}*`,
                "━━━━━━━━━━━━━━━━━━━━",
                `👤 *Cliente:* ${payload.nombre_cliente}`,
                "📍 *Ubicación:* Mandar ubi por WhatsApp",
                `💳 *Pago:* ${payload.metodo_pago_pedido}`
            ];

            if (payload.observaciones_pedido && payload.observaciones_pedido.trim()) {
                lineas.push(`📝 *Notas:* ${payload.observaciones_pedido.trim()}`);
            }

            lineas.push("", "🍽️ *Detalle:*");

            carrito.forEach((it) => {
                lineas.push(
                    `• ${it.cantidad}x ${it.descripcion_producto} (${pesos(it.precio_presentacion * it.cantidad)})`
                );
            });

            lineas.push(
                "",
                "🚚 *Envío:* Según zona",
                `💰 *TOTAL: ${pesos(res.total_pedido)}*`
            );

            let msg = lineas.join("\n");

            const datosAviso = { id_pedido: res.id_pedido, timestamp: Date.now() };
            sessionStorage.setItem('aldana_ultimo_pedido', JSON.stringify(datosAviso));
            carrito = [];
            actualizarVistaCarrito();
            limpiarModales();
            pintarAvisoPedido(datosAviso);
            window.open(`https://wa.me/${TEL.replace(/\D/g, '')}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
        } catch {
            alert('Error de conexión con el servidor.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-whatsapp"></i> Confirmar y Enviar por WhatsApp';
        }
    });

    consultarEstado();
    clearInterval(timerEstado);
    timerEstado = setInterval(consultarEstado, 30000);
    document.addEventListener('visibilitychange', () => { 
        if (document.visibilityState === 'visible') consultarEstado(); 
    });
});

window.addEventListener('scroll', () => $('nombreFijoScroll')?.classList.toggle('visible', window.scrollY > 90), { passive: true });