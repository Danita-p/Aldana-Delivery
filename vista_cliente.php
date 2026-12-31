<?php
require_once __DIR__ . '/clases/Conexion.php';
require_once __DIR__ . '/clases/Categoria.php';
require_once __DIR__ . '/clases/Producto.php';
require_once __DIR__ . '/includes/horario.php';

$localAbierto = localEstaAbierto();
$proximaApertura = $localAbierto ? '' : obtenerProximaApertura();

$pdo = (new Conexion())->getConexion();
$categoria = (new Categoria($pdo))->obtenerTodas();
$menu      = (new Producto($pdo))->obtenerMenuDisponible();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/estilos.css?v=2">
</head>
<body class="con-footer-fijo <?= $localAbierto ? '' : 'pedido-bloqueado' ?>"
      data-local-abierto="<?= $localAbierto ? '1' : '0' ?>"
      data-proxima-apertura="<?= htmlspecialchars($proximaApertura) ?>">

<?php include __DIR__ . '/includes/header_vc.php'; ?>

<!-- Barra pegajosa de categorías -->
<nav class="bg-white shadow-sm sticky-top py-2 px-3 nav-categorias">
    <?php foreach ($categoria as $cat): ?>
        <?php if (!empty($menu[$cat['id_categoria']])): ?>
            <a href="javascript:void(0);" onclick="irACategoria(<?= (int)$cat['id_categoria'] ?>)" class="btn btn-outline-primary btn-sm rounded-pill me-1 fw-semibold">
                <?= htmlspecialchars($cat['nombre_categoria']) ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<!-- mensaje de confirmación de pedido registrado -->
<div id="avisoPedidoRegistrado" class="container contenedor-cliente mt-3 d-none">
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-0" role="alert">
        <i class="bi bi-check-circle-fill me-1"></i>
        <strong>Pedido registrado</strong>, por cualquier consulta comunicarse al
        <a id="enlaceConsultaPedido" href="#" target="_blank" rel="noopener" class="alert-link fw-bold"></a>.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar" onclick="limpiarAvisoPedido()"></button>
    </div>
</div>

<!-- catalogo agrupado por categorias y presentaciones -->
<main class="container contenedor-cliente my-3">
    <?php foreach ($categoria as $cat): ?>
        <?php $catId = (int)$cat['id_categoria']; ?>
        <?php if (!empty($menu[$catId])): ?>
            <section id="cat-<?= $catId ?>" class="mb-4 pt-2">
                <h2 class="h5 fw-bold border-bottom pb-2 mb-3 text-uppercase text-secondary">
                    <?= htmlspecialchars($cat['nombre_categoria']) ?>
                </h2>

                <div class="d-flex flex-column gap-3">
                    <?php foreach ($menu[$catId] as $prod): ?>
                        <?php
                            $imgArchivo = !empty($prod['imagen_producto']) ? basename((string)$prod['imagen_producto']) : '';
                            $rutaFisica = __DIR__ . '/assets/img/' . $imgArchivo;
                            $mostrarImg = $imgArchivo !== '' && $imgArchivo !== 'sin_foto.jpg' && is_file($rutaFisica);
                            $imgVersion = $mostrarImg ? (int)@filemtime($rutaFisica) : 0;
                        ?>
                        <div class="card card-producto p-3">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div class="flex-grow-1">
                                    <h3 class="h6 fw-bold mb-1"><?= htmlspecialchars($prod['nombre_producto']) ?></h3>
                                    <?php if (!empty($prod['descripcion_producto'])): ?>
                                        <p class="text-muted small mb-2"><?= htmlspecialchars($prod['descripcion_producto']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <?php if ($mostrarImg): ?>
                                    <img src="assets/img/<?= htmlspecialchars($imgArchivo) ?>?v=<?= $imgVersion ?>"
                                    alt="<?= htmlspecialchars($prod['nombre_producto']) ?>"
                                    class="thumb-producto-cliente"
                                    role="button"
                                    tabindex="0"
                                    data-img-src="assets/img/<?= htmlspecialchars($imgArchivo) ?>?v=<?= $imgVersion ?>"
                                    data-img-alt="<?= htmlspecialchars($prod['nombre_producto']) ?>">
                                <?php endif; ?>
                            </div>

                            <!-- Botones por presentaciones -->
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                <?php foreach ($prod['opciones'] as $op): ?>
                                    <?php
                                    $esCategoriaPizza = stripos($cat['nombre_categoria'], 'pizza') !== false;
                                    $esMediaPizza = $esCategoriaPizza && (
                                        stripos($op['nombre_presentacion'], 'media') !== false ||
                                        strpos($op['nombre_presentacion'], '1/2') !== false
                                    );
                                    ?>
                                    <button type="button"
                                        class="btn btn-opcion btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                                        data-id-prod="<?= (int)$prod['id_producto'] ?>"
                                        data-id-pres="<?= (int)$op['id_presentacion'] ?>"
                                        data-nombre-prod="<?= htmlspecialchars($prod['nombre_producto']) ?>"
                                        data-nombre-pres="<?= htmlspecialchars($op['nombre_presentacion']) ?>"
                                        data-precio="<?= htmlspecialchars((string)$op['precio_presentacion']) ?>"
                                        data-es-media-pizza="<?= $esMediaPizza ? '1' : '0' ?>"
                                        onclick="toggleProductoCarrito(this)">
                                        <i class="bi bi-cart-plus"></i>
                                        <span class="texto-btn"><?= htmlspecialchars($op['nombre_presentacion']) ?> — $<?= number_format((float)$op['precio_presentacion'], 0, ',', '.') ?></span>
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

<!-- Barra flotante inferior del carrito -->
<div id="barraCarrito" class="barra-carrito" data-bs-toggle="modal" data-bs-target="#modalCarrito">
    <div class="d-flex align-items-center gap-2">
        <span><i class="bi bi-bag-check-fill me-1"></i>Ver pedido (<strong id="cantidadTotal">0</strong>)</span>
        <span class="total-barra" id="precioTotalBarra">$0</span>
    </div>
</div>

<!-- aviso de que el local está cerrado -->
<div id="avisoLocalCerrado"
     class="aviso-cerrado-flotante d-none"
     role="alert">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-clock-fill flex-shrink-0"></i>
        <span id="textoAvisoCerrado"></span>
    </div>
    <button type="button"
        class="btn-close aviso-cerrado-close"
        aria-label="Cerrar"
        onclick="ocultarCerrado()">
    </button>
</div>
<?php include __DIR__ . '/includes/modal_carrito_vc.php'; ?>
<?php include __DIR__ . '/includes/footer_vc.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/cliente.js"></script>
</body>
</html>