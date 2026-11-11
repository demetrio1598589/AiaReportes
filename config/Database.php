<?php
namespace Config;

use PDO;
use PDOException;

class Database {

    private $host = 'localhost';
    private $db_name = "aiaingen_appusers";
    private $username = "root";
    private $password = "";

    public $conn;

    /**
     * Permite apuntar a otra base de datos (pruebas o ambientes alternos)
     * mediante variables de entorno, sin cambiar los valores por defecto.
     */
    public function __construct() {
        $this->host = getenv('AIA_DB_HOST') ?: $this->host;
        $this->db_name = getenv('AIA_DB_NAME') ?: $this->db_name;
        $this->username = getenv('AIA_DB_USER') ?: $this->username;

        $password = getenv('AIA_DB_PASS');
        if ($password !== false) {
            $this->password = $password;
        }
    }

    public function getConnection() {

        $this->conn = null;

        try {

            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );

            $this->conn->exec("SET NAMES utf8mb4");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch(PDOException $exception) {

            echo "Error de conexión: " . $exception->getMessage();
        }

        return $this->conn;
    }
}