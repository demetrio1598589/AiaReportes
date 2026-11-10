<?php
require_once __DIR__ . '/../config/Database.php';

use Config\Database;
$database = new Database();
$conn = $database->getConnection();

if ($conn instanceof PDO) {
    echo "Conexión exitosa a la base de datos.";
} else {
    echo "No se pudo conectar a la base de datos.";
}

