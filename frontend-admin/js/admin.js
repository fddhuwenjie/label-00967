const state = { user: Api.getUser() };

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('loginForm').addEventListener('submit', handleLogin);
    if (!state.user) { 
        showLogin(); 
        return; 
    }
    initApp();
});

function initApp() {
    updateHeaderUser();
    updateSidebarMenu();
    handleRoute();
    window.addEventListener('hashchange', handleRoute);
}

function updateHeaderUser() {
    const user = state.user;
    document.getElementById('headerUser').innerHTML = user ? `<span>${user.real_name || user.username}</span><button class="btn btn-sm" onclick="logout()"><i class="fas fa-sign-out-alt"></i></button>` : '';
}

// 根据角色显示/隐藏菜单
function updateSidebarMenu() {
    const user = state.user;
    const role = user ? user.role : null;
    
    // 用户管理 - 仅管理员可见
    const usersNav = document.querySelector('.nav-item[data-page="users"]');
    if (usersNav) {
        usersNav.style.display = (role === 'admin') ? '' : 'none';
    }
    
    // 任务管理 - 管理员和教师可见（教师可发布任务）
    const tasksNav = document.querySelector('.nav-item[data-page="tasks"]');
    if (tasksNav) {
        tasksNav.style.display = (role === 'admin' || role === 'teacher') ? '' : 'none';
    }
    
    // 资源管理 - 管理员、教师、企业导师可见
    const resourcesNav = document.querySelector('.nav-item[data-page="resources"]');
    if (resourcesNav) {
        resourcesNav.style.display = (role === 'admin' || role === 'teacher' || role === 'mentor') ? '' : 'none';
    }
    
    // 论坛管理 - 管理员、教师可见
    const forumNav = document.querySelector('.nav-item[data-page="forum"]');
    if (forumNav) {
        forumNav.style.display = (role === 'admin' || role === 'teacher') ? '' : 'none';
    }
}

