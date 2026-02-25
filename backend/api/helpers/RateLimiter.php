<?php
/**
 * IP访问限流器
 * 基于文件存储的简单限流实现
 */
class RateLimiter {
    private static $cacheDir = __DIR__ . '/../../cache/ratelimit/';
    private static $defaultLimit = 100; // 默认每分钟请求数
    private static $defaultWindow = 60;  // 时间窗口（秒）
    
    /**
     * 检查是否超过限制
     * @param string $key 限流键（如IP地址）
     * @param int $limit 限制次数
     * @param int $window 时间窗口（秒）
     * @return array ['allowed' => bool, 'remaining' => int, 'reset' => int]
     */
    public static function check($key, $limit = null, $window = null) {
        $limit = $limit ?? self::$defaultLimit;
        $window = $window ?? self::$defaultWindow;
        
        self::ensureCacheDir();
        
        $file = self::$cacheDir . md5($key) . '.json';
        $now = time();
        
        $data = ['count' => 0, 'start' => $now];
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true) ?: $data;
            
            // 检查是否在时间窗口内
            if ($now - $data['start'] > $window) {
                // 重置计数
                $data = ['count' => 0, 'start' => $now];
            }
        }
        
        $data['count']++;
        file_put_contents($file, json_encode($data));
        
        $allowed = $data['count'] <= $limit;
        $remaining = max(0, $limit - $data['count']);
        $reset = $data['start'] + $window;
        
        return [
            'allowed' => $allowed,
            'remaining' => $remaining,
            'reset' => $reset,
            'count' => $data['count'],
            'limit' => $limit
        ];
    }
    
    /**
     * 获取客户端IP
     */
    public static function getClientIP() {
        $headers = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                // 处理多个IP的情况
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }
    
    /**
     * 记录高频访问IP
     */
    public static function logHighFrequency($ip, $count, $endpoint) {
        self::ensureCacheDir();
        
        $logFile = self::$cacheDir . 'high_frequency.log';
        $entry = date('Y-m-d H:i:s') . " | IP: $ip | Count: $count | Endpoint: $endpoint\n";
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
    
    /**
     * 检查IP是否在黑名单
     */
    public static function isBlacklisted($ip) {
        $blacklistFile = self::$cacheDir . 'blacklist.json';
        if (!file_exists($blacklistFile)) return false;
        
        $blacklist = json_decode(file_get_contents($blacklistFile), true) ?: [];
        return in_array($ip, $blacklist);
    }
    
    /**
     * 添加IP到黑名单
     */
    public static function addToBlacklist($ip, $reason = '') {
        self::ensureCacheDir();
        
        $blacklistFile = self::$cacheDir . 'blacklist.json';
        $blacklist = [];
        if (file_exists($blacklistFile)) {
            $blacklist = json_decode(file_get_contents($blacklistFile), true) ?: [];
        }
        
        if (!in_array($ip, $blacklist)) {
            $blacklist[] = $ip;
            file_put_contents($blacklistFile, json_encode($blacklist));
            
            // 记录日志
            $logFile = self::$cacheDir . 'blacklist.log';
            $entry = date('Y-m-d H:i:s') . " | IP: $ip | Reason: $reason\n";
            file_put_contents($logFile, $entry, FILE_APPEND);
        }
    }
    
    /**
     * 清理过期的限流记录
     */
    public static function cleanup($maxAge = 3600) {
        self::ensureCacheDir();
        
        $files = glob(self::$cacheDir . '*.json');
        $now = time();
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (basename($file) === 'blacklist.json') continue;
            
            if ($now - filemtime($file) > $maxAge) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    private static function ensureCacheDir() {
        if (!is_dir(self::$cacheDir)) {
            mkdir(self::$cacheDir, 0755, true);
        }
    }
}
