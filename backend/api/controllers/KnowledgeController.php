<?php
require_once __DIR__ . '/BaseController.php';

class KnowledgeController extends BaseController {
    public function index() {
        $stmt = $this->db->query("SELECT * FROM knowledge_points ORDER BY sort_order");
        Response::success($stmt->fetchAll());
    }

    public function tree() {
        $stmt = $this->db->query("SELECT * FROM knowledge_points ORDER BY sort_order");
        $all = $stmt->fetchAll();
        $tree = $this->buildTree($all);
        Response::success($tree);
    }

    private function buildTree($items, $parentId = null) {
        $result = [];
        foreach ($items as $item) {
            if ($item['parent_id'] == $parentId) {
                $item['children'] = $this->buildTree($items, $item['id']);
                $result[] = $item;
            }
        }
        return $result;
    }
}
