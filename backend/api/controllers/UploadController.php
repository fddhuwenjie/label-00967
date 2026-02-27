<?php
require_once __DIR__ . '/BaseController.php';

class UploadController extends BaseController {
    private $allowedTypes = [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx',
        'mp4', 'webm', 'ogg', 'avi', 'mov',
        'jpg', 'jpeg', 'png', 'gif', 'bmp',
        'zip', 'rar', '7z', 'txt', 'md'
    ];
    
    /**
     * 单文件上传
     */
    public function upload() {
        $auth = Auth::requireLogin();
        if (empty($_FILES['file'])) Response::error('请选择文件');
        
        $file = $_FILES['file'];
        $result = $this->processUpload($file, $auth['user_id']);
        
        $this->log('upload', 'file', "上传文件: {$file['name']}", $auth['user_id']);
        Response::success($result);
    }
    
    /**
     * 批量上传（支持多文件）
     */
    public function batchUpload() {
        $auth = Auth::requireLogin();
        
        if (empty($_FILES['files'])) Response::error('请选择文件');
        
        $files = $_FILES['files'];
        $results = [];
        $errors = [];
        
        // 处理多文件上传
        $fileCount = is_array($files['name']) ? count($files['name']) : 1;
        
        for ($i = 0; $i < $fileCount; $i++) {
            $file = [
                'name' => is_array($files['name']) ? $files['name'][$i] : $files['name'],
                'type' => is_array($files['type']) ? $files['type'][$i] : $files['type'],
                'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'],
                'error' => is_array($files['error']) ? $files['error'][$i] : $files['error'],
                'size' => is_array($files['size']) ? $files['size'][$i] : $files['size']
            ];
            
            try {
                $result = $this->processUpload($file, $auth['user_id']);
                $results[] = $result;
            } catch (Exception $e) {
                $errors[] = ['name' => $file['name'], 'error' => $e->getMessage()];
            }
        }
        
        $this->log('batch_upload', 'file', "批量上传 {$fileCount} 个文件", $auth['user_id']);
        
        Response::success([
            'uploaded' => $results,
            'errors' => $errors,
            'total' => $fileCount,
            'success_count' => count($results),
            'error_count' => count($errors)
        ]);
    }
    
    /**
     * 分片上传初始化
     */
    public function initChunk() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        
        if (empty($data['filename']) || empty($data['filesize']) || empty($data['chunks'])) {
            Response::error('参数不完整');
        }
        
        // 文件大小校验：不超过200MB
        if ($data['filesize'] > 200 * 1024 * 1024) {
            Response::error('文件大小不能超过200MB');
        }
        
        $ext = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedTypes)) {
            Response::error('不支持的文件类型');
        }
        
        // 生成唯一上传ID
        $uploadId = md5($auth['user_id'] . $data['filename'] . $data['filesize'] . time());
        $tempDir = __DIR__ . '/../../uploads/chunks/' . $uploadId;
        
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        // 保存上传信息
        $info = [
            'upload_id' => $uploadId,
            'filename' => $data['filename'],
            'filesize' => $data['filesize'],
            'chunks' => $data['chunks'],
            'uploaded_chunks' => [],
            'user_id' => $auth['user_id'],
            'created_at' => time()
        ];
        file_put_contents($tempDir . '/info.json', json_encode($info));
        
        Response::success(['upload_id' => $uploadId, 'chunks' => $data['chunks']]);
    }
    
    /**
     * 上传分片
     */
    public function uploadChunk() {
        $auth = Auth::requireLogin();
        
        $uploadId = $this->getParam('upload_id');
        $chunkIndex = (int)$this->getParam('chunk_index');
        
        if (empty($uploadId) || empty($_FILES['chunk'])) {
            Response::error('参数不完整');
        }
        
        $tempDir = __DIR__ . '/../../uploads/chunks/' . $uploadId;
        $infoFile = $tempDir . '/info.json';
        
        if (!file_exists($infoFile)) {
            Response::error('上传会话不存在或已过期');
        }
        
        $info = json_decode(file_get_contents($infoFile), true);
        
        // 验证用户
        if ($info['user_id'] != $auth['user_id']) {
            Response::error('无权操作');
        }
        
        // 保存分片
        $chunkFile = $tempDir . '/chunk_' . $chunkIndex;
        move_uploaded_file($_FILES['chunk']['tmp_name'], $chunkFile);
        
        // 更新进度
        $info['uploaded_chunks'][] = $chunkIndex;
        $info['uploaded_chunks'] = array_unique($info['uploaded_chunks']);
        file_put_contents($infoFile, json_encode($info));
        
        $progress = count($info['uploaded_chunks']) / $info['chunks'] * 100;
        
        Response::success([
            'chunk_index' => $chunkIndex,
            'progress' => round($progress, 2),
            'uploaded_count' => count($info['uploaded_chunks']),
            'total_chunks' => $info['chunks']
        ]);
    }
    
    /**
     * 合并分片完成上传
     */
    public function mergeChunks() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        
        $uploadId = $data['upload_id'] ?? '';
        if (empty($uploadId)) {
            Response::error('缺少上传ID');
        }
        
        $tempDir = __DIR__ . '/../../uploads/chunks/' . $uploadId;
        $infoFile = $tempDir . '/info.json';
        
        if (!file_exists($infoFile)) {
            Response::error('上传会话不存在');
        }
        
        $info = json_decode(file_get_contents($infoFile), true);
        
        // 验证所有分片已上传
        if (count($info['uploaded_chunks']) < $info['chunks']) {
            Response::error('分片未完全上传');
        }
        
        // 合并文件
        $ext = pathinfo($info['filename'], PATHINFO_EXTENSION);
        $finalName = uniqid() . '_' . time() . '.' . $ext;
        $finalPath = __DIR__ . '/../../uploads/' . $finalName;
        
        $fp = fopen($finalPath, 'wb');
        for ($i = 0; $i < $info['chunks']; $i++) {
            $chunkFile = $tempDir . '/chunk_' . $i;
            if (file_exists($chunkFile)) {
                fwrite($fp, file_get_contents($chunkFile));
                unlink($chunkFile);
            }
        }
        fclose($fp);
        
        // 清理临时目录
        unlink($infoFile);
        rmdir($tempDir);
        
        $this->log('chunk_upload', 'file', "分片上传完成: {$info['filename']}", $auth['user_id']);
        
        Response::success([
            'url' => '/uploads/' . $finalName,
            'name' => $info['filename'],
            'size' => filesize($finalPath),
            'type' => $ext
        ]);
    }
    
    /**
     * 处理单个文件上传
     */
    private function processUpload($file, $userId) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('上传错误: ' . $this->getUploadError($file['error']));
        }
        
        if ($file['size'] > 200 * 1024 * 1024) {
            throw new Exception('文件大小不能超过200MB');
        }
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedTypes)) {
            throw new Exception('不支持的文件类型: ' . $ext);
        }
        
        $filename = uniqid() . '_' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/../../uploads/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $path = $uploadDir . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            throw new Exception('文件保存失败');
        }
        
        return [
            'url' => '/uploads/' . $filename,
            'name' => $file['name'],
            'size' => $file['size'],
            'type' => $ext
        ];
    }
    
    private function getUploadError($code) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => '文件超过服务器限制',
            UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
            UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败',
            UPLOAD_ERR_EXTENSION => '文件上传被扩展阻止'
        ];
        return $errors[$code] ?? '未知错误';
    }
}
