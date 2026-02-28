-- 校企合作课程资源平台数据库初始化
SET NAMES utf8mb4;

-- 用户表
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    real_name VARCHAR(50),
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin','teacher','mentor','student') DEFAULT 'student',
    class_id INT,
    company VARCHAR(100),
    sso_id VARCHAR(100),
    status TINYINT DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sso (sso_id)
);

-- 班级表
CREATE TABLE IF NOT EXISTS classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    grade VARCHAR(20),
    major VARCHAR(50)
);

-- 知识点表
CREATE TABLE IF NOT EXISTS knowledge_points (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    parent_id INT,
    sort_order INT DEFAULT 0
);

-- 资源表
CREATE TABLE IF NOT EXISTS resources (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    type ENUM('courseware','video','document','template') DEFAULT 'document',
    difficulty ENUM('beginner','intermediate','advanced') DEFAULT 'intermediate',
    file_path VARCHAR(500),
    file_size BIGINT DEFAULT 0,
    file_type VARCHAR(50),
    cover_image VARCHAR(500),
    duration INT DEFAULT 0,
    download_role JSON,
    uploader_id INT,
    view_count INT DEFAULT 0,
    download_count INT DEFAULT 0,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_difficulty (difficulty),
    INDEX idx_status (status),
    INDEX idx_created (created_at),
    FULLTEXT INDEX idx_title_desc (title, description)
);

-- 用户收藏表
CREATE TABLE IF NOT EXISTS user_favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    resource_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, resource_id)
);

-- 案例表
CREATE TABLE IF NOT EXISTS cases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    background TEXT,
    company VARCHAR(100),
    cover_image VARCHAR(500),
    total_stages INT DEFAULT 1,
    estimated_time INT DEFAULT 60,
    difficulty ENUM('beginner','intermediate','advanced') DEFAULT 'intermediate',
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 案例阶段表
CREATE TABLE IF NOT EXISTS case_stages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    case_id INT NOT NULL,
    stage_order INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    scenario TEXT,
    flowchart_data TEXT
);

-- 案例决策点表
CREATE TABLE IF NOT EXISTS case_decisions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    stage_id INT NOT NULL,
    question TEXT NOT NULL,
    options JSON,
    correct_option INT DEFAULT 0,
    explanation TEXT,
    feedback JSON,
    sort_order INT DEFAULT 0
);

-- 案例学习进度表
CREATE TABLE IF NOT EXISTS case_progress (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    case_id INT NOT NULL,
    current_stage INT DEFAULT 1,
    completed_stages JSON,
    decision_records JSON,
    score INT DEFAULT 0,
    status ENUM('in_progress','completed') DEFAULT 'in_progress',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    UNIQUE KEY (user_id, case_id)
);

-- 任务表
CREATE TABLE IF NOT EXISTS tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT,
    creator_id INT NOT NULL,
    deadline DATETIME,
    max_score INT DEFAULT 100,
    target_type ENUM('all','class','student') DEFAULT 'all',
    status ENUM('draft','published','closed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 任务目标表（定向发布）
CREATE TABLE IF NOT EXISTS task_targets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    target_type ENUM('class','student') NOT NULL,
    target_id INT NOT NULL,
    INDEX idx_task (task_id),
    INDEX idx_target (target_type, target_id)
);

-- 任务提交表
CREATE TABLE IF NOT EXISTS task_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT,
    attachments JSON,
    score INT,
    feedback TEXT,
    status ENUM('submitted','graded') DEFAULT 'submitted',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    graded_at TIMESTAMP NULL,
    UNIQUE KEY (task_id, user_id)
);

-- 论坛分类表
CREATE TABLE IF NOT EXISTS forum_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
);

-- 论坛帖子表
CREATE TABLE IF NOT EXISTS forum_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT,
    knowledge_id INT,
    view_count INT DEFAULT 0,
    reply_count INT DEFAULT 0,
    is_top TINYINT DEFAULT 0,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_top_created (is_top, created_at)
);

-- 论坛回复表
CREATE TABLE IF NOT EXISTS forum_replies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT,
    parent_id INT DEFAULT 0,
    status ENUM('pending','approved','rejected') DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 通知表
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200),
    content TEXT,
    type VARCHAR(50),
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 资源播放进度表（视频断点续播）
CREATE TABLE IF NOT EXISTS resource_progress (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    resource_id INT NOT NULL,
    progress FLOAT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, resource_id)
);

-- 资源收藏表
CREATE TABLE IF NOT EXISTS resource_favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    resource_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, resource_id)
);

-- 资源知识点关联表
CREATE TABLE IF NOT EXISTS resource_knowledge (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resource_id INT NOT NULL,
    knowledge_id INT NOT NULL,
    UNIQUE KEY (resource_id, knowledge_id)
);

-- 操作日志表
CREATE TABLE IF NOT EXISTS operation_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(50),
    target_type VARCHAR(50),
    description TEXT,
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action)
);

-- =====================================================
-- 初始数据 - 满足Prompt要求的数据量
-- 用户: 1管理员 + 2教师 + 3企业导师 + 120学生 = 126人
-- 班级: 3个班级，每班40名学生
-- 资源: 15课件 + 5视频 + 8文档 + 10模板 = 38个
-- =====================================================

-- 班级数据
INSERT INTO classes (name, grade, major) VALUES
('软件2101班', '2021级', '软件工程'),
('软件2102班', '2021级', '软件工程'),
('计科2101班', '2021级', '计算机科学');

