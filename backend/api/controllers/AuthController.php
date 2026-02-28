<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../helpers/SSO.php';

class AuthController extends BaseController {
    public function login() {
        $data = $this->getJsonInput();
        if (empty($data['username']) || empty($data['password'])) Response::error('用户名和密码不能为空');
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? AND status = 1");
        $stmt->execute([$data['username']]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($data['password'], $user['password'])) Response::error('用户名或密码错误');
        
        // 更新最后登录时间
        $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        
        $token = Auth::generateToken($user['id'], $user['username'], $user['role']);
        unset($user['password']);
        
        $this->log('login', 'user', "用户登录: {$user['username']}", $user['id']);
        Response::success(['token' => $token, 'user' => $user]);
    }

    public function register() {
        $data = $this->getJsonInput();
        if (empty($data['username']) || empty($data['password'])) Response::error('用户名和密码不能为空');
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$data['username']]);
        if ($stmt->fetch()) Response::error('用户名已存在');
        // 前台注册只能是学生角色，教师和导师由管理员创建
        $role = 'student';
        $stmt = $this->db->prepare("INSERT INTO users (username, password, real_name, email, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$data['username'], password_hash($data['password'], PASSWORD_DEFAULT), $data['real_name'] ?? '', $data['email'] ?? '', $role]);
        
        $this->log('register', 'user', "新用户注册: {$data['username']}", $this->db->lastInsertId());
        Response::success(null, '注册成功');
    }

    public function profile() {
        $auth = Auth::requireLogin();
        $stmt = $this->db->prepare("SELECT id, username, real_name, email, phone, role, class_id, company, created_at FROM users WHERE id = ?");
        $stmt->execute([$auth['user_id']]);
        Response::success($stmt->fetch());
    }

    public function updateProfile() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        $this->db->prepare("UPDATE users SET real_name = ?, email = ?, phone = ? WHERE id = ?")
            ->execute([$data['real_name'] ?? '', $data['email'] ?? '', $data['phone'] ?? '', $auth['user_id']]);
        Response::success(null, '更新成功');
    }

    public function changePassword() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$auth['user_id']]);
        $user = $stmt->fetch();
        if (!password_verify($data['old_password'], $user['password'])) Response::error('原密码错误');
        $this->db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($data['new_password'], PASSWORD_DEFAULT), $auth['user_id']]);
        Response::success(null, '密码修改成功');
    }
    
    /**
     * 获取SSO登录URL
     */
    public function ssoLogin() {
        if (!SSO::isEnabled()) {
            Response::error('统一身份认证未启用');
        }
        
        $returnUrl = $this->getParam('return_url', '/');
        $loginUrl = SSO::getLoginUrl($returnUrl);
        
        Response::success(['login_url' => $loginUrl, 'enabled' => true]);
    }
    
    /**
     * SSO回调处理
     */
    public function ssoCallback() {
        if (!SSO::isEnabled()) {
            Response::error('统一身份认证未启用');
        }
        
        $result = SSO::validateCallback($_GET);
        
        if (!$result['success']) {
            Response::error('SSO认证失败: ' . ($result['error'] ?? '未知错误'));
        }
        
        // 绑定或创建本地用户
        $user = SSO::bindLocalUser($this->db, $result['user']);
        
        if (!$user) {
            Response::error('用户绑定失败');
        }
        
        // 生成token
        $token = Auth::generateToken($user['id'], $user['username'], $user['role']);
        unset($user['password']);
        
        $this->log('sso_login', 'user', "SSO登录: {$user['username']}", $user['id']);
        
        // 返回token和用户信息
        Response::success(['token' => $token, 'user' => $user]);
    }
    
    /**
     * 检查SSO状态
     */
    public function ssoStatus() {
        Response::success([
            'enabled' => SSO::isEnabled(),
            'type' => getenv('SSO_TYPE') ?: 'cas'
        ]);
    }
}
