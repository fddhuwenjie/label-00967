<?php
/**
 * 全局错误处理
 * 统一处理PHP错误和异常，返回JSON格式响应
 */

// 设置错误处理
error_reporting(E_ALL);
ini_set('display_errors', '0'); // 生产环境关闭错误显示
ini_set('log_errors', '1'); // 记录错误日志

// 自定义错误处理
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $error_msg = "[$errno] $errstr in $errfile on line $errline";
    error_log($error_msg);
    
    // 仅对严重错误返回JSON响应
    if ($errno >= E_ERROR) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'code' => 1,
            'message' => '服务器内部错误',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    return true;
});

// 自定义异常处理
set_exception_handler(function($exception) {
    $error_msg = $exception->getMessage() . ' in ' . $exception->getFile() . ' on line ' . $exception->getLine();
    error_log($error_msg);
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'code' => 1,
        'message' => '服务器内部错误',
        'data' => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

// 注册关闭函数，确保输出正确的JSON
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'code' => 1,
            'message' => '服务器内部错误',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
    }
});
