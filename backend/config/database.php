<?php
class Database {
    private $host, $db_name, $username, $password, $conn;

    public function __construct() {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->db_name = getenv('DB_DATABASE') ?: 'course_platform';
        $this->username = getenv('DB_USERNAME') ?: 'course_user';
        $this->password = getenv('DB_PASSWORD') ?: 'course123456';
    }

    public function getConnection() {
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username, $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
        }
        return $this->conn;
    }
}
