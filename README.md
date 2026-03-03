# 校企合作课程资源平台

## How to Run

### 方式一：Docker 部署（推荐开发环境）

```bash
# 启动所有服务
docker-compose up --build -d

# 查看日志
docker-compose logs -f

# 停止并清理（重置数据库）
docker-compose down -v && docker-compose up --build -d
```

### 方式二：宝塔面板直接部署（生产环境）

#### 1. 环境要求
- PHP 7.4+ (Docker镜像使用PHP 8.2)（需启用 pdo_mysql、curl 扩展）
- MySQL 5.7+
- Apache/Nginx

#### 2. 数据库配置
```bash
# 登录 MySQL
mysql -u root -p

# 创建数据库
CREATE DATABASE course_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 导入初始数据
mysql -u root -p course_platform < backend/database/init.sql
```

#### 3. 后端配置
```bash
# 复制后端文件到网站目录
cp -r backend/* /www/wwwroot/your-domain/

# 创建必要目录并设置权限（关键！）
mkdir -p /www/wwwroot/your-domain/uploads
mkdir -p /www/wwwroot/your-domain/cache/ratelimit
chown -R www:www /www/wwwroot/your-domain/uploads
chown -R www:www /www/wwwroot/your-domain/cache
chmod -R 755 /www/wwwroot/your-domain/uploads
chmod -R 755 /www/wwwroot/your-domain/cache
```

> ⚠️ **重要**：必须确保 `www` 用户对 `uploads` 和 `cache` 目录有写入权限，否则上传和限流功能会报错。

修改 `config/database.php` 中的数据库连接信息。

#### 4. Nginx 伪静态配置（关键！）

在宝塔面板网站设置 → 伪静态中添加以下规则：

```nginx
location /api {
    try_files $uri $uri/ /api/index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/tmp/php-cgi-74.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

> 如果使用 Apache，项目已包含 `.htaccess` 文件，确保启用 `mod_rewrite` 模块即可。

#### 5. 环境变量配置（安全）
在宝塔面板 PHP 配置或 `.htaccess` 中设置：
```apache
SetEnv JWT_SECRET_KEY "your-secure-random-key-here"
SetEnv DB_HOST "localhost"
SetEnv DB_DATABASE "course_platform"
SetEnv DB_USERNAME "your_db_user"
SetEnv DB_PASSWORD "your_db_password"

# SSO配置（可选）
SetEnv SSO_ENABLED "false"
SetEnv SSO_TYPE "cas"
SetEnv SSO_SERVER_URL "https://sso.your-school.edu"
```

#### 6. 前端部署

前端 API 地址已实现自适应：
- 本地开发（localhost）：自动使用 `/api`
- 生产环境：自动使用 `当前域名/api`

> 💡 **无需手动修改**：前端会自动检测当前域名，只有在跨域部署（前后端不同域名）时才需要手动修改 `js/api.js` 中的 `API_BASE`。

前端为纯静态文件，可直接部署到宝塔面板的静态网站或 CDN。

#### 7. 配置定时任务
```bash
# 每日凌晨2点备份数据库
0 2 * * * /www/wwwroot/your-domain/scripts/backup.sh >> /var/log/backup.log 2>&1