-- 用户数据: 管理员、教师、导师
INSERT INTO users (username, password, real_name, role, company) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin', NULL),
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张明华', 'teacher', NULL),
('teacher2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李秀英', 'teacher', NULL),
('mentor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王建国', 'mentor', '华为技术有限公司'),
('mentor2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '刘志强', 'mentor', '阿里巴巴集团'),
('mentor3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '陈伟', 'mentor', '腾讯科技');

-- 兼容旧账号名
INSERT INTO users (username, password, real_name, role) VALUES
('teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张老师', 'teacher'),
('mentor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李导师', 'mentor'),
('student', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王同学', 'student');

-- 软件2101班学生 (40人, class_id=1)
INSERT INTO users (username, password, real_name, role, class_id) VALUES
('stu_2101_01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '赵一鸣', 'student', 1),
('stu_2101_02', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '钱二明', 'student', 1),
('stu_2101_03', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '孙三阳', 'student', 1),
('stu_2101_04', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李四海', 'student', 1),
('stu_2101_05', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '周五福', 'student', 1),
('stu_2101_06', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '吴六顺', 'student', 1),
('stu_2101_07', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '郑七星', 'student', 1),
('stu_2101_08', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王八达', 'student', 1),
('stu_2101_09', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '冯九龙', 'student', 1),
('stu_2101_10', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '陈十全', 'student', 1),
('stu_2101_11', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '褚文博', 'student', 1),
('stu_2101_12', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '卫思远', 'student', 1),
('stu_2101_13', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '蒋子轩', 'student', 1),
('stu_2101_14', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '沈浩然', 'student', 1),
('stu_2101_15', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '韩宇航', 'student', 1),
('stu_2101_16', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '杨明辉', 'student', 1),
('stu_2101_17', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '朱俊杰', 'student', 1),
('stu_2101_18', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '秦天翔', 'student', 1),
('stu_2101_19', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '尤志豪', 'student', 1),
('stu_2101_20', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '许嘉诚', 'student', 1),
('stu_2101_21', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '何晨曦', 'student', 1),
('stu_2101_22', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '吕博文', 'student', 1),
('stu_2101_23', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '施泽宇', 'student', 1),
('stu_2101_24', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张鹏飞', 'student', 1),
('stu_2101_25', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '孔令辉', 'student', 1),
('stu_2101_26', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '曹文轩', 'student', 1),
('stu_2101_27', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '严子墨', 'student', 1),
('stu_2101_28', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '华晨宇', 'student', 1),
('stu_2101_29', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '金志文', 'student', 1),
('stu_2101_30', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '魏大勋', 'student', 1),
('stu_2101_31', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '陶喆', 'student', 1),
('stu_2101_32', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '姜文涛', 'student', 1),
('stu_2101_33', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '戚薇', 'student', 1),
('stu_2101_34', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '谢霆锋', 'student', 1),
('stu_2101_35', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '邹市明', 'student', 1),
('stu_2101_36', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '喻恩泰', 'student', 1),
('stu_2101_37', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '柏原崇', 'student', 1),
('stu_2101_38', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '水均益', 'student', 1),
('stu_2101_39', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '窦骁', 'student', 1),
('stu_2101_40', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '章子怡', 'student', 1);

-- 软件2102班学生 (40人, class_id=2)
INSERT INTO users (username, password, real_name, role, class_id) VALUES
('stu_2102_01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '林志颖', 'student', 2),
('stu_2102_02', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '罗志祥', 'student', 2),
('stu_2102_03', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '郭富城', 'student', 2),
('stu_2102_04', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '梁朝伟', 'student', 2),
('stu_2102_05', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '汤唯', 'student', 2),
('stu_2102_06', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '范冰冰', 'student', 2),
('stu_2102_07', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '杨幂', 'student', 2),
('stu_2102_08', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '赵丽颖', 'student', 2),
('stu_2102_09', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '刘亦菲', 'student', 2),
('stu_2102_10', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '迪丽热巴', 'student', 2),
('stu_2102_11', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '古力娜扎', 'student', 2),
('stu_2102_12', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '关晓彤', 'student', 2),
('stu_2102_13', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '鹿晗', 'student', 2),
('stu_2102_14', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '吴亦凡', 'student', 2),
('stu_2102_15', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '黄子韬', 'student', 2),
('stu_2102_16', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张艺兴', 'student', 2),
('stu_2102_17', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王俊凯', 'student', 2),
('stu_2102_18', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王源', 'student', 2),
('stu_2102_19', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '易烊千玺', 'student', 2),
('stu_2102_20', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '蔡徐坤', 'student', 2),
('stu_2102_21', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '范丞丞', 'student', 2),
('stu_2102_22', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '朱正廷', 'student', 2),
('stu_2102_23', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '黄明昊', 'student', 2),
('stu_2102_24', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '毕雯珺', 'student', 2),
('stu_2102_25', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '丁泽仁', 'student', 2),
('stu_2102_26', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李权哲', 'student', 2),
('stu_2102_27', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '周彦辰', 'student', 2),
('stu_2102_28', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '陈立农', 'student', 2),
('stu_2102_29', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '尤长靖', 'student', 2),
('stu_2102_30', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '林彦俊', 'student', 2),
('stu_2102_31', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王子异', 'student', 2),
('stu_2102_32', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '小鬼', 'student', 2),
('stu_2102_33', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '孟美岐', 'student', 2),
('stu_2102_34', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '吴宣仪', 'student', 2),
('stu_2102_35', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '杨超越', 'student', 2),
('stu_2102_36', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '段奥娟', 'student', 2),
('stu_2102_37', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '傅菁', 'student', 2),
('stu_2102_38', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '赖美云', 'student', 2),
('stu_2102_39', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '紫宁', 'student', 2),
('stu_2102_40', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李紫婷', 'student', 2);

-- 计科2101班学生 (40人, class_id=3)
INSERT INTO users (username, password, real_name, role, class_id) VALUES
('stu_2103_01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '徐峥', 'student', 3),
('stu_2103_02', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '黄渤', 'student', 3),
('stu_2103_03', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '沈腾', 'student', 3),
('stu_2103_04', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '马丽', 'student', 3),
('stu_2103_05', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '艾伦', 'student', 3),
('stu_2103_06', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '常远', 'student', 3),
('stu_2103_07', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '魏翔', 'student', 3),
('stu_2103_08', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '贾玲', 'student', 3),
('stu_2103_09', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张小斐', 'student', 3),
('stu_2103_10', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '陈赫', 'student', 3),
('stu_2103_11', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '邓超', 'student', 3),
('stu_2103_12', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '孙俪', 'student', 3),
('stu_2103_13', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李晨', 'student', 3),
('stu_2103_14', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '郑恺', 'student', 3),
('stu_2103_15', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王祖蓝', 'student', 3),
('stu_2103_16', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '陈伟霆', 'student', 3),
('stu_2103_17', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '宋茜', 'student', 3),
('stu_2103_18', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '郑爽', 'student', 3),
('stu_2103_19', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '马思纯', 'student', 3),
('stu_2103_20', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '周冬雨', 'student', 3),
('stu_2103_21', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '倪妮', 'student', 3),
('stu_2103_22', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '刘诗诗', 'student', 3),
('stu_2103_23', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '唐嫣', 'student', 3),
('stu_2103_24', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '杨紫', 'student', 3),
('stu_2103_25', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李沁', 'student', 3),
('stu_2103_26', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '白百何', 'student', 3),
('stu_2103_27', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '姚晨', 'student', 3),
('stu_2103_28', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '海清', 'student', 3),
('stu_2103_29', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '袁泉', 'student', 3),
('stu_2103_30', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '秦海璐', 'student', 3),
('stu_2103_31', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '闫妮', 'student', 3),
('stu_2103_32', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '宋佳', 'student', 3),
('stu_2103_33', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '殷桃', 'student', 3),
('stu_2103_34', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '蒋欣', 'student', 3),
('stu_2103_35', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '刘涛', 'student', 3),
('stu_2103_36', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王凯', 'student', 3),
('stu_2103_37', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '靳东', 'student', 3),
('stu_2103_38', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '胡歌', 'student', 3),
('stu_2103_39', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '霍建华', 'student', 3),
('stu_2103_40', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '彭于晏', 'student', 3);

-- 知识点数据
INSERT INTO knowledge_points (name, parent_id, sort_order) VALUES
('需求分析', NULL, 1),
('系统设计', NULL, 2),
('编码实现', NULL, 3),
('测试部署', NULL, 4),
('项目管理', NULL, 5);

-- =====================================================
-- 资源数据: 15课件 + 5视频 + 8文档 + 10模板 = 38个
-- =====================================================

-- 课件资源 (15个)
INSERT INTO resources (title, type, difficulty, description, file_path, file_size, uploader_id) VALUES
('软件工程导论', 'courseware', 'beginner', '软件工程基础概念、发展历程与核心原则', '/uploads/courseware/se_intro.pdf', 2048000, 2),
('需求工程基础', 'courseware', 'beginner', '需求获取、分析、规格说明与验证方法', '/uploads/courseware/requirements_eng.pdf', 1536000, 2),
('UML建模技术', 'courseware', 'intermediate', 'UML图形语言与面向对象建模方法', '/uploads/courseware/uml_modeling.pdf', 3072000, 2),
('数据库设计原理', 'courseware', 'intermediate', '关系数据库设计、范式理论与SQL优化', '/uploads/courseware/database_design.pdf', 2560000, 2),
('软件架构设计', 'courseware', 'advanced', '常见架构模式、微服务与分布式系统设计', '/uploads/courseware/architecture.pdf', 4096000, 2),
('软件测试技术', 'courseware', 'intermediate', '测试方法、测试用例设计与自动化测试', '/uploads/courseware/testing.pdf', 2048000, 2),
('敏捷开发方法', 'courseware', 'intermediate', 'Scrum、Kanban与极限编程实践', '/uploads/courseware/agile.pdf', 1792000, 2),
('软件项目管理', 'courseware', 'intermediate', '项目计划、进度控制与风险管理', '/uploads/courseware/project_mgmt.pdf', 2304000, 2),
('软件质量保证', 'courseware', 'advanced', '质量模型、度量方法与过程改进', '/uploads/courseware/quality.pdf', 1920000, 2),
('软件配置管理', 'courseware', 'intermediate', '版本控制、变更管理与发布管理', '/uploads/courseware/config_mgmt.pdf', 1664000, 2),
('面向对象设计', 'courseware', 'intermediate', 'SOLID原则与设计模式应用', '/uploads/courseware/ood.pdf', 2816000, 2),
('Web开发基础', 'courseware', 'beginner', 'HTML/CSS/JavaScript与前端框架入门', '/uploads/courseware/web_dev.pdf', 3328000, 2),
('后端开发技术', 'courseware', 'intermediate', 'RESTful API设计与后端框架实践', '/uploads/courseware/backend_dev.pdf', 2944000, 2),
('DevOps实践', 'courseware', 'advanced', 'CI/CD流水线与容器化部署', '/uploads/courseware/devops.pdf', 2176000, 2),
('软件安全基础', 'courseware', 'advanced', '安全编码、漏洞防护与安全测试', '/uploads/courseware/security.pdf', 1856000, 2);

-- 视频教程 (5个)
INSERT INTO resources (title, type, difficulty, description, file_path, file_size, duration, uploader_id) VALUES
('需求分析实战教程', 'video', 'intermediate', '从零开始学习需求分析的完整流程与技巧', '/uploads/video/requirements_tutorial.mp4', 524288000, 7200, 2),
('Git版本控制入门', 'video', 'beginner', 'Git基础操作、分支管理与团队协作', '/uploads/video/git_tutorial.mp4', 314572800, 5400, 2),
('敏捷开发Scrum实践', 'video', 'intermediate', 'Scrum框架、Sprint规划与每日站会', '/uploads/video/scrum_practice.mp4', 419430400, 6300, 2),
('软件架构设计案例', 'video', 'advanced', '电商系统架构设计与演进过程详解', '/uploads/video/architecture_case.mp4', 629145600, 9000, 2),
('自动化测试实战', 'video', 'intermediate', 'Selenium与JUnit自动化测试框架应用', '/uploads/video/auto_testing.mp4', 367001600, 5700, 2);

-- 案例文档 (8个)
INSERT INTO resources (title, type, difficulty, description, file_path, file_size, uploader_id) VALUES
('电商系统需求规格说明书', 'document', 'intermediate', '完整的电商平台需求分析文档范例', '/uploads/document/ecommerce_srs.pdf', 1048576, 4),
('医院管理系统设计文档', 'document', 'advanced', '医院信息系统的架构设计与详细设计', '/uploads/document/hospital_design.pdf', 1572864, 4),
('在线教育平台测试报告', 'document', 'intermediate', '在线教育系统的完整测试报告范例', '/uploads/document/edu_test_report.pdf', 786432, 4),
('物流系统数据库设计', 'document', 'intermediate', '物流管理系统的数据库设计文档', '/uploads/document/logistics_db.pdf', 655360, 4),
('社交APP产品需求文档', 'document', 'beginner', '移动社交应用的PRD文档范例', '/uploads/document/social_prd.pdf', 524288, 4),
('企业ERP系统架构方案', 'document', 'advanced', '大型企业ERP系统的技术架构方案', '/uploads/document/erp_architecture.pdf', 1310720, 5),
('智能家居系统接口文档', 'document', 'intermediate', 'IoT智能家居系统的API接口规范', '/uploads/document/smarthome_api.pdf', 458752, 5),
('金融系统安全设计方案', 'document', 'advanced', '金融交易系统的安全架构设计', '/uploads/document/finance_security.pdf', 917504, 5);

-- 工具模板 (10个)
INSERT INTO resources (title, type, difficulty, description, file_path, file_size, uploader_id) VALUES
('项目计划书模板', 'template', 'beginner', '软件项目计划书的标准模板', '/uploads/template/project_plan.docx', 102400, 2),
('需求规格说明书模板', 'template', 'intermediate', 'IEEE标准的SRS文档模板', '/uploads/template/srs_template.docx', 153600, 2),
('测试用例模板', 'template', 'beginner', '功能测试用例编写模板', '/uploads/template/test_case.xlsx', 81920, 2),
('项目周报模板', 'template', 'beginner', '项目进度周报的标准格式', '/uploads/template/weekly_report.docx', 61440, 2),
('代码审查清单', 'template', 'intermediate', 'Code Review检查项清单模板', '/uploads/template/code_review.xlsx', 71680, 2),
('风险管理表模板', 'template', 'intermediate', '项目风险识别与应对计划模板', '/uploads/template/risk_mgmt.xlsx', 92160, 2),
('会议纪要模板', 'template', 'beginner', '项目会议记录的标准模板', '/uploads/template/meeting_notes.docx', 51200, 2),
('验收报告模板', 'template', 'intermediate', '软件项目验收报告模板', '/uploads/template/acceptance.docx', 122880, 2),
('用户手册模板', 'template', 'intermediate', '软件用户操作手册模板', '/uploads/template/user_manual.docx', 143360, 2),
('部署文档模板', 'template', 'advanced', '系统部署与运维文档模板', '/uploads/template/deployment.docx', 133120, 2);

-- 资源与知识点关联
INSERT INTO resource_knowledge (resource_id, knowledge_id) VALUES
-- 课件关联
(1, 1), (1, 2), (2, 1), (3, 2), (4, 2), (5, 2), (6, 4), (7, 5), (8, 5), (9, 4),
(10, 3), (10, 4), (11, 2), (12, 3), (13, 3), (14, 4), (15, 3), (15, 4),
-- 视频关联
(16, 1), (17, 3), (18, 5), (19, 2), (20, 4),
-- 文档关联
(21, 1), (22, 2), (23, 4), (24, 2), (25, 1), (26, 2), (27, 2), (27, 3), (28, 2),
-- 模板关联
(29, 5), (30, 1), (31, 4), (32, 5), (33, 3), (34, 5), (35, 5), (36, 4), (37, 3), (38, 4);

-- =====================================================
-- 案例数据: 3个企业真实项目案例
-- =====================================================

INSERT INTO cases (title, description, background, company, cover_image, total_stages, estimated_time, difficulty) VALUES
('农业信息化管理系统', '某大型农业企业信息化管理系统开发项目', '某大型农业企业希望建设信息化管理系统，实现农产品溯源、库存管理、销售统计等功能。项目预算200万，工期6个月。', '农科信息技术有限公司', 'https://images.unsplash.com/photo-1574943320219-553eb213f72d?w=400&h=300&fit=crop', 5, 120, 'intermediate'),
('小型电商平台开发', '从零开始搭建一个小型电商平台', '创业团队需要快速搭建一个小型电商平台，支持商品展示、购物车、订单管理、支付对接等功能。预算50万，希望3个月上线MVP版本。', '电商科技有限公司', 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&h=300&fit=crop', 4, 90, 'beginner'),
('校园服务APP迭代升级', '对现有校园服务APP进行功能迭代和性能优化', '学校现有校园APP使用体验不佳，学生反馈功能不完善、界面老旧、响应慢。需要进行UI改版、功能优化和性能提升，同时新增课表查询、成绩查询等功能。', '校园信息中心', 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&h=300&fit=crop', 4, 80, 'advanced'),
('智慧医疗预约挂号系统', '为三甲医院开发智慧医疗预约挂号系统', '某三甲医院希望优化患者就医体验，开发一套智慧医疗系统，支持在线预约挂号、智能分诊、排队叫号、检查报告查询等功能。项目预算150万，工期5个月。', '医疗科技有限公司', 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=400&h=300&fit=crop', 4, 100, 'intermediate'),
('物流仓储管理系统', '为物流企业开发智能仓储管理系统', '某物流企业仓库管理混乱，库存数据不准确，出入库效率低。需要开发智能仓储系统，实现库位管理、出入库扫码、库存预警、数据报表等功能。预算80万，工期4个月。', '智慧物流科技公司', 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?w=400&h=300&fit=crop', 4, 90, 'beginner');

-- 案例阶段数据
INSERT INTO case_stages (case_id, stage_order, title, description, scenario, flowchart_data) VALUES
-- 农业信息化项目阶段
(1, 1, '项目启动与需求调研', '了解客户背景，组建项目团队，进行需求调研', '你作为项目经理，刚接到这个农业信息化项目。客户是一家大型农业企业，年产值超过5亿元，希望通过信息化提升管理效率。你需要组建团队并开展需求调研工作。', '{"nodes":[{"id":"start","label":"项目启动"},{"id":"team","label":"组建团队"},{"id":"research","label":"需求调研"},{"id":"next","label":"需求分析"}],"edges":[{"from":"start","to":"team"},{"from":"team","to":"research"},{"from":"research","to":"next"}]}'),
(1, 2, '需求分析与确认', '整理需求文档，与客户确认需求范围', '需求调研完成后，你收集了大量信息。现在需要整理成正式的需求文档，并与客户各部门确认需求的优先级和范围边界。', '{"nodes":[{"id":"start","label":"整理需求"},{"id":"doc","label":"编写SRS"},{"id":"review","label":"需求评审"},{"id":"confirm","label":"客户确认"}],"edges":[{"from":"start","to":"doc"},{"from":"doc","to":"review"},{"from":"review","to":"confirm"}]}'),
(1, 3, '系统设计', '进行系统架构设计和详细设计', '需求确认后，进入系统设计阶段。你需要带领团队完成系统架构设计、数据库设计和接口设计。', '{"nodes":[{"id":"start","label":"架构设计"},{"id":"db","label":"数据库设计"},{"id":"api","label":"接口设计"},{"id":"review","label":"设计评审"}],"edges":[{"from":"start","to":"db"},{"from":"start","to":"api"},{"from":"db","to":"review"},{"from":"api","to":"review"}]}'),
(1, 4, '开发与测试', '组织团队进行编码开发和测试', '设计完成后，进入开发测试阶段。你需要合理分配开发任务，把控代码质量，组织测试工作。', '{"nodes":[{"id":"start","label":"任务分配"},{"id":"dev","label":"编码开发"},{"id":"test","label":"测试验证"},{"id":"fix","label":"缺陷修复"}],"edges":[{"from":"start","to":"dev"},{"from":"dev","to":"test"},{"from":"test","to":"fix"},{"from":"fix","to":"test"}]}'),
(1, 5, '部署与验收', '系统部署上线和客户验收', '开发测试完成，准备部署上线。你需要制定部署方案，组织用户培训，配合客户进行验收测试。', '{"nodes":[{"id":"start","label":"部署准备"},{"id":"deploy","label":"系统部署"},{"id":"train","label":"用户培训"},{"id":"accept","label":"验收测试"}],"edges":[{"from":"start","to":"deploy"},{"from":"deploy","to":"train"},{"from":"train","to":"accept"}]}'),
-- 电商平台项目阶段
(2, 1, '需求分析与规划', '分析电商平台核心需求，制定项目计划', '创业团队找到你，希望快速搭建一个小型电商平台。他们预算有限但时间紧迫，你需要帮助他们梳理核心需求并制定可行的项目计划。', '{"nodes":[{"id":"start","label":"需求收集"},{"id":"analyze","label":"需求分析"},{"id":"plan","label":"项目规划"},{"id":"next","label":"架构设计"}],"edges":[{"from":"start","to":"analyze"},{"from":"analyze","to":"plan"},{"from":"plan","to":"next"}]}'),
(2, 2, '系统架构设计', '设计电商系统技术架构', '需求明确后，你需要设计系统架构。考虑到预算和时间限制，需要在技术选型上做出合理的权衡。', '{"nodes":[{"id":"start","label":"技术选型"},{"id":"arch","label":"架构设计"},{"id":"db","label":"数据库设计"},{"id":"review","label":"方案评审"}],"edges":[{"from":"start","to":"arch"},{"from":"arch","to":"db"},{"from":"db","to":"review"}]}'),
(2, 3, '核心功能开发', '开发商品、购物车、订单等核心模块', '进入开发阶段，需要合理安排开发优先级，确保核心功能按时完成。', '{"nodes":[{"id":"start","label":"商品模块"},{"id":"cart","label":"购物车"},{"id":"order","label":"订单模块"},{"id":"pay","label":"支付对接"}],"edges":[{"from":"start","to":"cart"},{"from":"cart","to":"order"},{"from":"order","to":"pay"}]}'),
(2, 4, '测试与上线', '系统测试和部署上线', '开发完成后，需要进行全面测试并准备上线。你需要制定测试计划和上线方案。', '{"nodes":[{"id":"start","label":"功能测试"},{"id":"perf","label":"性能测试"},{"id":"deploy","label":"部署上线"},{"id":"monitor","label":"运营监控"}],"edges":[{"from":"start","to":"perf"},{"from":"perf","to":"deploy"},{"from":"deploy","to":"monitor"}]}'),
-- 校园APP项目阶段
(3, 1, '现状分析与问题诊断', '分析现有APP问题，收集用户反馈', '学校信息中心反馈现有校园APP体验不佳，你需要深入分析具体问题，收集学生和教职工的使用反馈。', '{"nodes":[{"id":"start","label":"问题收集"},{"id":"analyze","label":"数据分析"},{"id":"user","label":"用户调研"},{"id":"report","label":"诊断报告"}],"edges":[{"from":"start","to":"analyze"},{"from":"start","to":"user"},{"from":"analyze","to":"report"},{"from":"user","to":"report"}]}'),
(3, 2, '改进方案设计', '制定UI和功能改进方案', '根据问题分析结果，设计改进方案。需要平衡用户期望、技术可行性和项目资源。', '{"nodes":[{"id":"start","label":"方案设计"},{"id":"ui","label":"UI改版"},{"id":"func","label":"功能优化"},{"id":"review","label":"方案评审"}],"edges":[{"from":"start","to":"ui"},{"from":"start","to":"func"},{"from":"ui","to":"review"},{"from":"func","to":"review"}]}'),
(3, 3, '迭代开发', '分批次进行功能迭代开发', '按优先级进行迭代开发，每个迭代周期2周，需要合理规划迭代内容。', '{"nodes":[{"id":"start","label":"迭代规划"},{"id":"dev","label":"开发实现"},{"id":"test","label":"迭代测试"},{"id":"review","label":"迭代评审"}],"edges":[{"from":"start","to":"dev"},{"from":"dev","to":"test"},{"from":"test","to":"review"},{"from":"review","to":"start"}]}'),
(3, 4, '灰度发布与全量上线', '小范围测试后全量发布', '采用灰度发布策略，先在部分用户中测试，收集反馈后再全量发布，降低上线风险。', '{"nodes":[{"id":"start","label":"灰度准备"},{"id":"gray","label":"灰度发布"},{"id":"feedback","label":"反馈收集"},{"id":"full","label":"全量发布"}],"edges":[{"from":"start","to":"gray"},{"from":"gray","to":"feedback"},{"from":"feedback","to":"full"}]}'),
-- 智慧医疗项目阶段
(4, 1, '需求调研与业务分析', '深入了解医院业务流程和患者需求', '你作为项目经理接到智慧医疗项目，需要深入了解医院挂号、就诊、检查等业务流程，收集医生、护士、患者各方需求。', '{"nodes":[{"id":"start","label":"项目启动"},{"id":"research","label":"业务调研"},{"id":"analyze","label":"需求分析"},{"id":"doc","label":"需求文档"}],"edges":[{"from":"start","to":"research"},{"from":"research","to":"analyze"},{"from":"analyze","to":"doc"}]}'),
(4, 2, '系统架构与接口设计', '设计系统架构，规划与HIS系统对接', '需要设计高可用的系统架构，同时规划与医院现有HIS系统的数据对接方案。', '{"nodes":[{"id":"start","label":"架构设计"},{"id":"his","label":"HIS对接"},{"id":"api","label":"接口设计"},{"id":"review","label":"方案评审"}],"edges":[{"from":"start","to":"his"},{"from":"start","to":"api"},{"from":"his","to":"review"},{"from":"api","to":"review"}]}'),
(4, 3, '核心功能开发', '开发预约挂号、智能分诊等核心模块', '进入开发阶段，需要完成预约挂号、智能分诊、排队叫号等核心功能的开发。', '{"nodes":[{"id":"start","label":"预约挂号"},{"id":"triage","label":"智能分诊"},{"id":"queue","label":"排队叫号"},{"id":"report","label":"报告查询"}],"edges":[{"from":"start","to":"triage"},{"from":"triage","to":"queue"},{"from":"queue","to":"report"}]}'),
(4, 4, '测试与医院验收', '系统测试和医院验收上线', '完成系统测试，组织医护人员培训，配合医院进行验收测试和正式上线。', '{"nodes":[{"id":"start","label":"系统测试"},{"id":"train","label":"人员培训"},{"id":"pilot","label":"试运行"},{"id":"accept","label":"正式验收"}],"edges":[{"from":"start","to":"train"},{"from":"train","to":"pilot"},{"from":"pilot","to":"accept"}]}'),
-- 物流仓储项目阶段
(5, 1, '现场调研与需求分析', '深入仓库现场了解业务痛点', '你需要深入物流企业仓库现场，了解当前库存管理的问题和痛点，收集一线员工的需求。', '{"nodes":[{"id":"start","label":"现场调研"},{"id":"pain","label":"痛点分析"},{"id":"req","label":"需求整理"},{"id":"plan","label":"方案规划"}],"edges":[{"from":"start","to":"pain"},{"from":"pain","to":"req"},{"from":"req","to":"plan"}]}'),
(5, 2, '系统设计与硬件选型', '设计系统架构，选择扫码设备', '需要设计仓储管理系统架构，同时选择合适的扫码枪、标签打印机等硬件设备。', '{"nodes":[{"id":"start","label":"系统设计"},{"id":"hardware","label":"硬件选型"},{"id":"db","label":"数据库设计"},{"id":"review","label":"方案评审"}],"edges":[{"from":"start","to":"hardware"},{"from":"start","to":"db"},{"from":"hardware","to":"review"},{"from":"db","to":"review"}]}'),
(5, 3, '功能开发与硬件集成', '开发核心功能并集成硬件设备', '开发库位管理、出入库扫码、库存预警等功能，并完成与扫码设备的集成。', '{"nodes":[{"id":"start","label":"库位管理"},{"id":"scan","label":"扫码出入库"},{"id":"alert","label":"库存预警"},{"id":"report","label":"数据报表"}],"edges":[{"from":"start","to":"scan"},{"from":"scan","to":"alert"},{"from":"alert","to":"report"}]}'),
(5, 4, '部署培训与上线', '系统部署、员工培训和正式上线', '完成系统部署，对仓库员工进行操作培训，确保系统顺利上线运行。', '{"nodes":[{"id":"start","label":"系统部署"},{"id":"train","label":"员工培训"},{"id":"pilot","label":"试运行"},{"id":"online","label":"正式上线"}],"edges":[{"from":"start","to":"train"},{"from":"train","to":"pilot"},{"from":"pilot","to":"online"}]}');

-- 案例决策点数据（每个阶段2-3个决策点）
INSERT INTO case_decisions (stage_id, question, options, correct_option, explanation, feedback, sort_order) VALUES
-- 农业项目-阶段1决策
(1, '项目启动会议上，客户提出希望尽快看到系统原型。作为项目经理，你应该如何回应？', '["承诺一周内提供原型","说明需要先完成需求调研再制作原型","直接拒绝，表示流程不允许","让开发人员加班赶制原型"]', 1, '正确做法是向客户说明项目流程，需求调研是原型设计的基础，盲目承诺会导致后续问题。', '["过早承诺可能导致需求理解偏差，原型返工","正确！先完成调研再制作原型是专业做法","直接拒绝会影响客户关系，应该解释原因","盲目加班不能解决根本问题，还会影响团队士气"]', 0),
(1, '需求调研时，发现客户内部对系统功能存在分歧。你应该如何处理？', '["按照出资方意见执行","组织各方召开需求协调会议","把所有意见都纳入需求","等他们内部统一后再继续"]', 1, '组织协调会议，让各方充分表达意见，引导达成共识是项目经理的重要职责。', '["可能忽略实际使用者的需求，导致系统不实用","正确！协调各方意见是PM的重要职责","会导致需求膨胀，项目失控","被动等待会延误项目进度"]', 1),
(1, '调研中发现客户的一个核心需求技术实现难度很大，你会怎么做？', '["直接告诉客户无法实现","评估替代方案并与客户沟通","默默接受，后面再想办法","建议客户找其他供应商"]', 1, '应该评估技术可行性和替代方案，与客户坦诚沟通，共同寻找解决方案。', '["过于武断，应该先评估替代方案","正确！评估替代方案并沟通是专业做法","隐瞒问题会导致后期更大的麻烦","不负责任的做法"]', 2),
-- 农业项目-阶段2决策
(2, '需求评审会上，开发团队对某个功能的工作量估算与客户期望差距很大，你会怎么处理？', '["坚持开发团队的估算","按客户期望调整估算","组织详细的工作量分解讨论","让客户和开发直接沟通"]', 2, '应该组织详细的工作量分解，让各方理解估算依据，达成共识。', '["可能导致客户不满","没有依据的调整会给项目埋下隐患","正确！详细分解有助于达成共识","缺乏协调可能导致冲突"]', 0),
(2, '客户在需求确认后又提出了新的需求，你应该如何处理？', '["直接拒绝，需求已经冻结","评估影响后走变更流程","默默接受，反正都是需求","让客户等下一期再做"]', 1, '应该评估新需求对项目的影响，通过正式的变更流程来处理。', '["过于僵化，不利于客户关系","正确！变更管理是项目管理的重要环节","没有变更控制会导致项目失控","可能错过重要的业务需求"]', 1),
-- 农业项目-阶段3决策
(3, '系统设计时，团队对技术选型产生分歧，一方主张用成熟稳定的技术，另一方想用新技术，你怎么决策？', '["选择成熟技术，降低风险","选择新技术，提升竞争力","根据项目特点和团队能力综合评估","让团队投票决定"]', 2, '技术选型应该综合考虑项目需求、团队能力、维护成本等因素，不能简单地选新或选旧。', '["可能错过更好的解决方案","新技术风险较高，需要评估","正确！综合评估是科学的决策方法","投票不一定能做出最优决策"]', 0),
(3, '设计评审时发现数据库设计存在性能隐患，但修改会影响进度，你会怎么做？', '["忽略问题，先赶进度","立即修改，进度可以调整","记录问题，后期优化","让DBA自己决定"]', 1, '数据库设计问题应该尽早解决，后期修改成本会更高。', '["技术债务会在后期爆发","正确！设计阶段修改成本最低","后期优化可能需要重构","推卸责任的做法"]', 1),
-- 农业项目-阶段4决策
(4, '开发过程中，一个核心开发人员提出离职，你会怎么处理？', '["立即招聘替代人员","与其沟通挽留，同时做好知识转移","让其他人员分担工作","向客户申请延期"]', 1, '应该先尝试挽留，同时做好知识转移和备份方案，确保项目不受太大影响。', '["招聘需要时间，可能来不及","正确！挽留和知识转移并行是最佳策略","可能导致其他人员过载","不到万不得已不应该延期"]', 0),
(4, '测试发现一个严重Bug，但修复需要较长时间，而客户催着上线，你会怎么决策？', '["带Bug上线，后面再修","延期上线，先修复Bug","与客户沟通，评估Bug影响后决定","让测试人员降低Bug级别"]', 2, '应该与客户坦诚沟通Bug的影响，共同决定是否可以带Bug上线或需要延期。', '["严重Bug可能导致生产事故","可能影响客户业务计划","正确！与客户共同决策是负责任的做法","弄虚作假是职业道德问题"]', 1),
-- 农业项目-阶段5决策
(5, '验收测试时客户发现了一些与需求文档不一致的地方，你会怎么处理？', '["坚持按需求文档执行","全部按客户意见修改","逐项分析，区分需求理解偏差和变更","让开发和客户直接沟通"]', 2, '应该逐项分析问题原因，区分是需求理解偏差还是新的变更需求，分别处理。', '["可能确实存在理解偏差","全部修改可能超出项目范围","正确！分类处理是专业的做法","缺乏协调可能导致冲突"]', 0),
(5, '系统上线后出现了性能问题，客户非常不满，你会怎么处理？', '["解释这是正常现象","立即组织团队排查优化","推卸给运维团队","建议客户升级硬件"]', 1, '应该立即响应，组织团队排查问题原因并优化，同时与客户保持沟通。', '["推卸责任会失去客户信任","正确！快速响应和解决问题是关键","推卸责任的做法","可能不是硬件问题"]', 1);

-- 电商项目决策点
INSERT INTO case_decisions (stage_id, question, options, correct_option, explanation, feedback, sort_order) VALUES
(6, '客户希望两周内上线，但你评估至少需要一个月。如何处理？', '["答应客户要求，加班赶工","分析核心功能，建议分期上线","直接拒绝，坚持一个月工期","让客户自己找其他团队"]', 1, '分期上线是平衡客户期望和项目质量的好方法，先上线MVP版本。', '["盲目赶工会影响质量","正确！MVP方式分期上线是好策略","态度过于强硬","不负责任的做法"]', 0),
(6, '客户预算有限，但需求很多，你会怎么建议？', '["全部接受，想办法压缩成本","帮助客户梳理需求优先级，分期实现","拒绝项目","降低开发质量来节省成本"]', 1, '应该帮助客户梳理需求优先级，核心功能先做，其他功能分期实现。', '["可能导致项目亏损","正确！需求优先级排序是专业建议","可能错过好项目","质量问题会带来更大损失"]', 1),
(7, '技术选型时，是选择团队熟悉的技术还是更适合项目的新技术？', '["选择团队熟悉的技术","选择更适合的新技术","评估学习成本和项目收益后决定","让团队自己选择"]', 2, '应该综合评估学习成本、项目周期、长期维护等因素后做出决定。', '["可能不是最优方案","学习成本可能影响进度","正确！综合评估是科学方法","缺乏引导的选择可能有偏差"]', 0),
(8, '开发过程中发现第三方支付接口对接比预期复杂，你会怎么处理？', '["放弃支付功能","投入更多资源攻克","评估影响，与客户沟通调整方案","换一个支付渠道"]', 2, '应该评估对项目的影响，与客户沟通可能的解决方案和时间调整。', '["支付是核心功能，不能放弃","可能影响其他功能进度","正确！沟通和调整是专业做法","需要评估新渠道的可行性"]', 0),
(9, '上线前压力测试发现系统在高并发下性能不达标，你会怎么决策？', '["先上线，后面再优化","延期上线，优化后再发布","与客户沟通，评估业务量后决定","降低性能指标要求"]', 2, '应该与客户沟通实际业务量预期，评估是否需要立即优化或可以后续迭代。', '["可能导致上线后崩溃","可能影响客户业务计划","正确！基于实际情况决策","降低标准不是解决问题"]', 0);

-- 校园APP项目决策点
INSERT INTO case_decisions (stage_id, question, options, correct_option, explanation, feedback, sort_order) VALUES
(10, '用户调研时，学生和教职工的需求存在冲突，你会怎么处理？', '["优先满足学生需求","优先满足教职工需求","分析核心用户群体，平衡各方需求","让学校领导决定"]', 2, '应该分析各用户群体的核心需求，寻找平衡点，必要时分角色提供不同功能。', '["可能忽略教职工的合理需求","可能忽略主要用户群体","正确！平衡各方需求是专业做法","推卸决策责任"]', 0),
(10, '分析发现APP性能问题主要是后端接口响应慢，但后端不在本次改造范围，你会怎么处理？', '["只做前端优化，忽略后端问题","要求扩大项目范围包含后端","与相关方沟通，推动后端优化","向用户解释是后端问题"]', 2, '应该与相关方沟通，推动后端优化，或者在前端做一些缓存等优化措施。', '["治标不治本","可能超出预算和资源","正确！跨团队协调是必要的","推卸责任不解决问题"]', 1),
(11, 'UI改版方案有两个，一个改动大但效果好，一个改动小但风险低，你会怎么选择？', '["选择改动大的方案","选择改动小的方案","评估用户接受度和实施风险后决定","让设计师决定"]', 2, '应该综合评估用户接受度、实施风险、维护成本等因素后做出决定。', '["风险较高","可能达不到预期效果","正确！综合评估是科学方法","设计师可能缺乏全局视角"]', 0),
(12, '迭代开发中，某个功能开发进度落后，可能影响迭代目标，你会怎么处理？', '["加班赶工","调整迭代范围，将该功能移到下一迭代","增加人手","降低功能质量要求"]', 1, '敏捷开发中，应该保持迭代节奏，将未完成的功能移到下一迭代。', '["可能影响团队士气和质量","正确！保持迭代节奏是敏捷原则","新人需要熟悉时间","质量不能妥协"]', 0),
(13, '灰度发布期间收到用户负面反馈，你会怎么处理？', '["忽略少数用户意见","立即回滚","分析反馈，评估是否需要调整后再决定","扩大灰度范围收集更多反馈"]', 2, '应该认真分析用户反馈，评估问题严重程度，决定是修复后继续还是回滚。', '["可能错过重要问题","可能过度反应","正确！基于分析做决策","可能扩大问题影响"]', 0),
(13, '全量发布后，发现一个影响部分用户的Bug，你会怎么处理？', '["立即回滚到旧版本","紧急修复后发布补丁","先观察，看问题是否严重","通知用户等待修复"]', 1, '应该评估Bug影响范围，如果影响不大可以紧急修复发布补丁，避免回滚带来的其他问题。', '["回滚可能带来其他问题","正确！快速修复是常见做法","可能导致更多用户受影响","用户体验不好"]', 1);

-- 智慧医疗项目决策点
INSERT INTO case_decisions (stage_id, question, options, correct_option, explanation, feedback, sort_order) VALUES
(14, '调研时发现医院各科室对系统需求差异很大，你会怎么处理？', '["按照信息科意见统一执行","分别满足各科室需求","组织各科室代表开会协调，找出共性需求","让院长决定"]', 2, '应该组织各方协调，找出共性需求和个性化需求，制定合理的实现方案。', '["可能忽略实际使用者需求","会导致系统过于复杂","正确！协调各方是PM职责","推卸决策责任"]', 0),
(14, '患者反馈希望能在线查看检查报告，但涉及隐私安全问题，你会怎么处理？', '["不做这个功能","直接开放查看","设计身份验证和授权机制后实现","让医院法务决定"]', 2, '应该设计完善的身份验证和授权机制，在保障隐私安全的前提下实现功能。', '["忽略用户核心需求","存在隐私泄露风险","正确！安全机制是必要的","技术问题应该技术解决"]', 1),
(15, '与HIS系统对接时发现接口文档不完整，你会怎么处理？', '["放弃对接","自己猜测接口逻辑","与HIS厂商沟通，要求补充文档","让开发人员直接看代码"]', 2, '应该与HIS厂商沟通，要求提供完整的接口文档和技术支持。', '["对接是核心需求","可能导致对接失败","正确！沟通获取支持是专业做法","效率低且风险高"]', 0),
(16, '智能分诊算法准确率达不到预期，你会怎么处理？', '["降低准确率要求","延期上线继续优化","与医院沟通，先上线人工辅助模式","换一个算法"]', 2, '应该与医院沟通，可以先上线人工辅助模式，同时持续优化算法。', '["可能影响患者体验","可能影响项目进度","正确！渐进式上线是务实做法","需要评估新算法可行性"]', 0),
(17, '试运行期间医护人员反馈系统操作复杂，你会怎么处理？', '["让医护人员多培训","简化操作流程","收集具体反馈，针对性优化","告诉他们习惯就好"]', 2, '应该收集具体的操作痛点，针对性地优化界面和流程。', '["治标不治本","可能影响功能完整性","正确！基于反馈优化是正确做法","忽视用户体验"]', 0);

-- 物流仓储项目决策点
INSERT INTO case_decisions (stage_id, question, options, correct_option, explanation, feedback, sort_order) VALUES
(18, '现场调研发现仓库员工文化程度不高，对信息化有抵触情绪，你会怎么处理？', '["忽略他们的意见","设计更简单易用的界面","强制推行系统","让管理层施压"]', 1, '应该充分考虑用户特点，设计简单易用的界面，降低使用门槛。', '["可能导致系统推行失败","正确！用户友好是关键","可能引起员工反感","不利于长期使用"]', 0),
(18, '发现现有库存数据混乱，与实际不符，你会怎么处理？', '["直接用现有数据","要求先盘点再上系统","系统上线后再逐步修正","这不是我们的责任"]', 1, '应该建议客户先进行库存盘点，确保基础数据准确，否则系统上线后问题更大。', '["垃圾进垃圾出","正确！数据准确是系统运行基础","会导致长期数据混乱","推卸责任的做法"]', 1),
(19, '硬件选型时，便宜的设备能满足基本需求，贵的设备性能更好，你会怎么建议？', '["选最便宜的","选最贵的","根据实际业务量和预算综合评估","让客户自己选"]', 2, '应该根据实际业务量、使用频率、预算等因素综合评估，选择性价比最优的方案。', '["可能影响使用体验","可能超出预算","正确！综合评估是专业建议","缺乏专业指导"]', 0),
(20, '开发过程中发现扫码枪与系统兼容性有问题，你会怎么处理？', '["换一款扫码枪","修改系统适配","与设备厂商沟通解决兼容问题","告诉客户是设备问题"]', 2, '应该先与设备厂商沟通，了解兼容性问题的原因和解决方案。', '["可能增加成本","可能影响其他功能","正确！沟通解决是专业做法","推卸责任"]', 0),
(21, '上线培训时发现员工学习能力差，培训效果不好，你会怎么处理？', '["多培训几次","简化操作手册，制作视频教程","让他们自己摸索","建议客户换员工"]', 1, '应该根据用户特点，制作简单易懂的操作手册和视频教程，降低学习难度。', '["可能还是学不会","正确！多种形式的培训材料更有效","不负责任","不现实的建议"]', 0),
(21, '系统上线后库存准确率提升明显，客户希望增加更多功能，你会怎么处理？', '["免费帮他们做","评估工作量后报价","直接拒绝","让他们找其他公司"]', 1, '应该评估新需求的工作量，与客户沟通后续合作方案和报价。', '["会影响公司利益","正确！评估报价是专业做法","可能失去后续合作机会","不利于客户关系"]', 1);

-- =====================================================
-- 任务数据
-- =====================================================

INSERT INTO tasks (title, content, creator_id, deadline, max_score, target_type, status) VALUES
('需求分析报告', '请根据所学知识，选择一个实际场景（如图书管理系统、学生选课系统等），完成一份完整的软件需求分析报告。要求包含：功能需求、非功能需求、用例图、用例描述等。', 2, DATE_ADD(NOW(), INTERVAL 7 DAY), 100, 'all', 'published'),
('系统设计文档', '基于需求分析报告，完成系统架构设计和数据库设计文档。要求包含：系统架构图、模块划分、数据库ER图、表结构设计等。', 2, DATE_ADD(NOW(), INTERVAL 14 DAY), 100, 'all', 'published'),
('编码规范学习心得', '阅读《代码整洁之道》或《重构》相关章节，撰写一篇编码规范学习心得，不少于1000字。', 2, DATE_ADD(NOW(), INTERVAL 10 DAY), 80, 'class', 'published'),
('Git实践作业', '完成Git基础操作练习，包括：创建仓库、分支管理、合并冲突解决、Pull Request流程。提交操作截图和心得体会。', 3, DATE_ADD(NOW(), INTERVAL 5 DAY), 60, 'class', 'published'),
('案例分析报告', '选择平台上的一个企业案例，完成案例学习后撰写分析报告，总结项目管理中的关键决策点和经验教训。', 4, DATE_ADD(NOW(), INTERVAL 21 DAY), 100, 'all', 'published'),
('小组项目提案', '3-5人组队，选择一个实际问题场景，完成项目提案书。要求包含：问题描述、解决方案、技术选型、分工计划、里程碑等。', 2, DATE_ADD(NOW(), INTERVAL 28 DAY), 150, 'all', 'published');

-- 任务目标（定向发布）
INSERT INTO task_targets (task_id, target_type, target_id) VALUES
(3, 'class', 1),
(3, 'class', 2),
(4, 'class', 1),
(4, 'class', 3);

-- =====================================================
-- 论坛数据
-- =====================================================

INSERT INTO forum_categories (name, description, icon, sort_order) VALUES
('需求分析', '需求获取、分析、建模相关讨论', 'fa-search', 1),
('系统设计', '架构设计、详细设计相关讨论', 'fa-sitemap', 2),
('编码实现', '编程技术、代码规范相关讨论', 'fa-code', 3),
('测试运维', '软件测试、部署运维相关讨论', 'fa-bug', 4),
('项目管理', '项目管理方法、工具相关讨论', 'fa-tasks', 5),
('求助答疑', '学习问题求助、答疑解惑', 'fa-question-circle', 6);

-- 论坛帖子
INSERT INTO forum_posts (category_id, user_id, title, content, view_count, reply_count, is_top, status) VALUES
(1, 10, '如何进行有效的需求调研？', '请问各位老师，在进行需求调研时有哪些有效的方法和技巧？我在做课程作业时感觉收集到的需求总是不够全面。', 156, 5, 0, 'approved'),
(2, 11, 'MVC架构和三层架构的区别？', '这两种架构模式有什么区别，在实际项目中如何选择？课件上讲的不太清楚，希望老师能详细解释一下。', 203, 4, 0, 'approved'),
(3, 12, 'Java和Python选哪个好？', '作为初学者，想问一下Java和Python应该先学哪个？两种语言各有什么优势？', 312, 8, 0, 'approved'),
(1, 2, '【置顶】需求分析作业要求说明', '本周需求分析作业的详细要求和评分标准，请同学们仔细阅读。作业截止时间为下周五。', 520, 2, 1, 'approved'),
(5, 13, '敏捷开发和瀑布模型怎么选？', '在实际项目中，敏捷开发和瀑布模型应该如何选择？有没有什么判断标准？', 178, 6, 0, 'approved'),
(6, 14, '求助：Git合并冲突怎么解决？', '在做Git作业时遇到了合并冲突，不知道怎么解决，求大神指导！', 245, 7, 0, 'approved'),
(2, 15, '微服务架构的优缺点讨论', '最近在学习微服务架构，想和大家讨论一下微服务的优缺点，以及什么情况下适合使用微服务。', 189, 5, 0, 'approved'),
(4, 16, '自动化测试工具推荐', '想了解一下目前主流的自动化测试工具有哪些，各有什么特点？', 134, 4, 0, 'approved'),
(3, 17, '代码重构的最佳实践', '在重构遗留代码时，有哪些需要注意的点？如何保证重构不引入新的Bug？', 167, 3, 0, 'approved'),
(6, 18, '数据库设计范式问题求助', '在做数据库设计作业时，对于第三范式的理解有些困惑，求老师解答。', 98, 2, 0, 'approved'),
(5, 4, '【企业分享】项目管理实战经验', '作为企业导师，分享一些在实际项目管理中的经验和教训，希望对同学们有所帮助。', 356, 12, 1, 'approved'),
(1, 19, '用例图绘制工具推荐', '想问一下大家都用什么工具画用例图？有没有免费好用的推荐？', 145, 5, 0, 'approved');

-- 论坛回复
INSERT INTO forum_replies (post_id, user_id, content, status) VALUES
(1, 2, '需求调研可以采用访谈、问卷、观察等方法，关键是要深入了解用户的实际工作流程。建议先列出调研提纲，有针对性地收集信息。', 'approved'),
(1, 4, '从企业角度来说，建议多与一线操作人员沟通，他们最了解实际需求。另外，竞品分析也是很好的需求来源。', 'approved'),
(1, 20, '我觉得可以先做用户画像，明确目标用户群体，然后针对性地设计调研方案。', 'approved'),
(1, 21, '老师讲的方法很实用，我在作业中试了访谈法，效果不错。', 'approved'),
(1, 2, '补充一点，需求调研时要注意区分用户说的"想要"和真正"需要"的，有时候用户自己也不清楚真正的需求。', 'approved'),
(2, 2, 'MVC是一种设计模式，关注的是表现层的分离；三层架构是一种架构模式，关注的是整个系统的分层。两者可以结合使用。', 'approved'),
(2, 5, '简单来说，MVC主要用于Web应用的前端架构，三层架构用于整个系统的后端架构。在实际项目中经常一起使用。', 'approved'),
(2, 22, '感谢老师的解答，现在清楚多了！', 'approved'),
(2, 23, '我也有同样的困惑，这个解释很清晰。', 'approved'),
(3, 3, 'Java和Python各有优势。Java适合大型企业级应用，就业面广；Python语法简洁，适合数据分析和AI领域。建议根据职业规划选择。', 'approved'),
(3, 24, '我觉得可以两个都学，先学Python入门，再学Java深入。', 'approved'),
(3, 25, '同意楼上，Python入门简单，Java更系统。', 'approved'),
(3, 2, '从课程角度，建议先掌握一门语言的核心概念，再学第二门会容易很多。语言只是工具，编程思想是通用的。', 'approved'),
(5, 2, '选择开发模型要考虑项目特点：需求明确、变化少的项目适合瀑布；需求不确定、需要快速迭代的适合敏捷。', 'approved'),
(5, 4, '补充一点，团队规模和客户配合度也是重要因素。小团队、客户能深度参与的项目更适合敏捷。', 'approved'),
(6, 3, 'Git冲突解决步骤：1.打开冲突文件，找到冲突标记；2.手动编辑保留需要的代码；3.删除冲突标记；4.重新add和commit。', 'approved'),
(6, 26, '推荐使用VS Code的Git插件，可以可视化地解决冲突，比命令行方便。', 'approved'),
(6, 27, '我也遇到过这个问题，按照楼上的方法解决了，感谢！', 'approved'),
(11, 28, '王导师的分享太实用了，学到很多！', 'approved'),
(11, 29, '希望能多分享一些企业实战案例。', 'approved'),
(11, 2, '感谢王导师的分享，这些经验对同学们很有价值。', 'approved');

-- =====================================================
-- 模拟一些学习进度和提交数据
-- =====================================================

-- 部分学生的案例学习进度
INSERT INTO case_progress (user_id, case_id, current_stage, completed_stages, decision_records, score, status) VALUES
(10, 1, 3, '[1,2]', '{"1":[1,1,1],"2":[2,1]}', 85, 'in_progress'),
(11, 1, 2, '[1]', '{"1":[1,1,0]}', 60, 'in_progress'),
(12, 2, 4, '[1,2,3]', '{"6":[1,1],"7":[2],"8":[2]}', 90, 'in_progress'),
(13, 1, 5, '[1,2,3,4]', '{"1":[1,1,1],"2":[2,1],"3":[2,1],"4":[1,1]}', 95, 'in_progress'),
(14, 3, 2, '[1]', '{"10":[2,2]}', 70, 'in_progress'),
(15, 2, 3, '[1,2]', '{"6":[1,0],"7":[2]}', 75, 'in_progress');

-- 部分学生的任务提交
INSERT INTO task_submissions (task_id, user_id, content, score, feedback, status, graded_at) VALUES
(1, 10, '已完成需求分析报告，包含功能需求、非功能需求、用例图等内容。', 88, '报告结构完整，用例描述清晰，建议补充更多非功能需求的量化指标。', 'graded', NOW()),
(1, 11, '提交需求分析报告，选择的是图书管理系统。', 75, '基本完成要求，但用例图不够规范，需要改进。', 'graded', NOW()),
(1, 12, '需求分析报告已完成，请老师批阅。', 92, '优秀！需求分析全面，用例描述详细，格式规范。', 'graded', NOW()),
(2, 10, '系统设计文档已完成，包含架构图和数据库设计。', NULL, NULL, 'submitted', NULL),
(2, 13, '提交系统设计文档。', NULL, NULL, 'submitted', NULL),
(4, 14, 'Git实践作业完成，附操作截图。', 85, '操作正确，心得体会写得不错。', 'graded', NOW()),
(4, 15, 'Git作业提交。', 78, '基本操作掌握了，但分支管理部分还需加强。', 'graded', NOW());

-- 部分学生的资源收藏
INSERT INTO resource_favorites (user_id, resource_id) VALUES
(10, 1), (10, 2), (10, 16),
(11, 1), (11, 3), (11, 17),
(12, 5), (12, 19), (12, 30),
(13, 2), (13, 16), (13, 21),
(14, 6), (14, 20), (14, 31);

-- 部分学生的视频播放进度
INSERT INTO resource_progress (user_id, resource_id, progress) VALUES
(10, 16, 0.75),
(10, 17, 0.30),
(11, 16, 0.50),
(12, 18, 0.90),
(13, 19, 0.60),
(14, 20, 0.45);

-- 一些通知数据
INSERT INTO notifications (user_id, title, content, type, is_read) VALUES
(10, '作业已批阅', '您提交的"需求分析报告"已批阅，得分88分。', 'task', 1),
(11, '作业已批阅', '您提交的"需求分析报告"已批阅，得分75分。', 'task', 0),
(12, '作业已批阅', '您提交的"需求分析报告"已批阅，得分92分。', 'task', 1),
(10, '新任务发布', '教师发布了新任务"系统设计文档"，请及时完成。', 'task', 1),
(11, '新任务发布', '教师发布了新任务"系统设计文档"，请及时完成。', 'task', 0),
(14, '帖子已通过审核', '您发布的帖子"求助：Git合并冲突怎么解决？"已通过审核。', 'forum', 1);
