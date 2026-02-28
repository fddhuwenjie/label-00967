<?php
require_once __DIR__ . '/BaseController.php';

class CaseController extends BaseController {
    public function index() {
        list($page, $pageSize, $offset) = $this->getPagination();
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM cases WHERE status = 1");
        $stmt->execute();
        $total = $stmt->fetchColumn();
        $stmt = $this->db->prepare("SELECT * FROM cases WHERE status = 1 ORDER BY created_at DESC LIMIT $offset, $pageSize");
        $stmt->execute();
        $cases = $stmt->fetchAll();
        
        // 如果用户已登录，获取进度信息
        $auth = Auth::check();
        if ($auth) {
            foreach ($cases as &$case) {
                $stmt = $this->db->prepare("SELECT * FROM case_progress WHERE user_id = ? AND case_id = ?");
                $stmt->execute([$auth['user_id'], $case['id']]);
                $progress = $stmt->fetch();
                $case['my_progress'] = $progress ?: null;
            }
        }
        
        Response::paginate($cases, $total, $page, $pageSize);
    }

    public function show() {
        $id = $this->getParam('id');
        $stmt = $this->db->prepare("SELECT * FROM cases WHERE id = ?");
        $stmt->execute([$id]);
        $case = $stmt->fetch();
        if (!$case) Response::error('案例不存在', 404);
        $stmt = $this->db->prepare("SELECT id, stage_order, title, description FROM case_stages WHERE case_id = ? ORDER BY stage_order");
        $stmt->execute([$id]);
        $case['stages'] = $stmt->fetchAll();
        
        // 获取用户进度
        $auth = Auth::check();
        if ($auth) {
            $stmt = $this->db->prepare("SELECT * FROM case_progress WHERE user_id = ? AND case_id = ?");
            $stmt->execute([$auth['user_id'], $id]);
            $case['my_progress'] = $stmt->fetch() ?: null;
        }
        
        Response::success($case);
    }

    public function getStage() {
        $auth = Auth::requireLogin();
        $caseId = $this->getParam('case_id');
        $stageOrder = $this->getParam('stage_order', 1);
        
        $stmt = $this->db->prepare("SELECT * FROM case_progress WHERE user_id = ? AND case_id = ?");
        $stmt->execute([$auth['user_id'], $caseId]);
        if (!$stmt->fetch()) {
            $this->db->prepare("INSERT INTO case_progress (user_id, case_id, current_stage, completed_stages, decision_records) VALUES (?, ?, 1, '[]', '{}')")
                ->execute([$auth['user_id'], $caseId]);
        }
        
        $stmt = $this->db->prepare("SELECT * FROM case_stages WHERE case_id = ? AND stage_order = ?");
        $stmt->execute([$caseId, $stageOrder]);
        $stage = $stmt->fetch();
        if (!$stage) Response::error('阶段不存在', 404);
        
        $stmt = $this->db->prepare("SELECT * FROM case_decisions WHERE stage_id = ? ORDER BY sort_order");
        $stmt->execute([$stage['id']]);
        $decisions = $stmt->fetchAll();
        foreach ($decisions as &$d) {
            $d['options'] = json_decode($d['options'], true);
            $d['feedback'] = json_decode($d['feedback'], true);
        }
        $stage['decisions'] = $decisions;
        
        $stmt = $this->db->prepare("SELECT * FROM case_progress WHERE user_id = ? AND case_id = ?");
        $stmt->execute([$auth['user_id'], $caseId]);
        $stage['progress'] = $stmt->fetch();
        
        $this->db->prepare("UPDATE case_progress SET current_stage = ? WHERE user_id = ? AND case_id = ?")->execute([$stageOrder, $auth['user_id'], $caseId]);
        Response::success($stage);
    }

    public function submitDecision() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        $stmt = $this->db->prepare("SELECT * FROM case_decisions WHERE id = ?");
        $stmt->execute([$data['decision_id']]);
        $decision = $stmt->fetch();
        if (!$decision) Response::error('决策点不存在');
        
        $isCorrect = $data['selected_option'] == $decision['correct_option'];
        $feedback = json_decode($decision['feedback'], true);
        
        $stmt = $this->db->prepare("SELECT decision_records, score FROM case_progress WHERE user_id = ? AND case_id = ?");
        $stmt->execute([$auth['user_id'], $data['case_id']]);
        $progress = $stmt->fetch();
        $records = json_decode($progress['decision_records'], true) ?: [];
        
        // 只有第一次回答才计分
        if (!isset($records[$data['decision_id']])) {
            $newScore = $progress['score'] + ($isCorrect ? 10 : 0);
        } else {
            $newScore = $progress['score'];
        }
        
