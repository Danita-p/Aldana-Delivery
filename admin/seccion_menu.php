<script>
document.addEventListener("DOMContentLoaded", () => {
    const {urlActual, postForm, flash} = window.AldenaAdmin;

    // Reemplaza #contenedor-lista-productos con el HTML fresco de la pestaña menú
    async function recargarListaProductos(conFade = false) {
        const urlLista = new URL(window.location.href);
        urlLista.searchParams.set("tab", "menu");
        const res = await fetch(urlLista.toString());
        if (!res.ok) return;

        const doc = new DOMParser().parseFromString(await res.text(), "text/html");
        const nuevaLista = doc.querySelector("#contenedor-lista-productos");
        const listaActual = document.querySelector("#contenedor-lista-productos");
        if (!nuevaLista || !listaActual) return;

        if (conFade) listaActual.style.opacity = "0.4";
        listaActual.innerHTML = nuevaLista.innerHTML;
        if (conFade) listaActual.style.opacity = "1";
    }

    // 1. Pausar / activar stock
    document.querySelectorAll(".form-toggle-stock").forEach((form) => {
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

    // 2. Actualizar precios y agregar presentaciones
    document.addEventListener("submit", async function(e) {
        const form = e.target.closest("form");
        if (!form || !form.closest(".card-body")) return;
        if (form.id === "form-crear-producto") return;
        if (form.matches(".form-toggle-stock, .form-foto, .form-eliminar-producto")) return;

        const submitter = e.submitter;
        const esActualizarPrecio = submitter?.name === "actualizar_precio";
        const esNuevaOpcion = submitter?.name === "agregar_presentacion";
        if (!esActualizarPrecio && !esNuevaOpcion) return;

        e.preventDefault();
        const extra = { [submitter.name]: submitter.value || "1" };
        const res = await postForm(form, extra);
        if (!res.ok) return;

       const cardBody = form.closest(".card-body") || form;

       if (esNuevaOpcion) {
            const idProd = form.querySelector('input[name="id_producto"]')?.value;
            form.reset();
            const card = idProd ? document.querySelector(`.card-prod-${idProd}`) : null;
            flash(card || cardBody);
            return;
        }
    });

    // 3. Modal de edición de nombre / descripción
    const modalEl = document.getElementById("modalEditarProducto");
    const modalEditar = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
    const formModal = document.getElementById("formModalEditarProducto");
    const tituloModal = document.getElementById("modalEditarTitulo");
    const inputId = document.getElementById("modalEditarId");
    const hiddenNombre = document.getElementById("modalEditarNombreHidden");
    const hiddenDesc = document.getElementById("modalEditarDescHidden");
    const bloqueNombre = document.getElementById("bloqueInputNombre");
    const bloqueDesc = document.getElementById("bloqueInputDesc");
    const inputNombre = document.getElementById("modalInputNombre");
    const inputDesc = document.getElementById("modalInputDesc");

    let cardBodyActivo = null;
    let campoActivo = null;

    document.addEventListener("click", (e) => {
        const btnLapiz = e.target.closest(".btn-editar-campo");
        if (!btnLapiz || !modalEditar) return;

        cardBodyActivo = btnLapiz.closest(".card-body");
        if (!cardBodyActivo) return;

        const idProd = cardBodyActivo.querySelector('input[name="id_producto"]')?.value || "";
        const nombreActual = cardBodyActivo.querySelector(".titulo-producto")?.textContent?.trim() || "";
        const descEl = cardBodyActivo.querySelector(".texto-descripcion-producto");
        const descActual = descEl && !descEl.querySelector("span.fst-italic") ? descEl.textContent.trim() : "";

        campoActivo = btnLapiz.dataset.campo;
        inputId.value = idProd;
        hiddenNombre.value = nombreActual;
        hiddenDesc.value = descActual;

        if (campoActivo === "nombre") {
            tituloModal.textContent = "Cambiar nombre";
            bloqueNombre.classList.remove("d-none");
            bloqueDesc.classList.add("d-none");
            inputNombre.required = true;
            inputNombre.value = nombreActual;
            modalEditar.show();
            setTimeout(() => inputNombre.focus(), 200);
        } else {
            tituloModal.textContent = "Cambiar descripción";
            bloqueNombre.classList.add("d-none");
            bloqueDesc.classList.remove("d-none");
            inputNombre.required = false;
            inputDesc.value = descActual;
            modalEditar.show();
            setTimeout(() => inputDesc.focus(), 200);
        }
    });

    if (formModal) {
        formModal.addEventListener("submit", async function(e) {
            e.preventDefault();

            if (campoActivo === "nombre") {
                hiddenNombre.value = inputNombre.value.trim();
            } else {
                hiddenDesc.value = inputDesc.value.trim();
            }

            const res = await postForm(this, { actualizar_producto: "1" });
            if (!res.ok) return;

            if (cardBodyActivo) {
                const tituloEl = cardBodyActivo.querySelector(".titulo-producto");
                if (tituloEl && hiddenNombre.value) tituloEl.textContent = hiddenNombre.value;

                const descEl = cardBodyActivo.querySelector(".texto-descripcion-producto");
                if (descEl) {
                    descEl.innerHTML = hiddenDesc.value
                        ? ""
                        : '<span class="fst-italic text-muted">Sin descripción</span>';
                    if (hiddenDesc.value) descEl.textContent = hiddenDesc.value;
                }
                flash(cardBodyActivo);
            }

            modalEditar?.hide();
        });
    }

    // 4. Actualización de foto con previsualización local
    document.addEventListener("submit", async function(e) {
        const form = e.target.closest("form.form-foto");
        if (!form) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        const idProd = form.querySelector('input[name="id_producto"]')?.value;
        try {
            const res = await postForm(form, { actualizar_foto: "1" });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || data.ok === false) return;

            const inputFile = form.querySelector('input[type="file"]');
            const archivo = inputFile?.files?.[0];
            if (archivo) {
                const img = form.querySelector("img.thumb-producto-admin");
                if (img) img.src = URL.createObjectURL(archivo);
                inputFile.value = "";
            }

            const card = idProd ? document.querySelector(`.card-prod-${idProd}`) : form.closest(".card");
            flash(card || form.closest(".card-body"));
        } finally {
            if (btn) btn.disabled = false;
        }
    }, true);

    // 5. Eliminación de presentaciones y productos completos
    document.addEventListener("submit", async function(e) {
        const btn = e.submitter;
        const form = btn?.closest("form") || e.target.closest("form");
        if (!btn || !form) return;

        if (btn.name === "eliminar_presentacion") {
            e.preventDefault();
            const idPres = form.querySelector('input[name="id_presentacion"]')?.value;
            if (!idPres) return;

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

    // 6. Alta de producto nuevo con bloqueo anti-doble envío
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
                if (!res.ok || !data.ok) {
                    console.error("Error al crear producto:", data?.error);
                    return;
            }      
                this.reset();
                const collapseEl = document.getElementById("formNuevoProducto");
                if (collapseEl && window.bootstrap) {
                    bootstrap.Collapse.getInstance(collapseEl)?.hide();
                }
                await recargarListaProductos(true);
            } finally {
                enviandoProducto = false;
            }
        });
    }
});
</script>

