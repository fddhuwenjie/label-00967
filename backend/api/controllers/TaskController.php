<?php
require_once __DIR__ . '/BaseController.php';

class TaskController extends BaseController {
    /**
     * 任务列表 - 支持定向发布筛选
     */
    public function index() {
        $auth = Auth::getCurrentUser();
        list($page, $pageSize, $offset) = $this->getPagination();
        
        $where = ["t.status = 'published'"];
        $params = [];
        
        // 如果是学生，只显示发布给自己或自己班级的任务
        if ($auth && $auth['role'] === 'student') {
            // 获取学生班级
            $stmt = $this->db->prepare("SELECT class_id FROM users WHERE id = ?");
            $stmt->execute([$auth['user_id']]);
            $user = $stmt->fetch();
            $classId = $user['class_id'] ?? 0;
            
            $where[] = "(t.target_type = 'all' OR 
                        (t.target_type = 'class' AND EXISTS (SELECT 1 FROM task_targets tt WHERE tt.task_id = t.id AND tt.target_type = 'class' AND tt.target_id = ?)) OR
                        (t.target_type = 'student' AND EXISTS (SELECT 1 FROM task_targets tt WHERE tt.task_id = t.id AND tt.target_type = 'student' AND tt.target_id = ?)))";
            $params[] = $classId;
            $params[] = $auth['user_id'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks t WHERE $whereClause");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();
        
        $stmt = $this->db->prepare("SELECT t.*, u.real_name as creator_name FROM tasks t LEFT JOIN users u ON t.creator_id = u.id WHERE $whereClause ORDER BY t.created_at DESC LIMIT $offset, $pageSize");
        $stmt->execute($params);
        $list = $stmt->fetchAll();
        
        if ($auth) {
            $taskIds = array_column($list, 'id');
            if ($taskIds) {
                $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
                $stmt = $this->db->prepare("SELECT * FROM task_submissions WHERE user_id = ? AND task_id IN ($placeholders)");
                $stmt->execute(array_merge([$auth['user_id']], $taskIds));
                $submissions = [];
                while ($row = $stmt->fetch()) $submissions[$row['task_id']] = $row;
                foreach ($list as &$item) $item['my_submission'] = $submissions[$item['id']] ?? null;
            }
        }
        Response::paginate($list, $total, $page, $pageSize);
    }

    public function show() {
        $auth = Auth::getCurrentUser();
        $id = $this->getParam('id');
        $stmt = $this->db->prepare("SELECT t.*, u.real_name as creator_name FROM tasks t LEFT JOIN users u ON t.creator_id = u.id WHERE t.id = ?");
        $stmt->execute([$id]);
        $task = $stmt->fetch();
        if (!$task) Response::error('任务不存在', 404);
        
        // 获取任务目标
        $stmt = $this->db->prepare("SELECT * FROM task_targets WHERE task_id = ?");
        $stmt->execute([$id]);
        $task['targets'] = $stmt->fetchAll();
        
        if ($auth) {
            $stmt = $this->db->prepare("SELECT * FROM task_submissions WHERE user_id = ? AND task_id = ?");
            $stmt->execute([$auth['user_id'], $id]);
            $task['my_submission'] = $stmt->fetch();
        }
        Response::success($task);
    }

    public function submit() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();

        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->execute([$data['task_id']]);
        $task = $stmt->fetch();
        if (!$task) Response::error('任务不存在', 404);

        if ($task['deadline'] && strtotime($task['deadline']) < time()) {
            Response::error('任务已截止，无法提交');
        }

        $stmt = $this->db->prepare("SELECT * FROM task_submissions WHERE user_id = ? AND task_id = ?");
        $stmt->execute([$auth['user_id'], $data['task_id']]);
        if ($stmt->fetch()) {
            $this->db->prepare("UPDATE task_submissions SET content = ?, attachments = ?, status = 'submitted', submitted_at = NOW() WHERE user_id = ? AND task_id = ?")
                ->execute([$data['content'], json_encode($data['attachments'] ?? []), $auth['user_id'], $data['task_id']]);
        } else {
            $this->db->prepare("INSERT INTO task_submissions (task_id, user_id, content, attachments, status) VALUES (?, ?, ?, ?, 'submitted')")
                ->execute([$data['task_id'], $auth['user_id'], $data['content'], json_encode($data['attachments'] ?? [])]);
        }
        Response::success(null, '提交成功');
    }

