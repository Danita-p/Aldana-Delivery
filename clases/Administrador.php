<?php
class Administrador {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function verificarLogin($usuario, $password) {
        $sql = "SELECT id_admin, usuario_admin, password_admin FROM administrador WHERE usuario_admin = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$usuario]);
        $admin = $stmt->fetch();

        // Si existe el usuario y la contraseña coincide con el hash guardado
        if ($admin && password_verify($password, $admin['password_admin'])) {
            return $admin; // Devuelve los datos del administrador
        }

        return false; // Datos incorrectos
    }
}
?>