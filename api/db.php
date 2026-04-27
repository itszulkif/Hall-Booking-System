<?php
/**
 * Database connection helper using PDO.
 * Supports both standard MySQL and XAMPP socket connections.
 */

class Database {
    private $host     = 'localhost';
    private $db_name  = 'event_booking_db';
    private $username = 'root';
    private $password = '';
    private $socket   = '/opt/lampp/var/mysql/mysql.sock';
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            // Try socket first (XAMPP), fall back to TCP
            if (file_exists($this->socket)) {
                $dsn = "mysql:unix_socket={$this->socket};dbname={$this->db_name};charset=utf8mb4";
            } else {
                $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            }
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
        return $this->conn;
    }
}
?>
