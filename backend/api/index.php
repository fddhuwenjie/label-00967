<?php
// 全局错误处理
require_once __DIR__ . '/error_handler.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers/Response.php';
require_once __DIR__ . '/helpers/Auth.php';
require_once __DIR__ . '/helpers/RateLimiter.php';

// IP访问限流检查
$clientIP = RateLimiter::getClientIP();

// 检查黑名单
if (RateLimiter::isBlacklisted($clientIP)) {
    http_response_code(403);
    echo json_encode(['code' => 403, 'message' => '访问被拒绝']);
    exit;
}

// 限流检查（每分钟100次请求）
$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';
$rateKey = $clientIP . ':' . $route;
$rateResult = RateLimiter::check($rateKey, 100, 60);

// 设置限流响应头
header('X-RateLimit-Limit: ' . $rateResult['limit']);
header('X-RateLimit-Remaining: ' . $rateResult['remaining']);
header('X-RateLimit-Reset: ' . $rateResult['reset']);

if (!$rateResult['allowed']) {
    // 记录高频访问
    RateLimiter::logHighFrequency($clientIP, $rateResult['count'], $route);
    
    // 如果超过限制太多，加入黑名单
    if ($rateResult['count'] > 500) {
        RateLimiter::addToBlacklist($clientIP, '超过限流阈值');
    }
    
    http_response_code(429);
    echo json_encode(['code' => 429, 'message' => '请求过于频繁，请稍后再试']);
    exit;
}

$routes = [
    'auth/login' => 'AuthController@login',
    'auth/register' => 'AuthController@register',
    'auth/profile' => 'AuthController@profile',
    'auth/update-profile' => 'AuthController@updateProfile',
    'auth/change-password' => 'AuthController@changePassword',
    'auth/sso-login' => 'AuthController@ssoLogin',
    'auth/sso-callback' => 'AuthController@ssoCallback',
    'auth/sso-status' => 'AuthController@ssoStatus',
    'resources' => 'ResourceController@index',
    'resources/show' => 'ResourceController@show',
    'resources/download' => 'ResourceController@download',
    'resources/preview' => 'ResourceController@preview',
    'resources/save-progress' => 'ResourceController@saveProgress',
    'resources/favorite' => 'ResourceController@favorite',
    'resources/favorites' => 'ResourceController@favorites',
    'resources/create' => 'ResourceController@create',
    'resources/update' => 'ResourceController@update',
    'resources/delete' => 'ResourceController@delete',
    'resources/report' => 'ResourceController@report',
    'cases' => 'CaseController@index',
    'cases/show' => 'CaseController@show',
    'cases/stage' => 'CaseController@getStage',
    'cases/submit-decision' => 'CaseController@submitDecision',
    'cases/complete' => 'CaseController@complete',
    'cases/progress' => 'CaseController@progress',
    'cases/reset-progress' => 'CaseController@resetProgress',
    'tasks' => 'TaskController@index',
    'tasks/show' => 'TaskController@show',
    'tasks/create' => 'TaskController@create',
    'tasks/submit' => 'TaskController@submit',
    'tasks/grade' => 'TaskController@grade',
    'tasks/batch-grade' => 'TaskController@batchGrade',
    'tasks/submissions' => 'TaskController@submissions',
    'tasks/class-report' => 'TaskController@classReport',
    'forum/categories' => 'ForumController@categories',
    'forum/posts' => 'ForumController@posts',
    'forum/post' => 'ForumController@showPost',
    'forum/create-post' => 'ForumController@createPost',
    'forum/reply' => 'ForumController@reply',
    'forum/audit' => 'ForumController@audit',
    'forum/audit-reply' => 'ForumController@auditReply',
    'forum/toggle-top' => 'ForumController@toggleTop',
    'forum/pending' => 'ForumController@pending',
    'users' => 'UserController@index',
    'users/show' => 'UserController@show',
    'users/create' => 'UserController@create',
    'users/update' => 'UserController@update',
    'users/delete' => 'UserController@delete',
    'classes' => 'ClassController@index',
    'classes/students' => 'ClassController@students',
    'knowledge' => 'KnowledgeController@index',
    'knowledge/tree' => 'KnowledgeController@tree',
    'notifications' => 'NotificationController@index',
    'notifications/read' => 'NotificationController@markRead',
    'stats/dashboard' => 'StatsController@dashboard',
    'upload' => 'UploadController@upload',
    'upload/batch' => 'UploadController@batchUpload',
    'upload/init-chunk' => 'UploadController@initChunk',
    'upload/chunk' => 'UploadController@uploadChunk',
    'upload/merge' => 'UploadController@mergeChunks',
];

if (!isset($routes[$route])) Response::error('接口不存在', 404);

list($controllerName, $methodName) = explode('@', $routes[$route]);
require_once __DIR__ . '/controllers/' . $controllerName . '.php';
(new $controllerName())->$methodName();
