<?php
require_once __DIR__ . '/BaseController.php';

class ForumController extends BaseController {
    public function categories() {
        $stmt = $this->db->query("SELECT fc.*, (SELECT COUNT(*) FROM forum_posts WHERE category_id = fc.id AND status = 'approved') as post_count FROM forum_categories fc WHERE fc.status = 1 ORDER BY fc.sort_order");
        Response::success($stmt->fetchAll());
    }

    public function posts() {
        list($page, $pageSize, $offset) = $this->getPagination();
        $categoryId = $this->getParam('category_id');
        $status = $this->getParam('status');
        
        // 默认只显示已审核的帖子，管理员可查看所有状态
        $auth = Auth::getCurrentUser();
        if ($auth && in_array($auth['role'], ['admin', 'teacher'])) {
            $where = $status ? "status = ?" : "1=1";
            $params = $status ? [$status] : [];
        } else {
            $where = "status = 'approved'";
            $params = [];
        }
        
        if ($categoryId) { $where .= " AND category_id = ?"; $params[] = $categoryId; }
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM forum_posts WHERE $where");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();
        
        $stmt = $this->db->prepare("SELECT p.*, u.real_name as author_name, u.role as author_role FROM forum_posts p LEFT JOIN users u ON p.user_id = u.id WHERE $where ORDER BY p.is_top DESC, p.created_at DESC LIMIT $offset, $pageSize");
        $stmt->execute($params);
        Response::paginate($stmt->fetchAll(), $total, $page, $pageSize);
    }

    public function showPost() {
        $id = $this->getParam('id');
        $stmt = $this->db->prepare("SELECT p.*, u.real_name as author_name, u.role as author_role FROM forum_posts p LEFT JOIN users u ON p.user_id = u.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        if (!$post) Response::error('帖子不存在', 404);
        
        // 非管理员只能查看已审核的帖子
        $auth = Auth::getCurrentUser();
        if ($post['status'] !== 'approved') {
            if (!$auth || (!in_array($auth['role'], ['admin', 'teacher']) && $post['user_id'] != $auth['user_id'])) {
                Response::error('帖子不存在或待审核', 404);
            }
        }
        
        $this->db->prepare("UPDATE forum_posts SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);
        $stmt = $this->db->prepare("SELECT r.*, u.real_name as author_name, u.role as author_role FROM forum_replies r LEFT JOIN users u ON r.user_id = u.id WHERE r.post_id = ? AND r.status = 'approved' ORDER BY r.created_at");
        $stmt->execute([$id]);
        $post['replies'] = $stmt->fetchAll();
        Response::success($post);
    }

    /**
     * 创建帖子 - 学生发帖需要审核，教师/导师直接通过
     */
    public function createPost() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        
        // 教师和导师发帖直接通过，学生需要审核
        $status = in_array($auth['role'], ['admin', 'teacher', 'mentor']) ? 'approved' : 'pending';
        
        $this->db->prepare("INSERT INTO forum_posts (category_id, user_id, title, content, knowledge_id, status) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$data['category_id'], $auth['user_id'], $data['title'], $data['content'], $data['knowledge_id'] ?? null, $status]);
        
        $message = $status === 'approved' ? '发布成功' : '发布成功，等待教师审核';
        Response::success(['id' => $this->db->lastInsertId(), 'status' => $status], $message);
    }

    /**
     * 回复帖子 - 学生回复需要审核
     */
    public function reply() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        
        // 教师和导师回复直接通过，学生需要审核
        $status = in_array($auth['role'], ['admin', 'teacher', 'mentor']) ? 'approved' : 'pending';
        
        $this->db->prepare("INSERT INTO forum_replies (post_id, user_id, content, parent_id, status) VALUES (?, ?, ?, ?, ?)")
            ->execute([$data['post_id'], $auth['user_id'], $data['content'], $data['parent_id'] ?? 0, $status]);
        
        $replyId = $this->db->lastInsertId();
        
        if ($status === 'approved') {
            $this->db->prepare("UPDATE forum_posts SET reply_count = reply_count + 1 WHERE id = ?")->execute([$data['post_id']]);
        }
        
        // 发送通知
        $this->sendReplyNotifications($data, $auth, $replyId);
        
        $message = $status === 'approved' ? '回复成功' : '回复成功，等待教师审核';
        Response::success(['status' => $status], $message);
    }
    
    /**
     * 发送回复通知
     */
    private function sendReplyNotifications($data, $auth, $replyId) {
        $notifyUserIds = [];
        
        // 1. 通知帖子作者
        $stmt = $this->db->prepare("SELECT user_id, title FROM forum_posts WHERE id = ?");
        $stmt->execute([$data['post_id']]);
        $post = $stmt->fetch();
        if ($post && $post['user_id'] != $auth['user_id']) {
            $notifyUserIds[$post['user_id']] = '您的帖子"' . mb_substr($post['title'], 0, 20) . '..."收到了新回复';
        }
        
        // 2. 如果是回复某条评论，通知原评论作者
        if (!empty($data['parent_id']) && $data['parent_id'] > 0) {
            $stmt = $this->db->prepare("SELECT user_id FROM forum_replies WHERE id = ?");
            $stmt->execute([$data['parent_id']]);
            $parentReply = $stmt->fetch();
            if ($parentReply && $parentReply['user_id'] != $auth['user_id'] && !isset($notifyUserIds[$parentReply['user_id']])) {
                $notifyUserIds[$parentReply['user_id']] = '您的评论收到了新回复';
            }
        }
        
        // 3. 解析内容中的 @用户名
        if (preg_match_all('/@(\S+)/', $data['content'], $matches)) {
            foreach ($matches[1] as $username) {
                $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? OR real_name = ?");
                $stmt->execute([$username, $username]);
                $mentionedUser = $stmt->fetch();
                if ($mentionedUser && $mentionedUser['id'] != $auth['user_id'] && !isset($notifyUserIds[$mentionedUser['id']])) {
                    $notifyUserIds[$mentionedUser['id']] = $auth['real_name'] . ' 在论坛中@了您';
                }
            }
        }
        
        // 插入通知记录
        $stmt = $this->db->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'forum')");
        foreach ($notifyUserIds as $userId => $content) {
            $stmt->execute([$userId, '论坛消息', $content]);
        }
    }
    