    /**
     * 创建任务 - 支持定向发布（全班级/指定学生）
     */
    public function create() {
        $auth = Auth::requireRole(['admin', 'teacher', 'mentor']);
        $data = $this->getJsonInput();
        
        // target_type: all(全部), class(指定班级), student(指定学生)
        $targetType = $data['target_type'] ?? 'all';
        
        $this->db->prepare("INSERT INTO tasks (title, content, creator_id, deadline, max_score, target_type, status) VALUES (?, ?, ?, ?, ?, ?, 'published')")
            ->execute([$data['title'], $data['content'], $auth['user_id'], $data['deadline'] ?? null, $data['max_score'] ?? 100, $targetType]);
        
        $taskId = $this->db->lastInsertId();
        
        // 保存任务目标
        if ($targetType !== 'all' && !empty($data['target_ids'])) {
            $stmt = $this->db->prepare("INSERT INTO task_targets (task_id, target_type, target_id) VALUES (?, ?, ?)");
            foreach ($data['target_ids'] as $targetId) {
                $stmt->execute([$taskId, $targetType, $targetId]);
            }
        }
        
        Response::success(['id' => $taskId], '创建成功');
    }

    public function grade() {
        // 管理员和教师可以批阅任务
        Auth::requireRole(['admin', 'teacher']);
        $data = $this->getJsonInput();
        $this->db->prepare("UPDATE task_submissions SET score = ?, feedback = ?, status = 'graded', graded_at = NOW() WHERE id = ?")
            ->execute([$data['score'], $data['feedback'] ?? '', $data['submission_id']]);
        Response::success(null, '批阅成功');
    }

    /**
     * 批量批阅 - 按任务/班级批量更新分数和反馈
     */
    public function batchGrade() {
        Auth::requireRole(['admin', 'teacher']);
        $data = $this->getJsonInput();
        
        if (empty($data['submissions']) || !is_array($data['submissions'])) {
            Response::error('请提供要批阅的提交列表');
        }
        
        $successCount = 0;
        $this->db->beginTransaction();
        
        try {
            $stmt = $this->db->prepare("UPDATE task_submissions SET score = ?, feedback = ?, status = 'graded', graded_at = NOW() WHERE id = ?");
            
            foreach ($data['submissions'] as $item) {
                if (!isset($item['submission_id']) || !isset($item['score'])) {
                    continue;
                }
                $stmt->execute([
                    $item['score'],
                    $item['feedback'] ?? '',
                    $item['submission_id']
                ]);
                $successCount++;
            }
            
            $this->db->commit();
            Response::success(['graded_count' => $successCount], "批量批阅成功，共批阅 {$successCount} 份作业");
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('批量批阅失败: ' . $e->getMessage());
        }
    }

    public function submissions() {
        Auth::requireRole(['admin', 'teacher', 'mentor']);
        $taskId = $this->getParam('task_id');
        $stmt = $this->db->prepare("SELECT ts.*, u.real_name, u.username, u.class_id, c.name as class_name FROM task_submissions ts LEFT JOIN users u ON ts.user_id = u.id LEFT JOIN classes c ON u.class_id = c.id WHERE ts.task_id = ? ORDER BY ts.submitted_at DESC");
        $stmt->execute([$taskId]);
        Response::success($stmt->fetchAll());
    }
    
    /**
     * 班级成绩报表
     */
    public function classReport() {
        Auth::requireRole(['admin', 'teacher', 'mentor']);
        $taskId = $this->getParam('task_id');
        $classId = $this->getParam('class_id');
        
        if (!$taskId) {
            Response::error('缺少任务ID');
        }
        
        // 获取任务信息
        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch();
        
        if (!$task) {
            Response::error('任务不存在');
        }
        
        // 按班级统计
        $where = $classId ? "AND u.class_id = ?" : "";
        $params = $classId ? [$taskId, $classId] : [$taskId];
        
        $stmt = $this->db->prepare("
            SELECT c.id as class_id, c.name as class_name,
                   COUNT(DISTINCT u.id) as total_students,
                   COUNT(ts.id) as submitted_count,
                   COUNT(CASE WHEN ts.status = 'graded' THEN 1 END) as graded_count,
                   AVG(ts.score) as avg_score,
                   MAX(ts.score) as max_score,
                   MIN(ts.score) as min_score
            FROM classes c
            LEFT JOIN users u ON u.class_id = c.id AND u.role = 'student'
            LEFT JOIN task_submissions ts ON ts.user_id = u.id AND ts.task_id = ?
            WHERE 1=1 $where
            GROUP BY c.id
        ");
        $stmt->execute($params);
        $classStats = $stmt->fetchAll();
        
        // 获取详细提交列表
        $stmt = $this->db->prepare("
            SELECT ts.*, u.real_name, u.username, c.name as class_name
            FROM task_submissions ts
            JOIN users u ON ts.user_id = u.id
            LEFT JOIN classes c ON u.class_id = c.id
            WHERE ts.task_id = ? " . ($classId ? "AND u.class_id = ?" : "") . "
            ORDER BY c.name, ts.score DESC
        ");
        $stmt->execute($params);
        $submissions = $stmt->fetchAll();
        
        Response::success([
            'task' => $task,
            'class_stats' => $classStats,
            'submissions' => $submissions
        ]);
    }
}
