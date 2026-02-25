<?php
require_once __DIR__ . '/BaseController.php';

class StatsController extends BaseController {
    public function dashboard() {
        $stats = [];
        
        // 资源统计（按类型分类）
        $stats['resources'] = [
            'total' => $this->db->query("SELECT COUNT(*) FROM resources WHERE status = 1")->fetchColumn(),
            'courseware' => $this->db->query("SELECT COUNT(*) FROM resources WHERE status = 1 AND type = 'courseware'")->fetchColumn(),
            'video' => $this->db->query("SELECT COUNT(*) FROM resources WHERE status = 1 AND type = 'video'")->fetchColumn(),
            'document' => $this->db->query("SELECT COUNT(*) FROM resources WHERE status = 1 AND type = 'document'")->fetchColumn(),
            'template' => $this->db->query("SELECT COUNT(*) FROM resources WHERE status = 1 AND type = 'template'")->fetchColumn()
        ];
        
        // 案例统计
        $stats['cases'] = [
            'total' => $this->db->query("SELECT COUNT(*) FROM cases WHERE status = 1")->fetchColumn()
        ];
        
        // 任务统计
        $stats['tasks'] = [
            'published' => $this->db->query("SELECT COUNT(*) FROM tasks WHERE status = 'published'")->fetchColumn(),
            'submissions' => $this->db->query("SELECT COUNT(*) FROM task_submissions")->fetchColumn(),
            'graded' => $this->db->query("SELECT COUNT(*) FROM task_submissions WHERE status = 'graded'")->fetchColumn()
        ];
        
        // 用户统计（按角色分类）
        $stats['users'] = [
            'total' => $this->db->query("SELECT COUNT(*) FROM users WHERE status = 1")->fetchColumn(),
            'admin' => $this->db->query("SELECT COUNT(*) FROM users WHERE status = 1 AND role = 'admin'")->fetchColumn(),
            'teacher' => $this->db->query("SELECT COUNT(*) FROM users WHERE status = 1 AND role = 'teacher'")->fetchColumn(),
            'mentor' => $this->db->query("SELECT COUNT(*) FROM users WHERE status = 1 AND role = 'mentor'")->fetchColumn(),
            'student' => $this->db->query("SELECT COUNT(*) FROM users WHERE status = 1 AND role = 'student'")->fetchColumn()
        ];
        
        // 论坛统计
        $stats['forum'] = [
            'posts' => $this->db->query("SELECT COUNT(*) FROM forum_posts")->fetchColumn(),
            'replies' => $this->db->query("SELECT COUNT(*) FROM forum_replies")->fetchColumn(),
            'pending' => $this->db->query("SELECT COUNT(*) FROM forum_posts WHERE status = 'pending'")->fetchColumn() +
                        $this->db->query("SELECT COUNT(*) FROM forum_replies WHERE status = 'pending'")->fetchColumn()
        ];
        
        // 班级统计
        $classStmt = $this->db->query("
            SELECT c.id, c.name, c.grade, c.major, COUNT(u.id) as student_count 
            FROM classes c 
            LEFT JOIN users u ON u.class_id = c.id AND u.role = 'student' AND u.status = 1
            GROUP BY c.id, c.name, c.grade, c.major
            ORDER BY c.id
        ");
        $stats['classes'] = $classStmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success($stats);
    }
}
