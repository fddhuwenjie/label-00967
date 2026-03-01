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
        $maxRetries = 3;
        $retryDelay = 2;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $this->conn = new PDO(
                    "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                    $this->username, $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 5,
                    ]
                );
                return $this->conn;
            } catch(PDOException $e) {
                error_log("DB Error (attempt $attempt/$maxRetries): " . $e->getMessage());
                if ($attempt < $maxRetries) {
                    sleep($retryDelay);
                }
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        http_response_code(503);
        echo json_encode([
            'code' => 503,
            'message' => '数据库连接失败，请稍后重试',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
