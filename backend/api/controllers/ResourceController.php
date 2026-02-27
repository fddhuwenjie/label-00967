<?php
/**
 * 资源控制器 - 完整实现
 */
require_once __DIR__ . '/BaseController.php';

class ResourceController extends BaseController {
    
    /**
     * 资源列表 - 支持多维度筛选（类型、难度、知识点、关键词）
     */
    public function index() {
        list($page, $pageSize, $offset) = $this->getPagination();
        
        $where = ['r.status = 1'];
        $params = [];
        
        // 类型筛选
        if ($type = $this->getParam('type')) {
            $where[] = 'r.type = ?';
            $params[] = $type;
        }
        
        // 难度筛选
        if ($difficulty = $this->getParam('difficulty')) {
            $where[] = 'r.difficulty = ?';
            $params[] = $difficulty;
        }
        
        // 知识点筛选
        if ($knowledgeId = $this->getParam('knowledge_id')) {
            $where[] = 'EXISTS (SELECT 1 FROM resource_knowledge rk WHERE rk.resource_id = r.id AND rk.knowledge_id = ?)';
            $params[] = $knowledgeId;
        }
        
        // 关键词搜索
        if ($keyword = $this->getParam('keyword')) {
            $where[] = '(r.title LIKE ? OR r.description LIKE ?)';
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
        }
        
        $whereClause = implode(' AND ', $where);
        
        // 获取总数
        $countSql = "SELECT COUNT(*) FROM resources r WHERE $whereClause";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = $stmt->fetchColumn();
        
        // 获取列表
        $sql = "
            SELECT r.*, u.real_name as uploader_name,
                   GROUP_CONCAT(DISTINCT kp.name) as knowledge_names,
                   GROUP_CONCAT(DISTINCT kp.id) as knowledge_ids
            FROM resources r
            LEFT JOIN users u ON r.uploader_id = u.id
            LEFT JOIN resource_knowledge rk ON r.id = rk.resource_id
            LEFT JOIN knowledge_points kp ON rk.knowledge_id = kp.id
            WHERE $whereClause
            GROUP BY r.id
            ORDER BY r.created_at DESC
            LIMIT $offset, $pageSize
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll();
        
        // 检查收藏状态
        $auth = Auth::getCurrentUser();
        if ($auth) {
            $resourceIds = array_column($list, 'id');
            if ($resourceIds) {
                $placeholders = implode(',', array_fill(0, count($resourceIds), '?'));
                $stmt = $this->db->prepare("
                    SELECT resource_id FROM resource_favorites 
                    WHERE user_id = ? AND resource_id IN ($placeholders)
                ");
                $stmt->execute(array_merge([$auth['user_id']], $resourceIds));
                $favorites = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($list as &$item) {
                    $item['is_favorited'] = in_array($item['id'], $favorites);
                }
            }
        }
        
        Response::paginate($list, $total, $page, $pageSize);
    }
    
    /**
     * 资源详情
     */
    public function show() {
        $id = $this->getParam('id');
        if (!$id) {
            Response::error('缺少资源ID');
        }
        
        $stmt = $this->db->prepare("
            SELECT r.*, u.real_name as uploader_name
            FROM resources r
            LEFT JOIN users u ON r.uploader_id = u.id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $resource = $stmt->fetch();
        
        if (!$resource) {
            Response::error('资源不存在', 404);
        }
        
        // 获取知识点
        $stmt = $this->db->prepare("
            SELECT kp.* FROM knowledge_points kp
            JOIN resource_knowledge rk ON kp.id = rk.knowledge_id
            WHERE rk.resource_id = ?
        ");
        $stmt->execute([$id]);
        $resource['knowledge_points'] = $stmt->fetchAll();
        
        // 增加浏览次数
        $this->db->prepare("UPDATE resources SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);
        
        Response::success($resource);
    }
    
    /**
     * 创建资源
     */
    public function create() {
        $auth = Auth::requireRole(['admin', 'teacher', 'mentor']);
        $data = $this->getJsonInput();
        
        $required = ['title', 'type'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                Response::error("$field 不能为空");
            }
        }
        
        $stmt = $this->db->prepare("
            INSERT INTO resources (title, description, type, difficulty, file_path, file_size, file_type, cover_image, duration, uploader_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['type'],
            $data['difficulty'] ?? 'beginner',
            $data['file_path'] ?? '',
            $data['file_size'] ?? 0,
            $data['file_type'] ?? '',
            $data['cover_image'] ?? '',
            $data['duration'] ?? 0,
            $auth['user_id']
        ]);
        
        $resourceId = $this->db->lastInsertId();
        
        // 关联知识点
        if (!empty($data['knowledge_ids'])) {
            $stmt = $this->db->prepare("INSERT INTO resource_knowledge (resource_id, knowledge_id) VALUES (?, ?)");
            foreach ($data['knowledge_ids'] as $kId) {
                $stmt->execute([$resourceId, $kId]);
            }
        }
        
        $this->log('create', 'resource', "创建资源: {$data['title']}", $auth['user_id']);
        
        Response::success(['id' => $resourceId], '创建成功');
    }
    
    /**
     * 更新资源
     */
    public function update() {
        $auth = Auth::requireRole(['admin', 'teacher', 'mentor']);
        $data = $this->getJsonInput();
        
        if (empty($data['id'])) {
            Response::error('缺少资源ID');
        }
        
        $allowedFields = ['title', 'description', 'type', 'difficulty', 'file_path', 'file_size', 'file_type', 'cover_image', 'duration', 'status'];
        $updates = [];
        $params = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            Response::error('没有要更新的内容');
        }
        
        $params[] = $data['id'];
        $sql = "UPDATE resources SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        // 更新知识点关联
        if (isset($data['knowledge_ids'])) {
            $this->db->prepare("DELETE FROM resource_knowledge WHERE resource_id = ?")->execute([$data['id']]);
            $stmt = $this->db->prepare("INSERT INTO resource_knowledge (resource_id, knowledge_id) VALUES (?, ?)");
            foreach ($data['knowledge_ids'] as $kId) {
                $stmt->execute([$data['id'], $kId]);
            }
        }
        
        Response::success(null, '更新成功');
    }
    
    /**
     * 删除资源
     */
    public function delete() {
        $auth = Auth::requireRole(['admin']);
        $id = $this->getParam('id');
        
        if (!$id) {
            Response::error('缺少资源ID');
        }
        
        $this->db->prepare("DELETE FROM resource_knowledge WHERE resource_id = ?")->execute([$id]);
        $this->db->prepare("DELETE FROM resource_favorites WHERE resource_id = ?")->execute([$id]);
        $this->db->prepare("DELETE FROM resources WHERE id = ?")->execute([$id]);
        
        Response::success(null, '删除成功');
    }
    
    /**
     * 真实文件下载 - 支持断点续传
     */
    public function download() {
        $auth = Auth::requireLogin();
        $id = $this->getParam('id');
        
        if (!$id) {
            Response::error('缺少资源ID');
        }
        
        $stmt = $this->db->prepare("SELECT * FROM resources WHERE id = ? AND status = 1");
        $stmt->execute([$id]);
        $resource = $stmt->fetch();
        
        if (!$resource) {
            Response::error('资源不存在');
        }
        
        // 检查下载权限（可扩展为更细粒度控制）
        $canDownload = true;
        if (!empty($resource['download_role'])) {
            $allowedRoles = json_decode($resource['download_role'], true) ?: [];
            if (!in_array($auth['role'], $allowedRoles)) {
                $canDownload = false;
            }
        }
        
        if (!$canDownload) {
            Response::error('您没有下载此资源的权限', 403);
        }
        
        // 增加下载次数
        $this->db->prepare("UPDATE resources SET download_count = download_count + 1 WHERE id = ?")->execute([$id]);
        
        // 记录下载日志
        $this->log('download', 'resource', "下载资源: {$resource['title']}", $auth['user_id']);
        
        $filePath = $resource['file_path'];
        
        // 如果是相对路径，转换为绝对路径
        if (strpos($filePath, '/') === 0) {
            $fullPath = __DIR__ . '/../../..' . $filePath;
        } else {
            $fullPath = __DIR__ . '/../../uploads/' . $filePath;
        }
        
        // 检查文件是否存在
        if (!file_exists($fullPath)) {
            // 如果是相对路径，构造一个可访问的URL
            $downloadUrl = $filePath;
            // 如果路径不以http开头，且不以/开头，添加uploads前缀
            if (!preg_match('/^https?:\/\//', $filePath) && strpos($filePath, '/') !== 0) {
                $downloadUrl = '/api/uploads/' . $filePath;
            }
            // 返回下载URL让前端处理
            Response::success([
                'download_url' => $downloadUrl,
                'filename' => $resource['title'] . '.' . pathinfo($filePath, PATHINFO_EXTENSION),
                'file_size' => $resource['file_size'],
                'file_type' => $resource['file_type']
            ]);
            return;
        }
        
        // 真实文件下载 - 支持断点续传
        $fileSize = filesize($fullPath);
        $fileName = $resource['title'] . '.' . pathinfo($fullPath, PATHINFO_EXTENSION);
        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
        
        // 处理Range请求（断点续传）
        $start = 0;
        $end = $fileSize - 1;
        
        if (isset($_SERVER['HTTP_RANGE'])) {
            $range = $_SERVER['HTTP_RANGE'];
            if (preg_match('/bytes=(\d+)-(\d*)/', $range, $matches)) {
                $start = intval($matches[1]);
                if (!empty($matches[2])) {
                    $end = intval($matches[2]);
                }
            }
            
            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes $start-$end/$fileSize");
        } else {
            header('HTTP/1.1 200 OK');
        }
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . rawurlencode($fileName) . '"');
        header('Content-Length: ' . ($end - $start + 1));
        header('Accept-Ranges: bytes');
        header('Cache-Control: no-cache');
        
        // 输出文件内容
        $fp = fopen($fullPath, 'rb');
        fseek($fp, $start);
        
        $bufferSize = 8192;
        $remaining = $end - $start + 1;
        
        while ($remaining > 0 && !feof($fp)) {
            $readSize = min($bufferSize, $remaining);
            echo fread($fp, $readSize);
            $remaining -= $readSize;
            flush();
        }
        
        fclose($fp);
        exit;
    }
    
    /**
     * 资源预览 - 支持课件在线查看、视频断点续播
     */
    public function preview() {
        $auth = Auth::requireLogin();
        $id = $this->getParam('id');
        
        if (!$id) {
            Response::error('缺少资源ID');
        }
        
        $stmt = $this->db->prepare("SELECT * FROM resources WHERE id = ? AND status = 1");
        $stmt->execute([$id]);
        $resource = $stmt->fetch();
        
        if (!$resource) {
            Response::error('资源不存在');
        }
        
        // 增加浏览次数
        $this->db->prepare("UPDATE resources SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);
        
        $filePath = $resource['file_path'];
        $fileType = strtolower($resource['file_type'] ?: pathinfo($filePath, PATHINFO_EXTENSION));
        
        // 获取用户的播放进度（视频）
        $progress = 0;
        if (in_array($fileType, ['mp4', 'webm', 'ogg', 'avi', 'mov'])) {
            $stmt = $this->db->prepare("SELECT progress FROM resource_progress WHERE user_id = ? AND resource_id = ?");
            $stmt->execute([$auth['user_id'], $id]);
            $row = $stmt->fetch();
            if ($row) {
                $progress = $row['progress'];
            }
        }
        
        // 根据文件类型返回预览信息
        $previewData = [
            'id' => $resource['id'],
            'title' => $resource['title'],
            'type' => $resource['type'],
            'file_type' => $fileType,
            'file_path' => $filePath,
            'duration' => $resource['duration'],
            'progress' => $progress,
            'can_preview' => false,
            'preview_url' => null
        ];
        
        // 支持预览的文件类型
        $previewableTypes = [
            'pdf' => true,
            'mp4' => true,
            'webm' => true,
            'ogg' => true,
            'jpg' => true,
            'jpeg' => true,
            'png' => true,
            'gif' => true
        ];
        
        if (isset($previewableTypes[$fileType])) {
            $previewData['can_preview'] = true;
            $previewData['preview_url'] = $filePath;
        }
        
        Response::success($previewData);
    }
    
    /**
     * 保存视频播放进度
     */
    public function saveProgress() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        
        if (empty($data['resource_id']) || !isset($data['progress'])) {
            Response::error('参数不完整');
        }
        
        $stmt = $this->db->prepare("
            INSERT INTO resource_progress (user_id, resource_id, progress, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE progress = ?, updated_at = NOW()
        ");
        $stmt->execute([
            $auth['user_id'],
            $data['resource_id'],
            $data['progress'],
            $data['progress']
        ]);
        
        Response::success(null, '进度已保存');
    }
    
    /**
     * 收藏/取消收藏
     */
    public function favorite() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        
        if (empty($data['resource_id'])) {
            Response::error('缺少资源ID');
        }
        
        $stmt = $this->db->prepare("SELECT id FROM resource_favorites WHERE user_id = ? AND resource_id = ?");
        $stmt->execute([$auth['user_id'], $data['resource_id']]);
        $exists = $stmt->fetch();
        
        if ($exists) {
            $this->db->prepare("DELETE FROM resource_favorites WHERE user_id = ? AND resource_id = ?")
                ->execute([$auth['user_id'], $data['resource_id']]);
            Response::success(['is_favorited' => false], '取消收藏成功');
        } else {
            $this->db->prepare("INSERT INTO resource_favorites (user_id, resource_id) VALUES (?, ?)")
                ->execute([$auth['user_id'], $data['resource_id']]);
            Response::success(['is_favorited' => true], '收藏成功');
        }
    }
    
    /**
     * 我的收藏
     */
    public function favorites() {
        $auth = Auth::requireLogin();
        list($page, $pageSize, $offset) = $this->getPagination();
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM resource_favorites WHERE user_id = ?");
        $stmt->execute([$auth['user_id']]);
        $total = $stmt->fetchColumn();
        
        $stmt = $this->db->prepare("
            SELECT r.*, rf.created_at as favorited_at
            FROM resources r
            JOIN resource_favorites rf ON r.id = rf.resource_id
            WHERE rf.user_id = ?
            ORDER BY rf.created_at DESC
            LIMIT $offset, $pageSize
        ");
        $stmt->execute([$auth['user_id']]);
        $list = $stmt->fetchAll();
        
        Response::paginate($list, $total, $page, $pageSize);
    }
    
    /**
     * 资源统计报表
     */
    public function report() {
        Auth::requireRole(['admin', 'teacher']);
        
        // 按类型统计
        $stmt = $this->db->query("
            SELECT type, 
                   COUNT(*) as count, 
                   SUM(download_count) as downloads, 
                   SUM(view_count) as views,
                   SUM(file_size) as total_size
            FROM resources WHERE status = 1
            GROUP BY type
        ");
        $byType = $stmt->fetchAll();
        
        // 按难度统计
        $stmt = $this->db->query("
            SELECT difficulty, COUNT(*) as count
            FROM resources WHERE status = 1
            GROUP BY difficulty
        ");
        $byDifficulty = $stmt->fetchAll();
        
        // 按知识点统计
        $stmt = $this->db->query("
            SELECT kp.name, COUNT(rk.resource_id) as count
            FROM knowledge_points kp
            LEFT JOIN resource_knowledge rk ON kp.id = rk.knowledge_id
            GROUP BY kp.id
            ORDER BY count DESC
            LIMIT 10
        ");
        $byKnowledge = $stmt->fetchAll();
        
        // 热门资源TOP10
        $stmt = $this->db->query("
            SELECT id, title, type, download_count, view_count
            FROM resources WHERE status = 1
            ORDER BY download_count DESC
            LIMIT 10
        ");
        $topDownloads = $stmt->fetchAll();
        
        // 最近上传
        $stmt = $this->db->query("
            SELECT r.id, r.title, r.type, r.created_at, u.real_name as uploader
            FROM resources r
            LEFT JOIN users u ON r.uploader_id = u.id
            WHERE r.status = 1
            ORDER BY r.created_at DESC
            LIMIT 10
        ");
        $recentUploads = $stmt->fetchAll();
        
        // 月度趋势
        $stmt = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
            FROM resources
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY month
            ORDER BY month
        ");
        $monthlyTrend = $stmt->fetchAll();
        
        Response::success([
            'by_type' => $byType,
            'by_difficulty' => $byDifficulty,
            'by_knowledge' => $byKnowledge,
            'top_downloads' => $topDownloads,
            'recent_uploads' => $recentUploads,
            'monthly_trend' => $monthlyTrend
        ]);
    }
}
