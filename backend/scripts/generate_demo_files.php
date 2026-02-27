<?php
/**
 * 演示文件生成脚本
 * 用于生成数据库中引用的演示文件，避免下载/预览时报错
 */

$baseDir = __DIR__ . '/../uploads';
$directories = [
    'courseware',
    'video',
    'document',
    'template',
    'chunks'
];

echo "开始生成演示文件...\n";

// 1. 创建目录
foreach ($directories as $dir) {
    $path = $baseDir . '/' . $dir;
    if (!is_dir($path)) {
        if (mkdir($path, 0755, true)) {
            echo "创建目录: $path\n";
        } else {
            echo "创建目录失败: $path\n";
        }
    }
}

// 2. 定义演示文件列表（对应 init.sql 中的数据）
$files = [
    // 课件
    '/courseware/se_intro.pdf' => '软件工程导论 - 演示PDF',
    '/courseware/requirements_eng.pdf' => '需求工程基础 - 演示PDF',
    '/courseware/uml_modeling.pdf' => 'UML建模技术 - 演示PDF',
    '/courseware/database_design.pdf' => '数据库设计原理 - 演示PDF',
    '/courseware/architecture.pdf' => '软件架构设计 - 演示PDF',
    '/courseware/testing.pdf' => '软件测试技术 - 演示PDF',
    '/courseware/agile.pdf' => '敏捷开发方法 - 演示PDF',
    '/courseware/project_mgmt.pdf' => '软件项目管理 - 演示PDF',
    '/courseware/quality.pdf' => '软件质量保证 - 演示PDF',
    '/courseware/config_mgmt.pdf' => '软件配置管理 - 演示PDF',
    '/courseware/ood.pdf' => '面向对象设计 - 演示PDF',
    '/courseware/web_dev.pdf' => 'Web开发基础 - 演示PDF',
    '/courseware/backend_dev.pdf' => '后端开发技术 - 演示PDF',
    '/courseware/devops.pdf' => 'DevOps实践 - 演示PDF',
    '/courseware/security.pdf' => '软件安全基础 - 演示PDF',
    
    // 视频 (使用空文件，仅作占位，实际播放会失败但不会404)
    '/video/requirements_tutorial.mp4' => '需求分析实战教程 - 演示视频',
    '/video/git_tutorial.mp4' => 'Git版本控制入门 - 演示视频',
    '/video/scrum_practice.mp4' => '敏捷开发Scrum实践 - 演示视频',
    '/video/architecture_case.mp4' => '软件架构设计案例 - 演示视频',
    '/video/auto_testing.mp4' => '自动化测试实战 - 演示视频',
    
    // 文档
    '/document/ecommerce_srs.pdf' => '电商系统需求规格说明书 - 演示文档',
    '/document/hospital_design.pdf' => '医院管理系统设计文档 - 演示文档',
    '/document/edu_test_report.pdf' => '在线教育平台测试报告 - 演示文档',
    '/document/logistics_db.pdf' => '物流系统数据库设计 - 演示文档',
    '/document/social_prd.pdf' => '社交APP产品需求文档 - 演示文档',
    '/document/erp_architecture.pdf' => '企业ERP系统架构方案 - 演示文档',
    '/document/smarthome_api.pdf' => '智能家居系统接口文档 - 演示文档',
    '/document/finance_security.pdf' => '金融系统安全设计方案 - 演示文档',
    
    // 模板
    '/template/project_plan.docx' => '项目计划书模板 - 演示文档',
    '/template/srs_template.docx' => '需求规格说明书模板 - 演示文档',
    '/template/test_case.xlsx' => '测试用例模板 - 演示文档',
    '/template/weekly_report.docx' => '项目周报模板 - 演示文档',
    '/template/code_review.xlsx' => '代码审查清单 - 演示文档',
    '/template/risk_mgmt.xlsx' => '风险管理表模板 - 演示文档',
    '/template/meeting_notes.docx' => '会议纪要模板 - 演示文档',
    '/template/acceptance.docx' => '验收报告模板 - 演示文档',
    '/template/user_manual.docx' => '用户手册模板 - 演示文档',
    '/template/deployment.docx' => '部署文档模板 - 演示文档',
];

// 3. 生成文件
foreach ($files as $path => $content) {
    $fullPath = $baseDir . $path;
    if (!file_exists($fullPath)) {
        // 对于PDF文件，生成一个简单的PDF头，避免完全无法打开
        if (strpos($path, '.pdf') !== false) {
            $pdfContent = "%PDF-1.4\n1 0 obj\n<<\n/Type /Catalog\n/Pages 2 0 R\n>>\nendobj\n2 0 obj\n<<\n/Type /Pages\n/Kids [3 0 R]\n/Count 1\n>>\nendobj\n3 0 obj\n<<\n/Type /Page\n/Parent 2 0 R\n/MediaBox [0 0 612 792]\n/Resources <<\n/Font <<\n/F1 4 0 R\n>>\n>>\n/Contents 5 0 R\n>>\nendobj\n4 0 obj\n<<\n/Type /Font\n/Subtype /Type1\n/BaseFont /Helvetica\n>>\nendobj\n5 0 obj\n<<\n/Length 44\n>>\nstream\nBT\n/F1 24 Tf\n100 700 Td\n(Demo File: " . basename($path) . ") Tj\nET\nendstream\nendobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000258 00000 n \n0000000345 00000 n \ntrailer\n<<\n/Size 6\n/Root 1 0 R\n>>\nstartxref\n439\n%%EOF";
            file_put_contents($fullPath, $pdfContent);
        } else {
            file_put_contents($fullPath, $content);
        }
        echo "生成文件: $path\n";
    }
}

echo "生成完成！\n";
echo "请确保 /uploads 目录具有写入权限。\n";
