<!-- MENÚ -->
<div class="tab-pane fade <?= $tabActiva === 'menu' ? 'show active' : '' ?>" id="tab-menu">
    <!-- Botón principal para desplegar el formulario de carga -->
    <div class="mb-4">
        <button class="btn btn-agregar-producto w-100 py-2 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 text-white"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#formNuevoProducto"
            aria-expanded="false"
            aria-controls="formNuevoProducto">
            <i class="bi bi-plus-lg"></i> Agregar Nuevo Producto
        </button>
    </div>

    <!-- Contenedor desplegable del formulario de carga -->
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
                        <input type="file" name="imagen_producto" accept="image/*" class="form-control form-control-sm" title="Foto del plato (opcional)">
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
        $productosPorCategoria[$prod['nombre_categoria']][] = $prod;
    }
    ?>

    <div id="contenedor-lista-productos" class="d-flex flex-column gap-3">
        <?php foreach ($productosPorCategoria as $nombreCat => $prodsDeCat): ?>
            <?php $catIdSlug = preg_replace('/[^A-Za-z0-9]/', '', $nombreCat); ?>
            <div class="card shadow-sm accordion-item">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3"
                    type="button"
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
                                <?php $idProd = (int)$prod['id_producto']; ?>
                                <div class="card shadow-sm border-0 card-prod-<?= $idProd ?>">
                                    <div class="card-body">

                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong class="text-dark fs-6"><?= htmlspecialchars($prod['nombre_producto']) ?></strong>
                                            <div class="d-flex align-items-center gap-2">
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

                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2 mb-3 bg-white p-2 rounded shadow-sm form-foto">
                                            <input type="hidden" name="id_producto" value="<?= $idProd ?>">
                                            <?php if (!empty($prod['imagen']) && $prod['imagen'] !== 'sin_foto.jpg' && file_exists('../assets/img/' . $prod['imagen'])): ?>
                                                <img src="../assets/img/<?= htmlspecialchars($prod['imagen']) ?>" alt="Foto" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px;">
                                            <?php else: ?>
                                                <div class="bg-secondary-subtle text-muted d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 8px; font-size: 0.7rem;">Sin foto</div>
                                            <?php endif; ?>
                                            <input type="file" name="imagen_producto" accept="image/*" class="form-control form-control-sm" required>
                                            <button type="submit" name="actualizar_foto" class="btn btn-outline-secondary btn-sm text-nowrap">Actualizar</button>
                                        </form>

                                        <?php foreach ($prod['presentaciones'] ?? [] as $pr): ?>
                                            <form method="POST" class="d-flex align-items-center gap-2 mb-2 form-eliminar-presentacion">
                                                <input type="hidden" name="id_presentacion" value="<?= (int)$pr['id_presentacion'] ?>">
                                                <span class="small flex-grow-1 fw-medium"><?= htmlspecialchars($pr['nombre_presentacion']) ?></span>
                                                <div class="input-group input-group-sm" style="width: 150px;">
                                                    <span class="input-group-text">$</span>
                                                    <input type="number" step="0.01" name="nuevo_precio" value="<?= htmlspecialchars((string)$pr['precio']) ?>" class="form-control">
                                                </div>
                                                <button type="submit" name="actualizar_precio" class="btn btn-actualizar text-white btn-sm">Actualizar</button>
                                                <button type="submit" name="eliminar_presentacion" class="btn btn-outline-danger btn-sm" title="Eliminar opción">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endforeach; ?>

                                        <form method="POST" class="d-flex gap-2 mt-3 pt-2 border-top">
                                            <input type="hidden" name="id_producto" value="<?= $idProd ?>">
                                            <input type="text" name="nombre_presentacion" class="form-control form-control-sm bg-white" placeholder="Nueva opción (ej: Media)" required>
                                            <input type="number" step="0.01" name="precio_presentacion" class="form-control form-control-sm bg-white" placeholder="Precio" style="max-width: 110px;" required>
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
</div>