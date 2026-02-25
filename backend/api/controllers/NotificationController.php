<?php
require_once __DIR__ . '/BaseController.php';

class NotificationController extends BaseController {
    public function index() {
        $auth = Auth::requireLogin();
        $stmt = $this->db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$auth['user_id']]);
        Response::success($stmt->fetchAll());
    }

    public function markRead() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        if (!empty($data['id'])) {
            $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([$data['id'], $auth['user_id']]);
        } else {
            $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$auth['user_id']]);
        }
        Response::success(null, '标记成功');
    }
}
