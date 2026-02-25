<?php
class Auth {
    private static function getSecretKey() {
        // 从环境变量获取JWT密钥，如未设置则使用默认值（仅用于开发环境）
        return getenv('JWT_SECRET_KEY') ?: $_ENV['JWT_SECRET_KEY'] ?? 'dev_only_change_in_production';
    }

    public static function generateToken($userId, $username, $role) {
        $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload = base64_encode(json_encode(['user_id' => $userId, 'username' => $username, 'role' => $role, 'exp' => time() + 86400 * 7]));
        $signature = hash_hmac('sha256', "$header.$payload", self::getSecretKey());
        return "$header.$payload.$signature";
    }

    public static function verifyToken($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        list($header, $payload, $signature) = $parts;
        if (hash_hmac('sha256', "$header.$payload", self::getSecretKey()) !== $signature) return null;
        $data = json_decode(base64_decode($payload), true);
        if ($data['exp'] < time()) return null;
        return $data;
    }

    public static function getCurrentUser() {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? '';
        if (strpos($auth, 'Bearer ') === 0) return self::verifyToken(substr($auth, 7));
        return null;
    }
    
    // Alias for getCurrentUser (backward compatibility)
    public static function check() {
        return self::getCurrentUser();
    }

    public static function requireLogin() {
        $user = self::getCurrentUser();
        if (!$user) Response::error('请先登录', 401);
        return $user;
    }

    public static function requireRole($roles) {
        $user = self::requireLogin();
        if (!in_array($user['role'], (array)$roles)) Response::error('权限不足', 403);
        return $user;
    }
}