# 每小时清理限流缓存
0 * * * * php -r "require '/www/wwwroot/your-domain/api/helpers/RateLimiter.php'; RateLimiter::cleanup();"
```

## Services

| 服务 | Docker 地址 | 说明 |
|------|-------------|------|
| 用户前端 | http://localhost:8081 | 学生/教师/导师使用 |
| 管理后台 | http://localhost:8082 | 管理员/教师使用 |
| 后端 API | http://localhost:8100 | RESTful API |
| MySQL | localhost:3307 | 数据库 |

## 测试账号

> ⚠️ 生产环境部署后请立即修改所有默认密码！

**所有账号的默认密码均为：`password`**

### 管理员账号

| 用户名 | 密码 | 角色 | 说明 |
|--------|------|------|------|
| admin | password | 管理员 | 系统管理，可访问管理后台 |

### 教师账号

| 用户名 | 密码 | 姓名 | 说明 |
|--------|------|------|------|
| teacher | password | 张老师 | 兼容旧账号 |
| teacher1 | password | 张明华 | 授课教师 |
| teacher2 | password | 李秀英 | 授课教师 |

### 企业导师账号

| 用户名 | 密码 | 姓名 | 所属企业 |
|--------|------|------|----------|
| mentor | password | 李导师 | 兼容旧账号 |
| mentor1 | password | 王建国 | 华为技术有限公司 |
| mentor2 | password | 刘志强 | 阿里巴巴集团 |
| mentor3 | password | 陈伟 | 腾讯科技 |

### 学生账号

| 用户名 | 密码 | 班级 | 说明 |
|--------|------|------|------|
| student | password | - | 兼容旧账号（王同学） |
| stu_2101_01 ~ stu_2101_40 | password | 软件2101班 | 40名学生 |
| stu_2102_01 ~ stu_2102_40 | password | 软件2102班 | 40名学生 |
| stu_2103_01 ~ stu_2103_40 | password | 计科2101班 | 40名学生 |

### 初始数据量

| 数据类型 | 数量 | 说明 |
|----------|------|------|
| 班级 | 3个 | 软件2101班、软件2102班、计科2101班 |
| 学生 | 120人 | 每班40人 |
| 教师 | 2人 | 张明华、李秀英 |
| 企业导师 | 3人 | 来自华为、阿里、腾讯 |
| 课件资源 | 15套 | 软件工程全流程课件 |
| 视频教程 | 5部 | 需求分析、Git、敏捷开发等 |
| 案例文档 | 8份 | 电商、医院、教育等系统文档 |
| 工具模板 | 10个 | 项目计划、SRS、测试用例等模板 |
| 企业案例 | 3个 | 农业信息化、电商平台、校园APP |
| 决策点 | 22个 | 覆盖所有案例阶段 |

### 资源与下载说明

**本仓库不包含实际的课件、视频、文档等资源文件。** 数据库中仅保存资源的元数据（标题、类型、知识点、难度等），资源中心页面的列表、筛选、预览、收藏、下载计数等功能均可正常使用。

- **下载行为**：点击「下载」时为**虚拟下载**——会返回占位文件或仅更新下载计数，不会提供真实课程文件。若需真实文件，可在部署后通过管理后台上传，或运行 `backend/scripts/create_dummy_files.py` 根据 `init.sql` 中的路径批量生成占位文件供演示使用。
- **在线预览**：PDF/文档类资源在预览弹窗中展示文件信息卡片；若存在对应实体文件，视频可在线播放、PDF 可内嵌预览。

## 题目内容

### 项目目标

1. **统一课程资源中心** ✅
   - 整合教学资源（课件15套、视频教程5部、案例文档8份、工具模板10个，共38个资源）
   - 支持按知识点、资源类型、难度等级多维度分类
   - 提供关键词检索、收藏、一键下载功能
   - 支持课件在线预览、视频断点续播

2. **企业项目案例在线模拟学习** ✅
   - 拆解3个企业真实项目流程
   - 以流程图+场景文字+互动选择题呈现
   - 学生模拟项目经理角色，系统实时反馈

3. **师生企三方互动机制** ✅
   - 任务发布-接收-提交-批阅-反馈闭环
   - 支持定向发布（全班级/指定学生）
   - 分类交流论坛（按知识点分区）
   - 教师审核内容、热门问题置顶

### 功能模块

| 模块 | 功能 | 状态 |
|------|------|------|
| 资源中心 | 多维度筛选、在线预览、断点续播、收藏下载 | ✅ |
| 案例学习 | 流程图展示、决策模拟、进度保存、成绩统计 | ✅ |
| 任务管理 | 定向发布、批量批阅、班级成绩报表 | ✅ |
| 交流论坛 | 主题发帖、教师审核、热门置顶 | ✅ |
| 用户认证 | 本地登录、SSO对接（CAS/OAuth2） | ✅ |
| 文件上传 | 单文件、批量上传、分片断点续传 | ✅ |

### 安全特性

- JWT 密钥从环境变量读取
- 密码加盐哈希存储（bcrypt）
- IP 访问限流（每分钟100次）
- 高频访问监控与黑名单
- 每日自动备份（保留30天）
- 论坛内容教师审核机制

### 自测情况

#### 1. 用户认证与权限管理
- 使用 admin/password 登录管理后台（http://localhost:8082），验证管理员权限，可查看数据概览、用户管理、资源管理、任务管理和论坛管理
- 使用 teacher1/password 登录管理后台，验证教师权限，教师可发布任务、查看提交、批阅作业（单个/批量）、管理论坛
- 使用 student/password 登录用户前端（http://localhost:8081），验证学生权限，可浏览资源、学习案例、接收任务和参与论坛
- 使用 mentor1/password 登录管理后台，验证企业导师权限，可管理资源和查看任务提交

#### 2. 资源中心功能测试
- 按类型（课件/视频/文档/模板）筛选资源，验证筛选结果准确性
- 按知识点（需求分析/系统设计/编码实现等）筛选资源，下拉框选择后页面正确停留在资源中心
- 按难度等级（初级/中级/高级）筛选资源
- 使用关键词搜索资源，验证搜索结果包含匹配内容
- 点击资源查看预览弹窗，PDF和文档类资源显示文件信息卡片，视频资源支持在线播放
- 收藏资源后在个人中心查看收藏列表
- 下载资源并验证下载计数正确更新

#### 3. 案例学习模块测试
- 进入案例列表，查看3个企业案例（农业信息化、小型电商、校园APP）
- 进入案例详情，逐步完成各阶段决策选择题
- 验证决策反馈信息包含企业实际方案对比
- 退出后重新进入案例，验证学习进度保存正常

#### 4. 任务管理测试
- 教师在管理后台创建新任务，设置标题、内容、截止时间、满分值
- 学生在用户前端查看任务列表，已过截止日期的任务显示"已截止"状态
- 学生提交作业内容，过期任务无法提交
- 教师在管理后台点击"查看提交"可查看提交列表，对单份作业进行批阅打分
- 教师使用批量批阅功能同时为多份作业评分

#### 5. 交流论坛测试
- 查看论坛分区列表（需求分析、系统设计、编码实现等6个分区）
- 点击进入具体分区查看帖子列表
- 学生发帖后状态为"待审核"，教师/导师发帖直接通过
- 教师在管理后台审核待审核帖子和回复（通过/拒绝）
- 帖子置顶功能：教师可将重要帖子置顶显示

#### 6. 安全与性能测试
- IP限流：验证同一IP每分钟超过100次请求后返回429状态码
- JWT认证：验证未登录状态下访问受保护接口返回401错误
- 密码安全：数据库中密码使用bcrypt加盐哈希存储

### 压力测试

运行压力测试脚本验证系统性能：
```bash
# 安装 Apache Bench
# macOS: brew install httpd
# Ubuntu: apt-get install apache2-utils

