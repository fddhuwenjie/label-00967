<?php
class Response {
    public static function json($code, $message, $data = null) {
        // 设置正确的字符编码，防止乱码
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['code' => $code, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    public static function success($data = null, $message = '操作成功') { 
        self::json(0, $message, $data); 
    }
    
    public static function error($message = '操作失败', $code = 1) { 
        self::json($code, $message, null); 
    }
    
    public static function paginate($list, $total, $page, $pageSize) {
        self::success(['list' => $list, 'pagination' => ['total' => $total, 'page' => $page, 'pageSize' => $pageSize, 'totalPages' => ceil($total / $pageSize)]]);
    }
}
