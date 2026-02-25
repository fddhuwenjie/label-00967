<?php
require_once __DIR__ . '/BaseController.php';

class ClassController extends BaseController {
    public function index() {
        $stmt = $this->db->query("SELECT * FROM classes ORDER BY name");
        Response::success($stmt->fetchAll());
    }

    public function students() {
        $classId = $this->getParam('class_id');
        $stmt = $this->db->prepare("SELECT id, username, real_name, email FROM users WHERE class_id = ? AND role = 'student'");
        $stmt->execute([$classId]);
        Response::success($stmt->fetchAll());
    }
}