# 运行测试（100并发，1000请求）
./backend/scripts/pressure_test.sh

# 自定义参数
CONCURRENT=200 REQUESTS=2000 ./backend/scripts/pressure_test.sh
```

性能指标要求：
- 每秒处理请求数 > 100
- 平均响应时间 < 3000ms
- 失败请求数 = 0

### 技术栈

- 后端：PHP 8.2 + Apache (Docker)
- 数据库：MySQL 8.0
- 前端：原生 HTML/CSS/JavaScript + Mermaid.js
- 部署：Docker Compose / 宝塔面板

### API 文档

主要接口列表：

| 接口 | 方法 | 说明 |
|------|------|------|
| /auth/login | POST | 用户登录 |
| /auth/register | POST | 用户注册 |
| /auth/sso-login | GET | SSO登录跳转 |
| /resources | GET | 资源列表（支持筛选） |
| /resources/preview | GET | 资源预览 |
| /resources/save-progress | POST | 保存播放进度 |
| /resources/favorite | POST | 收藏/取消收藏 |
| /cases | GET | 案例列表 |
| /cases/stage | GET | 获取案例阶段 |
| /cases/submit-decision | POST | 提交决策选择 |
| /tasks | GET | 任务列表 |
| /tasks/create | POST | 创建任务 |
| /tasks/submit | POST | 提交作业 |
| /tasks/grade | POST | 批阅作业 |
| /tasks/batch-grade | POST | 批量批阅 |
| /tasks/class-report | GET | 班级成绩报表 |
| /forum/categories | GET | 论坛分区列表 |
| /forum/posts | GET | 论坛帖子列表 |
| /forum/create-post | POST | 发表帖子 |
| /forum/reply | POST | 回复帖子 |
| /forum/audit | POST | 审核帖子 |
| /forum/toggle-top | POST | 置顶/取消置顶 |
| /upload | POST | 文件上传 |
| /upload/batch | POST | 批量上传 |
