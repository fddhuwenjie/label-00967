<?php
require_once __DIR__ . '/BaseController.php';

class UserController extends BaseController {
    public function index() {
        Auth::requireRole('admin');
        list($page, $pageSize, $offset) = $this->getPagination();
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users");
        $stmt->execute();
        $total = $stmt->fetchColumn();
        $stmt = $this->db->prepare("SELECT id, username, real_name, email, phone, role, status, created_at FROM users ORDER BY created_at DESC LIMIT $offset, $pageSize");
        $stmt->execute();
        Response::paginate($stmt->fetchAll(), $total, $page, $pageSize);
    }

    public function show() {
        $id = $this->getParam('id');
        $stmt = $this->db->prepare("SELECT id, username, real_name, email, phone, role, status, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        Response::success($stmt->fetch());
    }

    public function create() {
        Auth::requireRole('admin');
        $data = $this->getJsonInput();
        $this->db->prepare("INSERT INTO users (username, password, real_name, email, role) VALUES (?, ?, ?, ?, ?)")
            ->execute([$data['username'], password_hash($data['password'] ?? '123456', PASSWORD_DEFAULT), $data['real_name'] ?? '', $data['email'] ?? '', $data['role'] ?? 'student']);
        Response::success(['id' => $this->db->lastInsertId()], '创建成功');
    }

    public function update() {
        Auth::requireRole('admin');
        $data = $this->getJsonInput();
        $this->db->prepare("UPDATE users SET real_name = ?, email = ?, role = ?, status = ? WHERE id = ?")
            ->execute([$data['real_name'], $data['email'], $data['role'], $data['status'] ?? 1, $data['id']]);
        Response::success(null, '更新成功');
    }

    public function delete() {
        Auth::requireRole('admin');
        $id = $this->getParam('id');
        $this->db->prepare("UPDATE users SET status = 0 WHERE id = ?")->execute([$id]);
        Response::success(null, '删除成功');
    }
}