        $records[$data['decision_id']] = ['selected' => $data['selected_option'], 'is_correct' => $isCorrect];
        
        $this->db->prepare("UPDATE case_progress SET decision_records = ?, score = ? WHERE user_id = ? AND case_id = ?")
            ->execute([json_encode($records), $newScore, $auth['user_id'], $data['case_id']]);
        
        Response::success(['is_correct' => $isCorrect, 'correct_option' => (int)$decision['correct_option'], 'explanation' => $decision['explanation'], 'feedback' => $feedback[$data['selected_option']] ?? '', 'current_score' => $newScore]);
    }

    public function complete() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        $caseId = $data['case_id'];
        
        // 获取案例总决策点数
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM case_decisions cd JOIN case_stages cs ON cd.stage_id = cs.id WHERE cs.case_id = ?");
        $stmt->execute([$caseId]);
        $totalDecisions = $stmt->fetchColumn();
        
        // 获取用户进度
        $stmt = $this->db->prepare("SELECT * FROM case_progress WHERE user_id = ? AND case_id = ?");
        $stmt->execute([$auth['user_id'], $caseId]);
        $progress = $stmt->fetch();
        
        if (!$progress) Response::error('未找到学习记录');
        
        $records = json_decode($progress['decision_records'], true) ?: [];
        $answeredCount = count($records);
        $correctCount = 0;
        foreach ($records as $r) {
            if ($r['is_correct']) $correctCount++;
        }
        
        // 更新为已完成
        $this->db->prepare("UPDATE case_progress SET status = 'completed', completed_at = NOW() WHERE user_id = ? AND case_id = ?")
            ->execute([$auth['user_id'], $caseId]);
        
        Response::success([
            'total_decisions' => (int)$totalDecisions,
            'answered_count' => $answeredCount,
            'correct_count' => $correctCount,
            'score' => $progress['score'],
            'accuracy' => $answeredCount > 0 ? round($correctCount / $answeredCount * 100) : 0
        ], '案例学习完成');
    }

    public function progress() {
        $auth = Auth::requireLogin();
        $caseId = $this->getParam('case_id');
        
        // 获取案例信息
        $stmt = $this->db->prepare("SELECT * FROM cases WHERE id = ?");
        $stmt->execute([$caseId]);
        $case = $stmt->fetch();
        if (!$case) Response::error('案例不存在');
        
        // 获取总决策点数
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM case_decisions cd JOIN case_stages cs ON cd.stage_id = cs.id WHERE cs.case_id = ?");
        $stmt->execute([$caseId]);
        $totalDecisions = $stmt->fetchColumn();
        
        // 获取用户进度
        $stmt = $this->db->prepare("SELECT * FROM case_progress WHERE user_id = ? AND case_id = ?");
        $stmt->execute([$auth['user_id'], $caseId]);
        $progress = $stmt->fetch();
        
        if (!$progress) {
            Response::success([
                'status' => 'not_started',
                'current_stage' => 0,
                'total_stages' => $case['total_stages'],
                'score' => 0,
                'answered_count' => 0,
                'correct_count' => 0,
                'total_decisions' => (int)$totalDecisions
            ]);
            return;
        }
        
        $records = json_decode($progress['decision_records'], true) ?: [];
        $correctCount = 0;
        foreach ($records as $r) {
            if ($r['is_correct']) $correctCount++;
        }
        
        Response::success([
            'status' => $progress['status'],
            'current_stage' => $progress['current_stage'],
            'total_stages' => $case['total_stages'],
            'score' => $progress['score'],
            'answered_count' => count($records),
            'correct_count' => $correctCount,
            'total_decisions' => (int)$totalDecisions,
            'started_at' => $progress['started_at'],
            'completed_at' => $progress['completed_at']
        ]);
    }

    // 重置案例进度（重新学习）
    public function resetProgress() {
        $auth = Auth::requireLogin();
        $data = $this->getJsonInput();
        $caseId = $data['case_id'];
        
        // 删除现有进度
        $this->db->prepare("DELETE FROM case_progress WHERE user_id = ? AND case_id = ?")
            ->execute([$auth['user_id'], $caseId]);
        
        // 创建新的进度记录
        $this->db->prepare("INSERT INTO case_progress (user_id, case_id, current_stage, completed_stages, decision_records, score, status) VALUES (?, ?, 1, '[]', '{}', 0, 'in_progress')")
            ->execute([$auth['user_id'], $caseId]);
        
        Response::success(null, '进度已重置');
    }
}
