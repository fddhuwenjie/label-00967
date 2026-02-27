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
        
        // 检查是否为当前用户
        $auth = Auth::getCurrentUser();
        if ($auth && $auth['user_id'] == $id) {
            Response::error('不能删除自己的账号');
        }
        
        // 真正删除用户及相关数据
        $this->db->beginTransaction();
        try {
            // 删除用户相关数据 - 按正确的表名
            $this->db->prepare("DELETE FROM resource_favorites WHERE user_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM user_favorites WHERE user_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM resource_progress WHERE user_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM task_submissions WHERE student_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM case_progress WHERE user_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM forum_replies WHERE author_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM forum_posts WHERE author_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$id]);
            // 删除用户
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('用户不存在');
            }
            
            $this->db->commit();
            Response::success(null, '删除成功');
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('删除失败: ' . $e->getMessage());
        }
    }
}
