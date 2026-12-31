<?php
session_start();
// Limpia variables de sesión y destruye la sesión activa en el servidor
$_SESSION = [];
session_destroy();

// Vuelve al login 
header('Location: login.php');
exit;