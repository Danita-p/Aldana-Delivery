<?php
session_start();

if (isset($_SESSION['admin_logueado']) && $_SESSION['admin_logueado'] === true) {
    header("Location: vista_admin.php");
    exit;
}

require_once '../clases/Conexion.php';
require_once '../clases/Administrador.php';

$errorLogin = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario_admin'] ?? '');
    $password = $_POST['password_admin'] ?? '';

    if ($usuario === '' || $password === '') {
        $errorLogin = true;
    } else {
        $conexionObj = new Conexion();
        $pdo = $conexionObj->getConexion();

        $adminObj = new Administrador($pdo);
        $admin = $adminObj->verificarLogin($usuario, $password);

        if ($admin) {
            session_regenerate_id(true);
            $_SESSION['admin_logueado'] = true;
            $_SESSION['id_admin']       = $admin['id_admin'];
            $_SESSION['usuario_admin']  = $admin['usuario_admin'];

            header("Location: vista_admin.php");
            exit;
        }

        $errorLogin = true;
    }
} elseif (isset($_GET['error'])) {
    $errorLogin = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Admin — Aldana Delivery</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/estilos.css">
</head>
<body class="login-body">
    <div class="card card-login p-4 bg-white">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-dark">Aldana Delivery</h3>
            <p class="text-muted small">Panel de Administración</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger py-2 small text-center">Usuario o contraseña incorrectos.</div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="mb-3">
                <label for="usuario" class="form-label small fw-semibold">Usuario</label>
                <input type="text" class="form-control" id="usuario" name="usuario_admin" required autocomplete="off">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password_admin" required>
            </div>
            <button type="submit" class="btn btn-aldena w-100 py-2">Ingresar al Panel</button>
        </form>
    </div>

</body>
</html>