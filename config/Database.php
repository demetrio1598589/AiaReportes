<?php
namespace Config;

use PDO;
use PDOException;
use RuntimeException;

require_once __DIR__ . '/Env.php';

class Database
{
    private string $host;
    private string $port;
    private string $db_name;
    private string $username;
    private string $password;
    private string $charset;

    public ?PDO $conn = null;

    public function __construct()
    {
        Env::load(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

        // Se admiten las variables DB_* y, por compatibilidad, las antiguas AIA_DB_*.
        $this->host = Env::get('DB_HOST') ?? Env::get('AIA_DB_HOST') ?? 'localhost';

        $port = Env::get('DB_PORT') ?? Env::get('AIA_DB_PORT') ?? '3306';
        $this->port = ctype_digit($port) ? $port : '3306';

        $this->db_name = Env::get('DB_DATABASE') ?? Env::get('AIA_DB_NAME') ?? '';
        $this->username = Env::get('DB_USERNAME') ?? Env::get('AIA_DB_USER') ?? '';
        $this->password = Env::get('DB_PASSWORD') ?? Env::get('AIA_DB_PASS') ?? '';

        $charset = Env::get('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4';
        $this->charset = preg_match('/^[A-Za-z0-9_]+$/', $charset) ? $charset : 'utf8mb4';

        if ($this->db_name === '') {
            throw new RuntimeException('La variable DB_DATABASE no está definida en el archivo .env.');
        }

        if ($this->username === '') {
            throw new RuntimeException('La variable DB_USERNAME no está definida en el archivo .env.');
        }
    }

    public function getConnection(): PDO
    {
        if ($this->conn instanceof PDO) {
            return $this->conn;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $this->host,
            $this->port,
            $this->db_name,
            $this->charset
        );

        try {
            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]
            );
        } catch (PDOException $exception) {
            // El detalle queda en el log; no se expone al navegador.
            error_log('AiaReportes DB: ' . $exception->getMessage());

            throw new RuntimeException(
                'No se pudo conectar a la base de datos. Revise las credenciales del archivo .env.',
                0,
                $exception
            );
        }

        return $this->conn;
    }
}