<!-- PESTAÑA 2: MENÚ -->
<div class="tab-pane fade <?= $tabActiva === 'menu' ? 'show active' : '' ?>" id="tab-menu">
    <div class="mb-4">
        <!-- boton para desplegar el formulario de carga de producto -->
        <button class="btn btn-agregar-producto w-100 py-2 fw-bold shadow-sm 
        d-flex align-items-center justify-content-center gap-2 text-white"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#formNuevoProducto"
            aria-expanded="false"
            aria-controls="formNuevoProducto">
            <i class="bi bi-plus-lg"></i> Agregar Nuevo Producto
        </button>
    </div>

    <!-- Formulario colapsable -->
    <div class="collapse mb-4" id="formNuevoProducto">
        <div class="card shadow-sm p-3">
            <div class="card-body">
                <h5 class="fw-bold mb-3 text-secondary">Cargar Producto</h5>
                <form method="POST" enctype="multipart/form-data" class="row g-2" id="form-crear-producto">
                    <div class="col-md-4">
                        <select name="id_categoria" class="form-select form-select-sm" required>
                            <option value="" disabled selected>Seleccioná categoría...</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int)$c['id_categoria'] ?>"><?= htmlspecialchars($c['nombre_categoria']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <input type="text" name="nombre_producto" class="form-control form-control-sm" placeholder="Nombre (Ej: Pizza Calabresa)" required>
                    </div>
                    <div class="col-md-7">
                        <input type="text" name="descripcion_producto" class="form-control form-control-sm" placeholder="Ingredientes o descripción corta (opcional)">
                    </div>
                    <div class="col-md-5">
                        <input type="file" name="imagen_producto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" title="Foto del plato">
                    </div>
                    <div class="col-6">
                        <input type="text" name="nombre_presentacion" class="form-control form-control-sm" placeholder="Tamaño (Ej: Entera / Unidad)" required>
                    </div>
                    <div class="col-4">
                        <input type="number" step="0.01" name="precio_presentacion" class="form-control form-control-sm" placeholder="Precio ($)" required>
                    </div>
                    <div class="col-2">
                        <button type="submit" name="agregar_producto" class="btn btn-agregar-producto text-white btn-sm w-100 fw-bold">Crear</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <h6 class="fw-bold text-muted mb-3">Productos existentes por categoría</h6>

    <?php
    $productosPorCategoria = [];
    foreach ($listaProductos ?? [] as $prod) {
        $nombreCat = $prod['nombre_categoria'] ?? 'Sin categoría';
        $productosPorCategoria[$nombreCat][] = $prod;
    }
    ?>

    <div id="contenedor-lista-productos" class="d-flex flex-column gap-3">
        <?php foreach ($productosPorCategoria as $nombreCat => $prodsDeCat): ?>
            <?php $catIdSlug = preg_replace('/[^A-Za-z0-9]/', '', $nombreCat); ?>
            <div class="card shadow-sm accordion-item">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3"
                    role="button"
                    tabindex="0"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseCat<?= $catIdSlug ?>"
                    aria-expanded="false"
                    aria-controls="collapseCat<?= $catIdSlug ?>">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge badge-categoria px-3 py-2 fs-6"><?= htmlspecialchars($nombreCat) ?></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small">Ver</span>
                        <i class="bi bi-chevron-down text-muted"></i>
                    </div>
                </div>

                <div class="collapse" id="collapseCat<?= $catIdSlug ?>">
                    <div class="card-body bg-light p-3 border-top">
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($prodsDeCat as $prod): ?>
                                <?php
                                $idProd     = (int)$prod['id_producto'];
                                $archivoImg = !empty($prod['imagen']) ? basename((string)$prod['imagen']) : '';
                                // Evita mostrar el placeholder sin_foto.jpg como miniatura en el admin
                                $tieneFoto  = $archivoImg !== '' && $archivoImg !== 'sin_foto.jpg' && file_exists('../assets/img/' . $archivoImg);
                                ?>
                                <div class="card shadow-sm border-0 card-prod-<?= $idProd ?>">
                                    <div class="card-body">
                                        <!-- Encabezado: nombre, botón editar, pausar/activar y eliminar producto -->
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center gap-1">
                                                    <strong class="text-dark fs-6 titulo-producto"><?= htmlspecialchars($prod['nombre_producto']) ?></strong>
                                                    <button type="button"
                                                        class="btn btn-link btn-sm p-0 text-secondary btn-editar-campo"
                                                        data-campo="nombre"
                                                        title="Editar nombre">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <form method="POST" class="m-0 form-toggle-stock" data-id-producto="<?= $idProd ?>">
                                                    <input type="hidden" name="id_producto" value="<?= $idProd ?>">
                                                    <input type="hidden" name="estado_actual" value="<?= (int)$prod['disponible'] ?>">
                                                    <button type="submit" name="toggle_stock" class="btn btn-sm <?= $prod['disponible'] ? 'btn-outline-danger' : 'btn-success' ?>">
                                                        <?= $prod['disponible'] ? 'Pausar (Sin stock)' : 'Activar' ?>
                                                    </button>
                                                </form>

                                                <form method="POST" class="m-0 form-eliminar-producto">
                                                    <input type="hidden" name="id_producto" value="<?= $idProd ?>">
                                                    <button type="submit" name="eliminar_producto" class="btn btn-outline-danger btn-sm" title="Eliminar producto completo">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- Descripción editable mediante modal -->
                                        <div class="mb-2 w-100">
                                            <div class="d-flex align-items-center gap-1 small text-muted fw-semibold">
                                                <span>Descripción</span>
                                                <button type="button"
                                                    class="btn btn-link btn-sm p-0 text-secondary btn-editar-campo"
                                                    data-campo="descripcion"
                                                    title="Editar descripción">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                            </div>
                                            <div class="small text-secondary texto-descripcion-producto">
                                                <?= !empty($prod['descripcion_producto'])
                                                    ? htmlspecialchars($prod['descripcion_producto'])
                                                    : '<span class="fst-italic text-muted">Sin descripción</span>' ?>
                                            </div>
                                        </div>

                                        <!-- Cambio de foto del producto -->
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2 mb-3 bg-white p-2 rounded shadow-sm form-foto">
                                            <input type="hidden" name="id_producto" value="<?= $idProd ?>">
                                            <?php if ($tieneFoto): ?>
                                                <img src="../assets/img/<?= htmlspecialchars($archivoImg) ?>" alt="Foto" class="thumb-producto-admin">
                                            <?php else: ?>
                                                <div class="bg-secondary-subtle text-muted d-flex align-items-center justify-content-center thumb-producto-admin thumb-producto-vacio">Sin foto</div>
                                            <?php endif; ?>
                                            <input type="file" name="imagen_producto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" required>
                                            <button type="submit" name="actualizar_foto" class="btn btn-outline-secondary btn-sm text-nowrap">Actualizar</button>
                                        </form>

                                        <!-- Presentaciones existentes: edición de precio o baja -->
                                        <?php foreach ($prod['presentaciones'] ?? [] as $pr): ?>
                                            <form method="POST" class="d-flex align-items-center gap-2 mb-2 form-eliminar-presentacion">
                                                <input type="hidden" name="id_presentacion" value="<?= (int)$pr['id_presentacion'] ?>">
                                                <span class="small flex-grow-1 fw-medium"><?= htmlspecialchars($pr['nombre_presentacion']) ?></span>
                                                <div class="input-group input-group-sm input-precio-admin">
                                                    <span class="input-group-text">$</span>
                                                    <input type="number" step="0.01" name="nuevo_precio" value="<?= htmlspecialchars((string)$pr['precio']) ?>" class="form-control">
                                                </div>
                                                <button type="submit" name="actualizar_precio" class="btn btn-actualizar text-white btn-sm">Actualizar</button>
                                                <button type="submit" name="eliminar_presentacion" class="btn btn-outline-danger btn-sm" title="Eliminar opción">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endforeach; ?>

                                        <!-- Alta de nueva presentación para este producto -->
                                        <form method="POST" class="d-flex gap-2 mt-3 pt-2 border-top">
                                            <input type="hidden" name="id_producto" value="<?= $idProd ?>">
                                            <input type="text" name="nombre_presentacion" class="form-control form-control-sm bg-white" placeholder="Nueva opción (ej: Media)" required>
                                            <input type="number" step="0.01" name="precio_presentacion" class="form-control form-control-sm bg-white input-precio-nueva-opcion" placeholder="Precio" required>
                                            <button type="submit" name="agregar_presentacion" class="btn btn-outline-primary btn-sm text-nowrap">Agregar Opcion</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Modal compartido para editar nombre o descripción -->
    <div class="modal fade" id="modalEditarProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <form method="POST" id="formModalEditarProducto">
                    <div class="modal-header py-2">
                        <h6 class="modal-title fw-bold mb-0" id="modalEditarTitulo">Cambiar nombre</h6>
                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body py-3">
                        <input type="hidden" name="id_producto" id="modalEditarId">
                        <input type="hidden" name="nombre_producto" id="modalEditarNombreHidden">
                        <input type="hidden" name="descripcion_producto" id="modalEditarDescHidden">

                        <div id="bloqueInputNombre">
                            <input type="text" id="modalInputNombre" class="form-control form-control-sm" placeholder="Escribí el nuevo nombre" required>
                        </div>
                        <div id="bloqueInputDesc" class="d-none">
                            <textarea id="modalInputDesc" class="form-control form-control-sm" rows="3" placeholder="Escribí la nueva descripción (opcional)"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="actualizar_producto" class="btn btn-primary btn-sm">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>