    /**
     * 审核帖子 - 教师/管理员
     */
    public function audit() {
        Auth::requireRole(['admin', 'teacher']);
        $data = $this->getJsonInput();
        
        if (empty($data['id']) || empty($data['action'])) {
            Response::error('参数不完整');
        }
        
        $action = $data['action']; // approve 或 reject
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        $this->db->prepare("UPDATE forum_posts SET status = ? WHERE id = ?")
            ->execute([$status, $data['id']]);
        
        Response::success(null, $action === 'approve' ? '审核通过' : '已拒绝');
    }
    
    /**
     * 审核回复 - 教师/管理员
     */
    public function auditReply() {
        Auth::requireRole(['admin', 'teacher']);
        $data = $this->getJsonInput();
        
        if (empty($data['id']) || empty($data['action'])) {
            Response::error('参数不完整');
        }
        
        $action = $data['action'];
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        // 获取回复信息
        $stmt = $this->db->prepare("SELECT post_id FROM forum_replies WHERE id = ?");
        $stmt->execute([$data['id']]);
        $reply = $stmt->fetch();
        
        $this->db->prepare("UPDATE forum_replies SET status = ? WHERE id = ?")
            ->execute([$status, $data['id']]);
        
        // 如果审核通过，更新帖子回复数
        if ($action === 'approve' && $reply) {
            $this->db->prepare("UPDATE forum_posts SET reply_count = reply_count + 1 WHERE id = ?")->execute([$reply['post_id']]);
        }
        
        Response::success(null, $action === 'approve' ? '审核通过' : '已拒绝');
    }
    
    /**
     * 置顶/取消置顶帖子
     */
    public function toggleTop() {
        Auth::requireRole(['admin', 'teacher']);
        $data = $this->getJsonInput();
        
        if (empty($data['id'])) {
            Response::error('缺少帖子ID');
        }
        
        $stmt = $this->db->prepare("SELECT is_top FROM forum_posts WHERE id = ?");
        $stmt->execute([$data['id']]);
        $post = $stmt->fetch();
        
        if (!$post) {
            Response::error('帖子不存在');
        }
        
        $newStatus = $post['is_top'] ? 0 : 1;
        $this->db->prepare("UPDATE forum_posts SET is_top = ? WHERE id = ?")
            ->execute([$newStatus, $data['id']]);
        
        Response::success(['is_top' => $newStatus], $newStatus ? '已置顶' : '已取消置顶');
    }
    
    /**
     * 待审核列表 - 教师/管理员
     */
    public function pending() {
        Auth::requireRole(['admin', 'teacher']);
        list($page, $pageSize, $offset) = $this->getPagination();
        
        // 待审核帖子
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM forum_posts WHERE status = 'pending'");
        $stmt->execute();
        $totalPosts = $stmt->fetchColumn();
        
        $stmt = $this->db->prepare("SELECT p.*, u.real_name as author_name, 'post' as item_type FROM forum_posts p LEFT JOIN users u ON p.user_id = u.id WHERE p.status = 'pending' ORDER BY p.created_at DESC");
        $stmt->execute();
        $pendingPosts = $stmt->fetchAll();
        
        // 待审核回复
        $stmt = $this->db->prepare("SELECT r.*, u.real_name as author_name, fp.title as post_title, 'reply' as item_type FROM forum_replies r LEFT JOIN users u ON r.user_id = u.id LEFT JOIN forum_posts fp ON r.post_id = fp.id WHERE r.status = 'pending' ORDER BY r.created_at DESC");
        $stmt->execute();
        $pendingReplies = $stmt->fetchAll();
        
        Response::success([
            'posts' => $pendingPosts,
            'replies' => $pendingReplies,
            'total_posts' => $totalPosts,
            'total_replies' => count($pendingReplies)
        ]);
    }
}