function handleRoute() {
    const hash = window.location.hash.slice(2) || 'dashboard';
    const [page] = hash.split('/');
    document.querySelectorAll('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.page === page));
    const titles = { dashboard: '数据概览', users: '用户管理', resources: '资源管理', tasks: '任务管理', forum: '论坛管理' };
    document.getElementById('pageTitle').textContent = titles[page] || '管理后台';
    loadPage(page);
}

async function loadPage(page) {
    const mainContent = document.getElementById('mainContent');
    const role = state.user ? state.user.role : null;
    
    // 权限检查
    const pagePermissions = {
        'users': ['admin'],
        'tasks': ['admin', 'teacher'],
        'resources': ['admin', 'teacher', 'mentor'],
        'forum': ['admin', 'teacher'],
        'dashboard': ['admin', 'teacher', 'mentor']
    };
    
    const allowedRoles = pagePermissions[page] || ['admin', 'teacher', 'mentor'];
    if (!allowedRoles.includes(role)) {
        mainContent.innerHTML = '<div class="empty-state"><i class="fas fa-lock"></i><p>您没有权限访问此页面</p></div>';
        return;
    }
    
    mainContent.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> 加载中...</div>';
    try {
        switch (page) {
            case 'dashboard': await renderDashboard(); break;
            case 'users': await renderUsers(); break;
            case 'resources': await renderResources(); break;
            case 'tasks': await renderTasks(); break;
            case 'forum': await renderForum(); break;
            default: mainContent.innerHTML = '<p>页面不存在</p>';
        }
    } catch (error) { mainContent.innerHTML = `<p style="color:#ef4444">${error.message}</p>`; }
}

async function renderDashboard() {
    const { data } = await Api.getDashboard();
    const res = data.resources || {};
    const users = data.users || {};
    const tasks = data.tasks || {};
    const forum = data.forum || {};
    
    document.getElementById('mainContent').innerHTML = `
        <!-- 核心统计 -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:#6366f1"><i class="fas fa-folder-open"></i></div>
                <div class="stat-info">
                    <div class="stat-value">${res.total || 0}</div>
                    <div class="stat-label">教学资源</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#10b981"><i class="fas fa-project-diagram"></i></div>
                <div class="stat-info">
                    <div class="stat-value">${data.cases?.total || 0}</div>
                    <div class="stat-label">企业案例</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#f59e0b"><i class="fas fa-tasks"></i></div>
                <div class="stat-info">
                    <div class="stat-value">${tasks.published || 0}</div>
                    <div class="stat-label">学习任务</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#06b6d4"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <div class="stat-value">${users.total || 0}</div>
                    <div class="stat-label">平台用户</div>
                </div>
            </div>
        </div>
        
        <!-- 详细统计 -->
        <div class="dashboard-grid" style="display:grid;grid-template-columns:repeat(2,1fr);gap:24px;margin-top:24px">
            <!-- 资源分类统计 -->
            <div class="dashboard-card" style="background:#1a1a2e;border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:24px">
                <h3 style="margin-bottom:20px;font-size:1.1rem;display:flex;align-items:center;gap:10px">
                    <i class="fas fa-chart-pie" style="color:#6366f1"></i> 资源分类统计
                </h3>
                <div class="stat-list">
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-file-powerpoint" style="color:#6366f1;margin-right:8px"></i> 课件</span>
                        <span style="font-weight:600">${res.courseware || 0} 套</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-video" style="color:#ef4444;margin-right:8px"></i> 视频教程</span>
                        <span style="font-weight:600">${res.video || 0} 部</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-file-pdf" style="color:#10b981;margin-right:8px"></i> 案例文档</span>
                        <span style="font-weight:600">${res.document || 0} 份</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-file-alt" style="color:#f59e0b;margin-right:8px"></i> 工具模板</span>
                        <span style="font-weight:600">${res.template || 0} 个</span>
                    </div>
                </div>
            </div>
            
            <!-- 用户分布统计 -->
            <div class="dashboard-card" style="background:#1a1a2e;border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:24px">
                <h3 style="margin-bottom:20px;font-size:1.1rem;display:flex;align-items:center;gap:10px">
                    <i class="fas fa-user-friends" style="color:#06b6d4"></i> 用户分布统计
                </h3>
                <div class="stat-list">
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-user-shield" style="color:#ef4444;margin-right:8px"></i> 管理员</span>
                        <span style="font-weight:600">${users.admin || 0} 人</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-chalkboard-teacher" style="color:#6366f1;margin-right:8px"></i> 教师</span>
                        <span style="font-weight:600">${users.teacher || 0} 人</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-user-tie" style="color:#10b981;margin-right:8px"></i> 企业导师</span>
                        <span style="font-weight:600">${users.mentor || 0} 人</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-user-graduate" style="color:#f59e0b;margin-right:8px"></i> 学生</span>
                        <span style="font-weight:600">${users.student || 0} 人</span>
                    </div>
                </div>
            </div>
            
            <!-- 任务统计 -->
            <div class="dashboard-card" style="background:#1a1a2e;border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:24px">
                <h3 style="margin-bottom:20px;font-size:1.1rem;display:flex;align-items:center;gap:10px">
                    <i class="fas fa-clipboard-check" style="color:#f59e0b"></i> 任务统计
                </h3>
                <div class="stat-list">
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-bullhorn" style="color:#10b981;margin-right:8px"></i> 已发布任务</span>
                        <span style="font-weight:600">${tasks.published || 0} 个</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-paper-plane" style="color:#6366f1;margin-right:8px"></i> 学生提交</span>
                        <span style="font-weight:600">${tasks.submissions || 0} 份</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-check-circle" style="color:#f59e0b;margin-right:8px"></i> 已批阅</span>
                        <span style="font-weight:600">${tasks.graded || 0} 份</span>
                    </div>
                </div>
            </div>
            
            <!-- 论坛统计 -->
            <div class="dashboard-card" style="background:#1a1a2e;border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:24px">
                <h3 style="margin-bottom:20px;font-size:1.1rem;display:flex;align-items:center;gap:10px">
                    <i class="fas fa-comments" style="color:#10b981"></i> 论坛统计
                </h3>
                <div class="stat-list">
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-file-alt" style="color:#6366f1;margin-right:8px"></i> 帖子总数</span>
                        <span style="font-weight:600">${forum.posts || 0} 篇</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-reply" style="color:#10b981;margin-right:8px"></i> 回复总数</span>
                        <span style="font-weight:600">${forum.replies || 0} 条</span>
                    </div>
                    <div class="stat-row" style="display:flex;justify-content:space-between;padding:12px 0">
                        <span style="color:rgba(255,255,255,0.7)"><i class="fas fa-clock" style="color:#ef4444;margin-right:8px"></i> 待审核</span>
                        <span style="font-weight:600;color:#f59e0b">${forum.pending || 0} 条</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 班级统计 -->
        <div class="dashboard-card" style="background:#1a1a2e;border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:24px;margin-top:24px">
            <h3 style="margin-bottom:20px;font-size:1.1rem;display:flex;align-items:center;gap:10px">
                <i class="fas fa-school" style="color:#8b5cf6"></i> 班级概况
            </h3>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
                ${(data.classes || []).map(c => `
                    <div style="background:rgba(99,102,241,0.1);border-radius:12px;padding:16px;text-align:center">
                        <div style="font-size:1.5rem;font-weight:700;color:#6366f1">${c.student_count || 0}</div>
                        <div style="color:rgba(255,255,255,0.7);font-size:0.9rem;margin-top:4px">${c.name}</div>
                    </div>
                `).join('') || '<div style="color:rgba(255,255,255,0.5);grid-column:span 3;text-align:center;padding:20px">暂无班级数据</div>'}
            </div>
        </div>
    `;
}

async function renderUsers() {
    const { data } = await Api.getUsers({ pageSize: 50 });
    const roleNames = { admin: '管理员', teacher: '教师', mentor: '企业导师', student: '学生' };
    const hasData = data.list && data.list.length > 0;
    // 保存用户列表供编辑使用
    window.usersList = data.list || [];
    document.getElementById('mainContent').innerHTML = `<div class="toolbar"><button class="btn btn-primary" onclick="showCreateUserModal()"><i class="fas fa-plus"></i> 添加用户</button></div>${hasData ? `<div class="table-responsive"><table class="table"><thead><tr><th>ID</th><th>用户名</th><th>姓名</th><th>角色</th><th>状态</th><th>操作</th></tr></thead><tbody>${data.list.map(u => `<tr><td>${u.id}</td><td>${u.username}</td><td>${u.real_name || '-'}</td><td>${roleNames[u.role]}</td><td>${u.status == 1 ? '<span class="badge badge-success">正常</span>' : '<span class="badge badge-danger">禁用</span>'}</td><td><button class="btn btn-sm" onclick="showEditUserModal(${u.id})" title="编辑"><i class="fas fa-edit"></i></button> <button class="btn btn-sm" onclick="deleteUser(${u.id})" title="删除"><i class="fas fa-trash"></i></button></td></tr>`).join('')}</tbody></table></div>` : '<div class="empty-state"><i class="fas fa-users"></i><p>暂无用户数据</p></div>'}`;
}

async function renderResources() {
    const { data } = await Api.getResources({ pageSize: 50 });
    const typeNames = { courseware: '课件', video: '视频', document: '文档', template: '模板' };
    const hasData = data.list && data.list.length > 0;
    document.getElementById('mainContent').innerHTML = hasData ? `<div class="table-responsive"><table class="table"><thead><tr><th>ID</th><th>标题</th><th>类型</th><th>浏览</th><th>下载</th></tr></thead><tbody>${data.list.map(r => `<tr><td>${r.id}</td><td>${r.title}</td><td>${typeNames[r.type] || r.type}</td><td>${r.view_count}</td><td>${r.download_count}</td></tr>`).join('')}</tbody></table></div>` : '<div class="empty-state"><i class="fas fa-folder-open"></i><p>暂无资源数据</p></div>';
}

async function renderTasks() {
    const { data } = await Api.getTasks({ pageSize: 50 });
    const hasData = data.list && data.list.length > 0;
    document.getElementById('mainContent').innerHTML = `<div class="toolbar"><button class="btn btn-primary" onclick="showCreateTaskModal()"><i class="fas fa-plus"></i> 创建任务</button></div>${hasData ? `<div class="table-responsive"><table class="table"><thead><tr><th>ID</th><th>标题</th><th>发布者</th><th>截止时间</th><th>操作</th></tr></thead><tbody>${data.list.map(t => `<tr><td>${t.id}</td><td>${t.title}</td><td>${t.creator_name || '-'}</td><td>${t.deadline || '无限制'}</td><td><button class="btn btn-sm btn-primary" onclick="showSubmissions(${t.id})">查看提交</button></td></tr>`).join('')}</tbody></table></div>` : '<div class="empty-state"><i class="fas fa-tasks"></i><p>暂无任务数据</p></div>'}`;
}

async function renderForum() {
    // 获取待审核数量
    let pendingCount = 0;
    try {
        const { data: pending } = await Api.getPendingPosts();
        pendingCount = (pending.total_posts || 0) + (pending.total_replies || 0);
    } catch (e) {}
    
    const { data } = await Api.getForumPosts({ pageSize: 50 });
    const hasData = data.list && data.list.length > 0;
    document.getElementById('mainContent').innerHTML = `
        <div class="toolbar">
            <button class="btn ${pendingCount > 0 ? 'btn-warning' : 'btn-secondary'}" onclick="showPendingPosts()">
                <i class="fas fa-clock"></i> 待审核 ${pendingCount > 0 ? `(${pendingCount})` : ''}
            </button>
        </div>
        ${hasData ? `<div class="table-responsive"><table class="table">
            <thead><tr><th>ID</th><th>标题</th><th>作者</th><th>状态</th><th>浏览</th><th>回复</th><th>操作</th></tr></thead>
            <tbody>${data.list.map(p => `
                <tr>
                    <td>${p.id}</td>
                    <td>${parseInt(p.is_top) ? '<span class="badge badge-danger">置顶</span> ' : ''}${p.title}</td>
                    <td>${p.author_name || '-'}</td>
                    <td>${p.status === 'approved' ? '<span class="badge badge-success">已审核</span>' : p.status === 'pending' ? '<span class="badge badge-warning">待审核</span>' : '<span class="badge badge-danger">已拒绝</span>'}</td>
                    <td>${p.view_count}</td>
                    <td>${p.reply_count}</td>
                    <td>
                        <button class="btn btn-sm ${parseInt(p.is_top) ? 'btn-warning' : ''}" onclick="toggleTopPost(${p.id})" title="${parseInt(p.is_top) ? '取消置顶' : '置顶'}">
                            <i class="fas fa-thumbtack"></i>
                        </button>
                    </td>
                </tr>
            `).join('')}</tbody>
        </table></div>` : '<div class="empty-state"><i class="fas fa-comments"></i><p>暂无论坛帖子</p></div>'}
    `;
}

async function showPendingPosts() {
    try {
        const { data } = await Api.getPendingPosts();
        const modal = document.createElement('div');
        modal.className = 'modal show'; modal.id = 'pendingModal';
        modal.innerHTML = `
            <div class="modal-content" style="max-width:900px">
                <div class="modal-header">
                    <h3>待审核内容</h3>
                    <span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span>
                </div>
                <div class="modal-body">
                    <h4 style="margin-bottom:16px">待审核帖子 (${data.posts?.length || 0})</h4>
                    ${data.posts?.length ? `
                        <div class="table-responsive"><table class="table">
                            <thead><tr><th>标题</th><th>作者</th><th>时间</th><th>操作</th></tr></thead>
                            <tbody>${data.posts.map(p => `
                                <tr>
                                    <td>${p.title}</td>
                                    <td>${p.author_name || '-'}</td>
                                    <td>${p.created_at}</td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="auditPost(${p.id},'approve')">通过</button>
                                        <button class="btn btn-sm btn-danger" onclick="auditPost(${p.id},'reject')">拒绝</button>
                                    </td>
                                </tr>
                            `).join('')}</tbody>
                        </table></div>
                    ` : '<p style="color:#888">暂无待审核帖子</p>'}
                    
                    <h4 style="margin:24px 0 16px">待审核回复 (${data.replies?.length || 0})</h4>
                    ${data.replies?.length ? `
                        <div class="table-responsive"><table class="table">
                            <thead><tr><th>帖子</th><th>回复内容</th><th>作者</th><th>操作</th></tr></thead>
                            <tbody>${data.replies.map(r => `
                                <tr>
                                    <td>${r.post_title || '-'}</td>
                                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis">${(r.content || '').substring(0, 50)}...</td>
                                    <td>${r.author_name || '-'}</td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="auditReply(${r.id},'approve')">通过</button>
                                        <button class="btn btn-sm btn-danger" onclick="auditReply(${r.id},'reject')">拒绝</button>
                                    </td>
                                </tr>
                            `).join('')}</tbody>
                        </table></div>
                    ` : '<p style="color:#888">暂无待审核回复</p>'}
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    } catch (error) { showToast(error.message, 'error'); }
}

async function auditPost(id, action) {
    try {
        await Api.auditPost(id, action);
        showToast(action === 'approve' ? '已通过' : '已拒绝');
        document.getElementById('pendingModal')?.remove();
        showPendingPosts();
        renderForum();
    } catch (error) { showToast(error.message, 'error'); }
}

async function auditReply(id, action) {
    try {
        await Api.auditReply(id, action);
        showToast(action === 'approve' ? '已通过' : '已拒绝');
        document.getElementById('pendingModal')?.remove();
        showPendingPosts();
    } catch (error) { showToast(error.message, 'error'); }
}

async function toggleTopPost(id) {
    try {
        const { data } = await Api.toggleTopPost(id);
        showToast(data.is_top ? '已置顶' : '已取消置顶');
        renderForum();
    } catch (error) { showToast(error.message, 'error'); }
}

async function handleLogin(event) {
    event.preventDefault();
    const form = event.target;
    try {
        const { data } = await Api.login(form.username.value, form.password.value);
        if (!['admin', 'teacher', 'mentor'].includes(data.user.role)) { 
            showToast('无管理权限', 'error'); 
            return; 
        }
        Api.setToken(data.token); 
        Api.setUser(data.user); 
        state.user = data.user;
        closeModal('loginModal'); 
        initApp();
        showToast('登录成功');
    } catch (error) { 
        showToast(error.message, 'error'); 
    }
}

function logout() { Api.removeToken(); state.user = null; location.reload(); }
function showLogin() { document.getElementById('loginModal').classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function showCreateUserModal() {
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'createUserModal';
    modal.innerHTML = `<div class="modal-content"><div class="modal-header"><h3>添加用户</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><form onsubmit="createUser(event)"><div class="form-group"><label>用户名</label><input type="text" name="username" required></div><div class="form-group"><label>密码</label><input type="password" name="password" placeholder="请输入密码" required></div><div class="form-group"><label>姓名</label><input type="text" name="real_name"></div><div class="form-group"><label>角色</label><select name="role"><option value="student">学生</option><option value="teacher">教师</option><option value="mentor">企业导师</option><option value="admin">管理员</option></select></div><button type="submit" class="btn btn-primary btn-block">创建</button></form></div></div>`;
    document.body.appendChild(modal);
}

async function createUser(event) {
    event.preventDefault();
    const form = event.target;
    try {
        await Api.createUser({ username: form.username.value, password: form.password.value, real_name: form.real_name.value, role: form.role.value });
        document.getElementById('createUserModal').remove();
        showToast('创建成功'); renderUsers();
    } catch (error) { showToast(error.message, 'error'); }
}

async function deleteUser(id) {
    showConfirm('确定删除该用户？', async () => {
        try { await Api.deleteUser(id); showToast('删除成功'); renderUsers(); } catch (error) { showToast(error.message, 'error'); }
    });
}

function showEditUserModal(userId) {
    const user = window.usersList?.find(u => u.id === userId);
    if (!user) { showToast('用户不存在', 'error'); return; }
    
    const isAdmin = user.role === 'admin';
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'editUserModal';
    modal.innerHTML = `<div class="modal-content"><div class="modal-header"><h3>编辑用户</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><form onsubmit="updateUser(event, ${userId})"><div class="form-group"><label>用户名</label><input type="text" name="username" value="${user.username}" disabled style="background:#f5f5f5"></div><div class="form-group"><label>姓名</label><input type="text" name="real_name" value="${user.real_name || ''}"></div><div class="form-group"><label>邮箱</label><input type="email" name="email" value="${user.email || ''}"></div><div class="form-group"><label>角色</label>${isAdmin ? `<input type="text" value="管理员" disabled style="background:#f5f5f5"><input type="hidden" name="role" value="admin"><p style="color:#f59e0b;font-size:12px;margin-top:4px">管理员角色不可修改</p>` : `<select name="role"><option value="student" ${user.role === 'student' ? 'selected' : ''}>学生</option><option value="teacher" ${user.role === 'teacher' ? 'selected' : ''}>教师</option><option value="mentor" ${user.role === 'mentor' ? 'selected' : ''}>企业导师</option></select>`}</div><div class="form-group"><label>状态</label><select name="status"><option value="1" ${user.status == 1 ? 'selected' : ''}>正常</option><option value="0" ${user.status == 0 ? 'selected' : ''}>禁用</option></select></div><button type="submit" class="btn btn-primary btn-block">保存</button></form></div></div>`;
    document.body.appendChild(modal);
}

async function updateUser(event, userId) {
    event.preventDefault();
    const form = event.target;
    try {
        await Api.updateUser({ 
            id: userId, 
            real_name: form.real_name.value, 
            email: form.email.value,
            role: form.role.value, 
            status: form.status.value 
        });
        document.getElementById('editUserModal').remove();
        showToast('更新成功'); 
        renderUsers();
    } catch (error) { showToast(error.message, 'error'); }
}

function showConfirm(message, onConfirm) {
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'confirmModal';
    modal.innerHTML = `<div class="modal-content" style="max-width:400px"><div class="modal-header"><h3>确认操作</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><p style="margin-bottom:24px;color:var(--text-secondary)">${message}</p><div style="display:flex;gap:12px"><button class="btn btn-secondary" style="flex:1" onclick="this.closest('.modal').remove()">取消</button><button class="btn btn-danger" style="flex:1" onclick="this.closest('.modal').remove();window._confirmCallback&&window._confirmCallback()">确定</button></div></div></div>`;
    window._confirmCallback = onConfirm;
    document.body.appendChild(modal);
}

function showCreateTaskModal() {
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'createTaskModal';
    modal.innerHTML = `<div class="modal-content"><div class="modal-header"><h3>创建任务</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><form onsubmit="createTask(event)"><div class="form-group"><label>标题</label><input type="text" name="title" required></div><div class="form-group"><label>内容</label><textarea name="content" rows="4"></textarea></div><div class="form-group"><label>截止时间</label><input type="datetime-local" name="deadline"></div><div class="form-group"><label>满分</label><input type="number" name="max_score" value="100"></div><button type="submit" class="btn btn-primary btn-block">创建</button></form></div></div>`;
    document.body.appendChild(modal);
}

async function createTask(event) {
    event.preventDefault();
    const form = event.target;
    try {
        await Api.createTask({ title: form.title.value, content: form.content.value, deadline: form.deadline.value || null, max_score: parseInt(form.max_score.value) });
        document.getElementById('createTaskModal').remove();
        showToast('创建成功'); renderTasks();
    } catch (error) { showToast(error.message, 'error'); }
}

async function showSubmissions(taskId) {
    try {
        const { data } = await Api.getSubmissions(taskId);
        const modal = document.createElement('div');
        modal.className = 'modal show'; modal.id = 'submissionsModal';
        const hasData = data && data.length > 0;
        const canGrade = state.user && (state.user.role === 'admin' || state.user.role === 'teacher');
        const pendingCount = data ? data.filter(s => s.status !== 'graded').length : 0;
        modal.innerHTML = `<div class="modal-content" style="max-width:1000px"><div class="modal-header"><h3>提交列表</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body">${hasData ? `${canGrade && pendingCount > 0 ? `<div style="margin-bottom:16px;display:flex;gap:12px;align-items:center"><button class="btn btn-primary" onclick="showBatchGradeModal(${taskId})"><i class="fas fa-check-double"></i> 批量批阅 (${pendingCount}份待批)</button><span style="color:var(--text-muted);font-size:0.9rem">可一次性为多份作业打分</span></div>` : ''}<div class="table-responsive"><table class="table"><thead><tr>${canGrade ? '<th><input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)"></th>' : ''}<th>学生</th><th>内容</th><th>状态</th><th>分数</th>${canGrade ? '<th>操作</th>' : ''}</tr></thead><tbody>${data.map(s => `<tr data-id="${s.id}"><td ${!canGrade ? 'style="display:none"' : ''}><input type="checkbox" class="submission-checkbox" value="${s.id}" ${s.status === 'graded' ? 'disabled' : ''}></td><td>${s.real_name || s.username}</td><td style="max-width:300px;overflow:hidden;text-overflow:ellipsis">${(s.content || '').substring(0, 80)}${(s.content || '').length > 80 ? '...' : ''}</td><td>${s.status === 'graded' ? '<span style="color:#10b981">已批阅</span>' : '<span style="color:#f59e0b">待批阅</span>'}</td><td>${s.score ?? '-'}</td>${canGrade ? `<td>${s.status !== 'graded' ? `<button class="btn btn-sm btn-primary" onclick="showGradeModal(${s.id})">批阅</button>` : ''}</td>` : ''}</tr>`).join('')}</tbody></table></div>` : '<div class="empty-state"><i class="fas fa-inbox"></i><p>暂无学生提交</p></div>'}</div></div>`;
        document.body.appendChild(modal);
        window.currentTaskId = taskId;
        window.currentSubmissions = data;
    } catch (error) { showToast(error.message, 'error'); }
}

function toggleSelectAll(checkbox) {
    document.querySelectorAll('.submission-checkbox:not(:disabled)').forEach(cb => cb.checked = checkbox.checked);
}

function showBatchGradeModal(taskId) {
    const selected = Array.from(document.querySelectorAll('.submission-checkbox:checked')).map(cb => parseInt(cb.value));
    const pending = window.currentSubmissions ? window.currentSubmissions.filter(s => s.status !== 'graded') : [];
    const toGrade = selected.length > 0 ? pending.filter(s => selected.includes(s.id)) : pending;
    
    if (toGrade.length === 0) {
        showToast('没有待批阅的作业', 'error');
        return;
    }
    
    document.getElementById('submissionsModal')?.remove();
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'batchGradeModal';
    modal.innerHTML = `<div class="modal-content" style="max-width:600px"><div class="modal-header"><h3>批量批阅 (${toGrade.length}份)</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><form onsubmit="submitBatchGrade(event)"><p style="color:var(--text-muted);margin-bottom:16px">将为以下 ${toGrade.length} 份作业统一打分：</p><div style="max-height:150px;overflow-y:auto;margin-bottom:16px;padding:12px;background:var(--bg-card);border-radius:8px">${toGrade.map(s => `<div style="padding:4px 0;border-bottom:1px solid var(--border-light)">${s.real_name || s.username}</div>`).join('')}</div><div class="form-group"><label>统一分数</label><input type="number" name="score" min="0" max="100" required placeholder="0-100"></div><div class="form-group"><label>统一反馈（可选）</label><textarea name="feedback" rows="3" placeholder="输入统一的反馈内容"></textarea></div><input type="hidden" name="ids" value="${toGrade.map(s => s.id).join(',')}"><button type="submit" class="btn btn-primary btn-block">确认批量批阅</button></form></div></div>`;
    document.body.appendChild(modal);
}

async function submitBatchGrade(event) {
    event.preventDefault();
    const form = event.target;
    const ids = form.ids.value.split(',').map(id => parseInt(id));
    const score = parseInt(form.score.value);
    const feedback = form.feedback.value;
    
    const submissions = ids.map(id => ({ submission_id: id, score, feedback }));
    
    try {
        await Api.batchGradeSubmissions({ submissions });
        document.getElementById('batchGradeModal').remove();
        showToast(`批量批阅成功，共批阅 ${ids.length} 份作业`);
        renderTasks();
    } catch (error) { showToast(error.message, 'error'); }
}

function showGradeModal(submissionId) {
    document.getElementById('submissionsModal')?.remove();
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'gradeModal';
    modal.innerHTML = `<div class="modal-content"><div class="modal-header"><h3>批阅作业</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><form onsubmit="gradeSubmission(event, ${submissionId})"><div class="form-group"><label>分数</label><input type="number" name="score" min="0" max="100" required></div><div class="form-group"><label>反馈</label><textarea name="feedback" rows="4"></textarea></div><button type="submit" class="btn btn-primary btn-block">提交批阅</button></form></div></div>`;
    document.body.appendChild(modal);
}

async function gradeSubmission(event, submissionId) {
    event.preventDefault();
    const form = event.target;
    try {
        await Api.gradeSubmission({ submission_id: submissionId, score: parseInt(form.score.value), feedback: form.feedback.value });
        document.getElementById('gradeModal').remove();
        showToast('批阅成功'); renderTasks();
    } catch (error) { showToast(error.message, 'error'); }
}


// 移动端侧边栏切换
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('show');
    
    // 创建或移除遮罩层
    let overlay = document.querySelector('.sidebar-overlay');
    if (sidebar.classList.contains('show')) {
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay show';
            overlay.onclick = () => toggleSidebar();
            document.body.appendChild(overlay);
        }
    } else {
        overlay?.remove();
    }
}

// 点击导航项后自动关闭侧边栏
document.addEventListener('click', (e) => {
    if (e.target.closest('.sidebar-nav .nav-item')) {
        const sidebar = document.getElementById('sidebar');
        if (window.innerWidth <= 768 && sidebar.classList.contains('show')) {
            toggleSidebar();
        }
    }
});
