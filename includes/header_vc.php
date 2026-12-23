<header class="header-aldena py-2 text-center shadow-sm">
    <div class="container d-flex flex-column align-items-center justify-content-center">
        <div class="header-extra">
            <img src="assets/img/logo_v2.jpg" alt="Logo Aldena" class="logo-cliente">
        </div>
        <h1 class="h4 mb-1 fw-bold">Aldana Delivery</h1>
    </div>

    <div class="header-subbarra position-relative d-flex align-items-center justify-content-center px-3">
        <?php if (isset($localAbierto)): ?>
            <span id="estadoLocal" class="estado-local <?= $localAbierto ? 'is-abierto' : '' ?>">
                <?= $localAbierto ? 'Abierto' : 'Cerrado' ?>
            </span>
        <?php endif; ?>
        <span class="texto-zona"><i class="bi bi-bicycle"></i> ¡Envios Zona Perico!</span>
    </div>
</header>

<div class="header-aldena header-nombre-fijo shadow-sm" id="nombreFijoScroll">
    <span class="fw-bold">Aldana Delivery</span>
</div>