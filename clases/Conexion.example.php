<?php
class Conexion {
    private $pdo;

    public function getConexion() {
        $host = '127.0.0.1';
        $db   = 'delivery_comida';
        $user = 'root';
        $pass = ''; 
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
            return $this->pdo;
        } catch (\PDOException $e) {
            die("Error de conexión con la base de datos: " . $e->getMessage());
        }
    }
}
?>