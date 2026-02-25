<?php
/**
 * 统一身份认证 SSO 助手
 * 支持 CAS、OAuth2、SAML 等协议
 */
class SSO {
    private static $config = null;
    
    /**
     * 获取SSO配置
     */
    private static function getConfig() {
        if (self::$config === null) {
            self::$config = [
                'enabled' => getenv('SSO_ENABLED') === 'true',
                'type' => getenv('SSO_TYPE') ?: 'cas', // cas, oauth2, saml
                'server_url' => getenv('SSO_SERVER_URL') ?: '',
                'client_id' => getenv('SSO_CLIENT_ID') ?: '',
                'client_secret' => getenv('SSO_CLIENT_SECRET') ?: '',
                'callback_url' => getenv('SSO_CALLBACK_URL') ?: '',
                'logout_url' => getenv('SSO_LOGOUT_URL') ?: '',
            ];
        }
        return self::$config;
    }
    
    /**
     * 检查SSO是否启用
     */
    public static function isEnabled() {
        return self::getConfig()['enabled'];
    }
    
    /**
     * 获取SSO登录URL
     */
    public static function getLoginUrl($returnUrl = '') {
        $config = self::getConfig();
        
        if (!$config['enabled']) {
            return null;
        }
        
        switch ($config['type']) {
            case 'cas':
                return self::getCASLoginUrl($returnUrl);
            case 'oauth2':
                return self::getOAuth2LoginUrl($returnUrl);
            default:
                return null;
        }
    }
    
    /**
     * CAS 登录URL
     */
    private static function getCASLoginUrl($returnUrl) {
        $config = self::getConfig();
        $service = urlencode($config['callback_url'] . '?return=' . urlencode($returnUrl));
        return $config['server_url'] . '/login?service=' . $service;
    }
    
    /**
     * OAuth2 登录URL
     */
    private static function getOAuth2LoginUrl($returnUrl) {
        $config = self::getConfig();
        $state = base64_encode(json_encode(['return' => $returnUrl, 'nonce' => bin2hex(random_bytes(16))]));
        
        $params = http_build_query([
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['callback_url'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state
        ]);
        
        return $config['server_url'] . '/authorize?' . $params;
    }
    
    /**
     * 验证SSO回调
     */
    public static function validateCallback($params) {
        $config = self::getConfig();
        
        if (!$config['enabled']) {
            return ['success' => false, 'error' => 'SSO未启用'];
        }
        
        switch ($config['type']) {
            case 'cas':
                return self::validateCASCallback($params);
            case 'oauth2':
                return self::validateOAuth2Callback($params);
            default:
                return ['success' => false, 'error' => '不支持的SSO类型'];
        }
    }
    
    /**
     * 验证CAS回调
     */
    private static function validateCASCallback($params) {
        $config = self::getConfig();
        $ticket = $params['ticket'] ?? '';
        
        if (empty($ticket)) {
            return ['success' => false, 'error' => '缺少ticket'];
        }
        
        // 验证ticket
        $validateUrl = $config['server_url'] . '/serviceValidate?' . http_build_query([
            'ticket' => $ticket,
            'service' => $config['callback_url']
        ]);
        
        $response = @file_get_contents($validateUrl);
        if ($response === false) {
            return ['success' => false, 'error' => 'CAS验证失败'];
        }
        
        // 解析XML响应
        $xml = simplexml_load_string($response);
        if ($xml === false) {
            return ['success' => false, 'error' => '解析CAS响应失败'];
        }
        
        $ns = $xml->getNamespaces(true);
        $cas = $xml->children($ns['cas'] ?? '');
        
        if (isset($cas->authenticationSuccess)) {
            $user = $cas->authenticationSuccess;
            return [
                'success' => true,
                'user' => [
                    'username' => (string)$user->user,
                    'attributes' => self::parseAttributes($user->attributes ?? null)
                ]
            ];
        }
        
        return ['success' => false, 'error' => 'CAS认证失败'];
    }
    
    /**
     * 验证OAuth2回调
     */
    private static function validateOAuth2Callback($params) {
        $config = self::getConfig();
        $code = $params['code'] ?? '';
        
        if (empty($code)) {
            return ['success' => false, 'error' => '缺少授权码'];
        }
        
        // 交换access_token
        $tokenUrl = $config['server_url'] . '/token';
        $tokenData = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $config['callback_url'],
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret']
        ];
        
        $ch = curl_init($tokenUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        
        $tokenResult = json_decode($response, true);
        if (empty($tokenResult['access_token'])) {
            return ['success' => false, 'error' => '获取access_token失败'];
        }
        
        // 获取用户信息
        $userInfoUrl = $config['server_url'] . '/userinfo';
        $ch = curl_init($userInfoUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenResult['access_token']]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $userResponse = curl_exec($ch);
        curl_close($ch);
        
        $userInfo = json_decode($userResponse, true);
        if (empty($userInfo)) {
            return ['success' => false, 'error' => '获取用户信息失败'];
        }
        
        return [
            'success' => true,
            'user' => [
                'username' => $userInfo['sub'] ?? $userInfo['username'] ?? '',
                'email' => $userInfo['email'] ?? '',
                'name' => $userInfo['name'] ?? '',
                'attributes' => $userInfo
            ]
        ];
    }
    
    /**
     * 解析CAS属性
     */
    private static function parseAttributes($attributes) {
        if ($attributes === null) return [];
        
        $result = [];
        foreach ($attributes->children() as $attr) {
            $result[$attr->getName()] = (string)$attr;
        }
        return $result;
    }
    
    /**
     * 绑定或创建本地用户
     */
    public static function bindLocalUser($db, $ssoUser) {
        $username = $ssoUser['username'];
        
        // 查找已绑定的用户
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR sso_id = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user) {
            // 更新SSO绑定
            $db->prepare("UPDATE users SET sso_id = ?, last_login = NOW() WHERE id = ?")
                ->execute([$username, $user['id']]);
            return $user;
        }
        
        // 创建新用户
        $realName = $ssoUser['name'] ?? $ssoUser['attributes']['cn'] ?? $username;
        $email = $ssoUser['email'] ?? $ssoUser['attributes']['mail'] ?? '';
        
        $stmt = $db->prepare("INSERT INTO users (username, password, real_name, email, sso_id, role, status) VALUES (?, '', ?, ?, ?, 'student', 1)");
        $stmt->execute([$username, $realName, $email, $username]);
        
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$db->lastInsertId()]);
        return $stmt->fetch();
    }
    
    /**
     * 获取登出URL
     */
    public static function getLogoutUrl($returnUrl = '') {
        $config = self::getConfig();
        
        if (!$config['enabled'] || empty($config['logout_url'])) {
            return null;
        }
        
        return $config['logout_url'] . '?service=' . urlencode($returnUrl);
    }
}
