<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Auth.php';

class BaseController {
    protected $db;
    public function __construct() { $this->db = (new Database())->getConnection(); }
    protected function getParam($key, $default = null) { return $_GET[$key] ?? $_POST[$key] ?? $default; }
    protected function getJsonInput() { return json_decode(file_get_contents('php://input'), true) ?: []; }
    protected function getPagination() {
        $page = max(1, (int)$this->getParam('page', 1));
        $pageSize = min(100, max(1, (int)$this->getParam('pageSize', 10)));
        return [$page, $pageSize, ($page - 1) * $pageSize];
    }
    
    /**
     * 记录操作日志到 operation_logs 表
     */
    protected function log($action, $targetType, $description, $userId = null) {
        try {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $stmt = $this->db->prepare("INSERT INTO operation_logs (user_id, action, target_type, description, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $action, $targetType, $description, $ip]);
        } catch (Exception $e) {
            error_log("Log error: " . $e->getMessage());
        }
    }
}
