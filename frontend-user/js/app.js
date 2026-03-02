const state = { user: Api.getUser(), currentPage: 'home', caseAnswers: {} };
const routes = { '': 'home', 'home': 'home', 'resources': 'resources', 'cases': 'cases', 'tasks': 'tasks', 'forum': 'forum', 'profile': 'profile' };

document.addEventListener('DOMContentLoaded', () => { initApp(); handleRoute(); window.addEventListener('hashchange', handleRoute); });

function initApp() { updateNavUser(); document.getElementById('loginForm').addEventListener('submit', handleLogin); document.getElementById('registerForm').addEventListener('submit', handleRegister); }

function updateNavUser() {
    const navUser = document.getElementById('navUser');
    const user = state.user;
    if (user) {
        navUser.innerHTML = `<div class="dropdown"><div class="user-info" onclick="toggleDropdown(this)"><div class="user-avatar">${(user.real_name || user.username)[0]}</div><span>${user.real_name || user.username}</span></div><div class="dropdown-menu"><a href="#/profile" class="dropdown-item"><i class="fas fa-user"></i> 个人中心</a><a href="#" class="dropdown-item" onclick="logout();return false;"><i class="fas fa-sign-out-alt"></i> 退出登录</a></div></div>`;
    } else {
        navUser.innerHTML = `<button class="btn btn-primary" onclick="showLogin()"><i class="fas fa-sign-in-alt"></i> 登录</button>`;
    }
    // 根据角色显示/隐藏任务管理导航（仅学生可见）
    const tasksNav = document.querySelector('.nav-item[data-page="tasks"]');
    if (tasksNav) {
        tasksNav.style.display = (user && user.role === 'student') ? '' : 'none';
    }
}

function handleRoute() {
    const fullHash = window.location.hash.slice(2) || 'home';
    const hashWithoutQuery = fullHash.split('?')[0];
    const [page, ...params] = hashWithoutQuery.split('/');
    const pageName = routes[page] || 'home';
    document.querySelectorAll('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.page === pageName));
    state.currentPage = pageName;
    loadPage(pageName, params);
}

async function loadPage(page, params = []) {
    const mainContent = document.getElementById('mainContent');
    mainContent.innerHTML = '<div class="loading"><i class="fas fa-circle-notch"></i><p>加载中...</p></div>';
    try {
        switch (page) {
            case 'home': await renderHomePage(); break;
            case 'resources': await renderResourcesPage(); break;
            case 'cases': params[0] ? await renderCaseDetailPage(params[0], params[1]) : await renderCasesPage(); break;
            case 'tasks': params[0] ? await renderTaskDetailPage(params[0]) : await renderTasksPage(); break;
            case 'forum': params[0] === 'post' && params[1] ? await renderPostDetailPage(params[1]) : await renderForumPage(params[0]); break;
            case 'profile': await renderProfilePage(); break;
            default: mainContent.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-circle"></i><p>页面不存在</p></div>';
        }
    } catch (error) { mainContent.innerHTML = `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>${error.message}</p></div>`; }
}

async function renderHomePage() {
    const mainContent = document.getElementById('mainContent');
    let statsHtml = '';
    try {
        if (state.user) {
            const { data } = await Api.getDashboard();
            statsHtml = `<div class="stats-grid"><div class="stat-card"><div class="stat-icon"><i class="fas fa-folder-open"></i></div><div class="stat-value">${data.resources?.total || 0}</div><div class="stat-label">教学资源</div></div><div class="stat-card"><div class="stat-icon"><i class="fas fa-project-diagram"></i></div><div class="stat-value">${data.cases?.total || 0}</div><div class="stat-label">企业案例</div></div><div class="stat-card"><div class="stat-icon"><i class="fas fa-tasks"></i></div><div class="stat-value">${data.tasks?.published || 0}</div><div class="stat-label">学习任务</div></div><div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-value">${data.users?.total || 0}</div><div class="stat-label">平台用户</div></div></div>`;
        }
    } catch (e) {}
    mainContent.innerHTML = `<div class="hero"><div class="hero-content"><h1>校企合作<br>课程资源平台</h1><p>整合优质教学资源，体验企业真实项目案例，通过互动式学习提升实践能力。</p><div class="hero-actions"><a href="#/resources" class="btn btn-primary btn-lg"><i class="fas fa-rocket"></i> 开始探索</a><a href="#/cases" class="btn btn-secondary btn-lg"><i class="fas fa-play-circle"></i> 案例学习</a></div></div></div>${statsHtml}<div class="grid grid-3"><div class="feature-card"><div class="feature-card-icon"><i class="fas fa-book-open"></i></div><h3>资源中心</h3><p>整合课件、视频、文档等多种教学资源，支持多维度分类检索。</p></div><div class="feature-card"><div class="feature-card-icon" style="background:linear-gradient(135deg,#10b981,#06b6d4)"><i class="fas fa-briefcase"></i></div><h3>案例学习</h3><p>企业真实项目案例，模拟项目经理角色进行决策学习。</p></div><div class="feature-card"><div class="feature-card-icon" style="background:linear-gradient(135deg,#f59e0b,#ef4444)"><i class="fas fa-comments"></i></div><h3>互动交流</h3><p>任务发布与提交闭环、分类论坛讨论，师生企三方高效互动。</p></div></div>`;
}

async function renderResourcesPage() {
    const mainContent = document.getElementById('mainContent');
    
    // 获取知识点列表
    let knowledgePoints = [];
    try {
        const { data } = await Api.getKnowledgePoints();
        knowledgePoints = data || [];
    } catch (e) {}
    
    // 获取筛选参数
    const urlParams = new URLSearchParams(window.location.hash.split('?')[1] || '');
    const currentType = urlParams.get('type') || '';
    const currentDifficulty = urlParams.get('difficulty') || '';
    const currentKnowledge = urlParams.get('knowledge_id') || '';
    const currentKeyword = urlParams.get('keyword') || '';
    
    const { data } = await Api.getResources({ 
        pageSize: 12, 
        type: currentType,
        difficulty: currentDifficulty,
        knowledge_id: currentKnowledge,
        keyword: currentKeyword
    });
    const { list } = data;
    const typeIcons = { courseware: 'fa-file-powerpoint', video: 'fa-video', document: 'fa-file-pdf', template: 'fa-file-alt' };
    const typeNames = { courseware: '课件', video: '视频', document: '文档', template: '模板' };
    const diffNames = { beginner: '初级', intermediate: '中级', advanced: '高级' };
    
    mainContent.innerHTML = `
        <div class="page-header"><h2>资源中心</h2><p>浏览和下载各类教学资源</p></div>
        <div class="filter-bar mb-3">
            <div class="filter-group">
                <select id="filterType" onchange="filterResources()">
                    <option value="">全部类型</option>
                    <option value="courseware" ${currentType === 'courseware' ? 'selected' : ''}>课件</option>
                    <option value="video" ${currentType === 'video' ? 'selected' : ''}>视频</option>
                    <option value="document" ${currentType === 'document' ? 'selected' : ''}>文档</option>
                    <option value="template" ${currentType === 'template' ? 'selected' : ''}>模板</option>
                </select>
                <select id="filterDifficulty" onchange="filterResources()">
                    <option value="">全部难度</option>
                    <option value="beginner" ${currentDifficulty === 'beginner' ? 'selected' : ''}>初级</option>
                    <option value="intermediate" ${currentDifficulty === 'intermediate' ? 'selected' : ''}>中级</option>
                    <option value="advanced" ${currentDifficulty === 'advanced' ? 'selected' : ''}>高级</option>
                </select>
                <select id="filterKnowledge" onchange="filterResources()">
                    <option value="">全部知识点</option>
                    ${knowledgePoints.map(kp => `<option value="${kp.id}" ${currentKnowledge == kp.id ? 'selected' : ''}>${kp.name}</option>`).join('')}
                </select>
                <input type="text" id="filterKeyword" placeholder="搜索关键词..." value="${currentKeyword}" onkeyup="if(event.key==='Enter')filterResources()">
                <button class="btn btn-primary btn-sm" onclick="filterResources()"><i class="fas fa-search"></i></button>
            </div>
        </div>
        ${list.length ? `<div class="grid grid-4">${list.map(item => `
            <div class="resource-card">
                <div class="resource-cover type-${item.type}" onclick="previewResource(${item.id},'${item.type}')">
                    <i class="fas ${typeIcons[item.type] || 'fa-file'}"></i>
                    ${item.type === 'video' ? '<div class="play-overlay"><i class="fas fa-play-circle"></i></div>' : ''}
                </div>
                <div class="resource-info">
                    <div class="resource-title">${item.title}</div>
                    <div class="resource-meta">
                        <span><i class="fas fa-tag"></i> ${typeNames[item.type] || item.type}</span>
                        <span><i class="fas fa-eye"></i> ${item.view_count}</span>
                    </div>
                    ${item.knowledge_names ? `<div class="resource-tags">${item.knowledge_names.split(',').map(k => `<span class="tag">${k}</span>`).join('')}</div>` : ''}
                </div>
                <div class="resource-actions">
                    <span class="difficulty-tag difficulty-${item.difficulty}">${diffNames[item.difficulty]}</span>
                    <div>
                        <button class="btn btn-icon btn-secondary" onclick="event.stopPropagation();favoriteResource(${item.id},this)" title="收藏">
                            <i class="fas fa-heart" style="${item.is_favorited ? 'color:#ef4444' : ''}"></i>
                        </button>
                        <button class="btn btn-icon btn-primary" onclick="event.stopPropagation();downloadResource(${item.id})" title="下载">
                            <i class="fas fa-download"></i>
                        </button>
                    </div>
                </div>
            </div>
        `).join('')}</div>` : '<div class="empty-state"><i class="fas fa-folder-open"></i><p>暂无资源</p></div>'}
    `;
}

function filterResources() {
    const type = document.getElementById('filterType').value;
    const difficulty = document.getElementById('filterDifficulty').value;
    const knowledge_id = document.getElementById('filterKnowledge').value;
    const keyword = document.getElementById('filterKeyword').value;
    
    const params = new URLSearchParams();
    if (type) params.set('type', type);
    if (difficulty) params.set('difficulty', difficulty);
    if (knowledge_id) params.set('knowledge_id', knowledge_id);
    if (keyword) params.set('keyword', keyword);
    
    window.location.hash = `#/resources${params.toString() ? '?' + params.toString() : ''}`;
    renderResourcesPage();
}

async function previewResource(id, type) {
    if (!state.user) { showToast('请先登录', 'error'); showLogin(); return; }
    
    try {
        const { data } = await Api.previewResource(id);
        
        if (!data.can_preview) {
            showToast('该资源不支持在线预览，请下载后查看', 'error');
            return;
        }
        
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.id = 'previewModal';
        
        let previewContent = '';
        const typeNames = { courseware: '课件', video: '视频教程', document: '案例文档', template: '工具模板' };
        const diffNames = { beginner: '初级', intermediate: '中级', advanced: '高级' };
        if (data.file_type === 'mp4' || data.file_type === 'webm' || data.file_type === 'ogg') {
            previewContent = `
                <video id="videoPlayer" controls style="width:100%;max-height:70vh;border-radius:8px" data-resource-id="${id}">
                    <source src="${data.preview_url}" type="video/${data.file_type}">
                    您的浏览器不支持视频播放
                </video>
                <div class="video-progress-info" style="margin-top:10px;color:var(--text-muted);font-size:0.9rem">
                    ${data.progress > 0 ? `上次观看到 ${Math.floor(data.progress / 60)}:${String(Math.floor(data.progress % 60)).padStart(2, '0')}` : ''}
                </div>
            `;
        } else if (data.file_type === 'pdf') {
            previewContent = `
                <div style="text-align:center;padding:40px 20px">
                    <i class="fas fa-file-pdf" style="font-size:4rem;color:#ef4444;margin-bottom:20px"></i>
                    <h3 style="margin-bottom:8px">${data.title}</h3>
                    <p style="color:var(--text-muted);margin-bottom:8px">类型: ${typeNames[data.type] || data.type} | 格式: PDF</p>
                    <p style="color:var(--text-secondary);margin-bottom:24px">${data.duration ? '时长: ' + Math.floor(data.duration/60) + '分钟' : ''}</p>
                    <p style="color:var(--text-muted);font-size:0.9rem">文件可通过下载按钮获取后在本地查看</p>
                </div>`;
        } else if (['jpg', 'jpeg', 'png', 'gif'].includes(data.file_type)) {
            previewContent = `<img src="${data.preview_url}" style="max-width:100%;max-height:70vh;border-radius:8px">`;
        } else {
            const icons = { courseware: 'fa-file-powerpoint', video: 'fa-video', document: 'fa-file-alt', template: 'fa-file-alt' };
            const colors = { courseware: '#6366f1', video: '#ef4444', document: '#10b981', template: '#f59e0b' };
            previewContent = `
                <div style="text-align:center;padding:40px 20px">
                    <i class="fas ${icons[data.type] || 'fa-file'}" style="font-size:4rem;color:${colors[data.type] || '#6366f1'};margin-bottom:20px"></i>
                    <h3 style="margin-bottom:8px">${data.title}</h3>
                    <p style="color:var(--text-muted);margin-bottom:24px">类型: ${typeNames[data.type] || data.type}</p>
                    <p style="color:var(--text-muted);font-size:0.9rem">请通过下载按钮获取文件后在本地查看</p>
                </div>`;
        }
        
        modal.innerHTML = `
            <div class="modal-content" style="max-width:900px">
                <div class="modal-header">
                    <h3>${data.title}</h3>
                    <span class="modal-close" onclick="closePreviewModal()">&times;</span>
                </div>
                <div class="modal-body" style="padding:16px">
                    ${previewContent}
                </div>
            </div>
        `;
        modal.addEventListener('click', (e) => { if (e.target === modal) closePreviewModal(); });
        document.body.appendChild(modal);
        
        // 视频断点续播
        if (data.file_type === 'mp4' || data.file_type === 'webm' || data.file_type === 'ogg') {
            const video = document.getElementById('videoPlayer');
            if (data.progress > 0) {
                video.currentTime = data.progress;
            }
            
            // 定期保存进度
            let lastSavedTime = 0;
            video.addEventListener('timeupdate', async () => {
                const currentTime = Math.floor(video.currentTime);
                if (currentTime - lastSavedTime >= 10) { // 每10秒保存一次
                    lastSavedTime = currentTime;
                    try {
                        await Api.saveResourceProgress(id, currentTime);
                    } catch (e) {}
                }
            });
            
            // 关闭时保存进度
            video.addEventListener('pause', async () => {
                try {
                    await Api.saveResourceProgress(id, Math.floor(video.currentTime));
                } catch (e) {}
            });
        }
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function closePreviewModal() {
    const modal = document.getElementById('previewModal');
    const video = modal?.querySelector('video');
    if (video) {
        // 保存最终进度
        const resourceId = video.dataset.resourceId;
        Api.saveResourceProgress(resourceId, Math.floor(video.currentTime)).catch(() => {});
    }
    modal?.remove();
}

async function favoriteResource(id, btn) {
    if (!state.user) { showToast('请先登录', 'error'); showLogin(); return; }
    try {
        const { data } = await Api.favoriteResource(id);
        const icon = btn.querySelector('i');
        icon.style.color = data.is_favorited ? '#ef4444' : '';
        showToast(data.is_favorited ? '已收藏' : '已取消收藏');
    } catch (error) {
        showToast(error.message, 'error');
    }
}

async function renderCasesPage() {
    const mainContent = document.getElementById('mainContent');
    const { data } = await Api.getCases({ pageSize: 20 });
    const { list } = data;
    const diffNames = { beginner: '初级', intermediate: '中级', advanced: '高级' };
    const defaultImages = [
        'https://images.unsplash.com/photo-1574943320219-553eb213f72d?w=400&h=300&fit=crop',
        'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&h=300&fit=crop',
        'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&h=300&fit=crop'
    ];
    mainContent.innerHTML = `<div class="page-header"><h2>案例学习</h2><p>通过企业真实项目案例，学习项目管理决策</p></div>${list.length ? `<div class="grid grid-3">${list.map((item, idx) => {
        const progress = item.my_progress;
        const statusText = progress ? (progress.status === 'completed' ? '已完成' : '学习中') : '未开始';
        const statusClass = progress ? (progress.status === 'completed' ? 'status-graded' : 'status-submitted') : 'status-pending';
        return `<div class="case-card"><div class="case-cover" style="background:url('${item.cover_image || defaultImages[idx % 3]}') center/cover no-repeat">${progress ? `<div class="case-progress-badge ${statusClass}">${statusText}${progress.score > 0 ? ` · ${progress.score}分` : ''}</div>` : ''}</div><div class="case-info"><div class="case-title">${item.title}</div><div class="case-desc">${item.description || '暂无描述'}</div><div class="case-meta"><span class="difficulty-tag difficulty-${item.difficulty}">${diffNames[item.difficulty]}</span><span style="color:var(--text-muted)"><i class="fas fa-clock"></i> ${item.estimated_time}分钟</span></div><div class="case-actions"><a href="#/cases/${item.id}" class="btn btn-primary">${progress?.status === 'completed' ? '查看成绩' : (progress ? '继续学习' : '开始学习')}</a></div></div></div>`;
    }).join('')}</div>` : '<div class="empty-state"><i class="fas fa-briefcase"></i><p>暂无案例</p></div>'}`;
}


async function renderCaseDetailPage(caseId, stageOrder = 1) {
    if (!state.user) { showToast('请先登录', 'error'); showLogin(); return; }
    const mainContent = document.getElementById('mainContent');
    const { data: caseData } = await Api.getCase(caseId);
    const { data: stageData } = await Api.getCaseStage(caseId, stageOrder);
    const decisions = stageData.decisions || [];
    const progress = stageData.progress || {};
    const stages = caseData.stages || [];
    
    // 如果案例已完成，显示成绩页面
    if (progress.status === 'completed') {
        const totalDecisions = caseData.total_stages * 2; // 假设每阶段约2个决策点
        const correctCount = Math.round((progress.score || 0) / 10); // 估算正确数
        const accuracy = totalDecisions > 0 ? Math.round(correctCount / totalDecisions * 100) : 100;
        mainContent.innerHTML = `
            <div class="d-flex justify-between align-center mb-3">
                <div>
                    <a href="#/cases" style="color:var(--text-muted)"><i class="fas fa-arrow-left"></i> 返回案例列表</a>
                    <h2 class="mt-1">${caseData.title}</h2>
                </div>
            </div>
            <div class="card" style="text-align:center;padding:40px">
                <div style="font-size:5rem;margin-bottom:20px">🏆</div>
                <h3 style="color:var(--text-secondary);margin-bottom:10px">案例学习已完成</h3>
                <div style="font-size:3rem;font-weight:700;color:#10b981;margin-bottom:10px">${progress.score || 0} 分</div>
                <div style="color:var(--text-secondary);margin-bottom:30px">完成时间: ${progress.completed_at ? formatDate(progress.completed_at) : '已完成'}</div>
                <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);gap:16px;max-width:400px;margin:0 auto 30px">
                    <div style="padding:20px;background:var(--bg-card);border-radius:12px;border:1px solid var(--border-light)">
                        <div style="font-size:1.8rem;font-weight:600">${caseData.total_stages}</div>
                        <div style="color:var(--text-muted);font-size:0.85rem">完成阶段</div>
                    </div>
                    <div style="padding:20px;background:var(--bg-card);border-radius:12px;border:1px solid var(--border-light)">
                        <div style="font-size:1.8rem;font-weight:600;color:#10b981">${progress.score || 0}</div>
                        <div style="color:var(--text-muted);font-size:0.85rem">获得积分</div>
                    </div>
                    <div style="padding:20px;background:var(--bg-card);border-radius:12px;border:1px solid var(--border-light)">
                        <div style="font-size:1.8rem;font-weight:600;color:#6366f1">${caseData.estimated_time}分钟</div>
                        <div style="color:var(--text-muted);font-size:0.85rem">预计用时</div>
                    </div>
                </div>
                <div class="d-flex justify-center gap-2">
                    <a href="#/cases" class="btn btn-primary btn-lg"><i class="fas fa-list"></i> 返回案例列表</a>
                    <button class="btn btn-secondary btn-lg" onclick="restartCase(${caseId})"><i class="fas fa-redo"></i> 重新学习</button>
                </div>
            </div>
        `;
        return;
    }
    
    // 初始化当前阶段的答案存储
    if (!state.caseAnswers[caseId]) state.caseAnswers[caseId] = {};
    if (!state.caseAnswers[caseId][stageOrder]) state.caseAnswers[caseId][stageOrder] = {};
    
    // 进度条
    const progressPercent = Math.round((progress.current_stage || 1) / caseData.total_stages * 100);
    
    mainContent.innerHTML = `
        <div class="d-flex justify-between align-center mb-3">
            <div>
                <a href="#/cases" style="color:var(--text-muted)"><i class="fas fa-arrow-left"></i> 返回案例列表</a>
                <h2 class="mt-1">${caseData.title}</h2>
            </div>
            <div style="text-align:right">
                <div style="color:var(--text-muted);margin-bottom:8px">阶段 ${stageOrder} / ${caseData.total_stages}</div>
                <div style="color:#10b981;font-weight:600">当前得分: ${progress.score || 0}分</div>
            </div>
        </div>
        
        <div class="progress-bar mb-3"><div class="progress-fill" style="width:${progressPercent}%"></div></div>
        
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-map-signs"></i> ${stageData.title}</div>
            <div class="card-body">
                <p style="color:var(--text-secondary);line-height:1.8">${stageData.scenario || stageData.description}</p>
            </div>
        </div>
        
        <div id="decisionsContainer">
            ${decisions.length ? decisions.map((d, i) => `
                <div class="card mb-2" id="decision-${d.id}" data-decision-id="${d.id}">
                    <div class="card-header"><i class="fas fa-question-circle"></i> 决策点 ${i + 1}</div>
                    <div class="card-body">
                        <p style="font-weight:600;margin-bottom:16px">${d.question}</p>
                        <div class="decision-options">
                            ${(d.options || []).map((opt, oi) => `
                                <button class="btn btn-secondary btn-block mb-2 option-btn" 
                                    onclick="selectOption(${caseId},${stageOrder},${d.id},${oi},this)" 
                                    data-option="${oi}" style="text-align:left">${opt}</button>
                            `).join('')}
                        </div>
                    </div>
                </div>
            `).join('') : '<div class="card"><div class="card-body" style="text-align:center;color:var(--text-muted)">本阶段暂无决策点</div></div>'}
        </div>
        
        ${decisions.length ? `
            <div class="text-center mt-3">
                <button class="btn btn-success btn-lg" onclick="submitStageAnswers(${caseId},${stageOrder},${caseData.total_stages})">
                    <i class="fas fa-check"></i> 提交本阶段答案
                </button>
            </div>
        ` : ''}
        
        <div class="d-flex justify-between mt-3">
            ${parseInt(stageOrder) > 1 ? `<a href="#/cases/${caseId}/${parseInt(stageOrder) - 1}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> 上一阶段</a>` : '<div></div>'}
            ${parseInt(stageOrder) < caseData.total_stages ? `<a href="#/cases/${caseId}/${parseInt(stageOrder) + 1}" class="btn btn-primary">下一阶段 <i class="fas fa-arrow-right"></i></a>` : `<button class="btn btn-success" onclick="completeCase(${caseId})"><i class="fas fa-trophy"></i> 完成案例</button>`}
        </div>
    `;
}

function selectOption(caseId, stageOrder, decisionId, optionIndex, btn) {
    // 存储选择
    if (!state.caseAnswers[caseId]) state.caseAnswers[caseId] = {};
    if (!state.caseAnswers[caseId][stageOrder]) state.caseAnswers[caseId][stageOrder] = {};
    state.caseAnswers[caseId][stageOrder][decisionId] = optionIndex;
    
    // 更新UI - 高亮选中的选项
    const card = document.getElementById(`decision-${decisionId}`);
    card.querySelectorAll('.option-btn').forEach((b, i) => {
        b.classList.remove('selected');
        b.style.background = '';
        b.style.borderColor = '';
        if (i === optionIndex) {
            b.classList.add('selected');
            b.style.background = 'rgba(99,102,241,0.2)';
            b.style.borderColor = '#6366f1';
        }
    });
}

async function submitStageAnswers(caseId, stageOrder, totalStages) {
    const answers = state.caseAnswers[caseId]?.[stageOrder] || {};
    const decisionCards = document.querySelectorAll('#decisionsContainer .card[data-decision-id]');
    
    if (Object.keys(answers).length === 0) {
        showToast('请先选择答案', 'error');
        return;
    }
    
    if (Object.keys(answers).length < decisionCards.length) {
        showToast('请完成所有决策点的选择', 'error');
        return;
    }
    
    // 提交所有答案并显示结果
    let correctCount = 0;
    let totalCount = 0;
    
    for (const [decisionId, selectedOption] of Object.entries(answers)) {
        try {
            const { data } = await Api.submitDecision(caseId, decisionId, selectedOption);
            totalCount++;
            if (data.is_correct) correctCount++;
            
            // 显示结果
            const card = document.getElementById(`decision-${decisionId}`);
            card.querySelectorAll('.option-btn').forEach((b, i) => {
                b.disabled = true;
                b.style.opacity = '0.8';
                if (i === data.correct_option) {
                    b.style.background = 'rgba(16,185,129,0.3)';
                    b.style.borderColor = '#10b981';
                    b.innerHTML = '✓ ' + b.textContent;
                } else if (i === selectedOption && !data.is_correct) {
                    b.style.background = 'rgba(239,68,68,0.3)';
                    b.style.borderColor = '#ef4444';
                    b.innerHTML = '✗ ' + b.textContent;
                }
            });
            
            // 添加解释
            let resultDiv = card.querySelector('.decision-result');
            if (!resultDiv) {
                resultDiv = document.createElement('div');
                resultDiv.className = 'decision-result';
                card.querySelector('.card-body').appendChild(resultDiv);
            }
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = `<div style="margin-top:16px;padding:16px;background:rgba(99,102,241,0.1);border-radius:12px;border-left:4px solid #6366f1"><p style="color:var(--text-secondary);margin-bottom:8px"><strong>解析：</strong>${data.explanation}</p>${data.feedback ? `<p style="color:var(--text-muted);font-size:0.9rem">${data.feedback}</p>` : ''}</div>`;
        } catch (error) {
            console.error('提交决策失败:', error);
        }
    }
    
    // 显示总结
    showToast(`本阶段完成！正确 ${correctCount}/${totalCount}`, correctCount === totalCount ? 'success' : 'error');
    
    // 隐藏提交按钮
    const submitBtn = document.querySelector('#decisionsContainer + .text-center');
    if (submitBtn) submitBtn.style.display = 'none';
}

async function renderTasksPage() {
    const mainContent = document.getElementById('mainContent');
    if (!state.user) { mainContent.innerHTML = `<div class="page-header"><h2>任务管理</h2></div><div class="empty-state"><i class="fas fa-lock"></i><p>请先登录后查看任务</p><button class="btn btn-primary mt-2" onclick="showLogin()">立即登录</button></div>`; return; }
    // 只有学生角色可以查看任务
    if (state.user.role !== 'student') { 
        mainContent.innerHTML = `<div class="page-header"><h2>任务管理</h2></div><div class="empty-state"><i class="fas fa-user-graduate"></i><p>任务管理仅对学生开放</p><p style="color:var(--text-muted);margin-top:8px">教师和管理员请前往管理后台查看任务</p></div>`; 
        return; 
    }
    const { data } = await Api.getTasks({ pageSize: 20 });
    const { list } = data;
    const statusNames = { submitted: '已提交', graded: '已批阅', pending: '待提交', expired: '已截止' };
    mainContent.innerHTML = `<div class="page-header"><h2>任务管理</h2><p>查看和提交学习任务</p></div>${list.length ? `<div class="task-list">${list.map(item => { let status = item.my_submission?.status || 'pending'; const isExpired = item.deadline && new Date(item.deadline) < new Date(); if (status === 'pending' && isExpired) status = 'expired'; return `<div class="task-item"><div class="task-info"><h4>${item.title}</h4><div class="task-meta"><span><i class="fas fa-user"></i> ${item.creator_name}</span><span style="${isExpired ? 'color:#ef4444' : ''}"><i class="fas fa-clock"></i> 截止: ${item.deadline ? formatDate(item.deadline) : '无限制'}${isExpired && !item.my_submission?.status ? ' (已截止)' : ''}</span></div></div><div class="d-flex align-center gap-2"><span class="task-status status-${status}">${statusNames[status]}</span><a href="#/tasks/${item.id}" class="btn btn-sm btn-primary">查看详情</a></div></div>`; }).join('')}</div>` : '<div class="empty-state"><i class="fas fa-tasks"></i><p>暂无任务</p></div>'}`;
}

async function renderTaskDetailPage(taskId) {
    if (!state.user) { showToast('请先登录', 'error'); showLogin(); return; }
    if (state.user.role !== 'student') { showToast('任务管理仅对学生开放', 'error'); window.location.hash = '#/'; return; }
    const mainContent = document.getElementById('mainContent');
    const { data: task } = await Api.getTask(taskId);
    
    const hasSubmitted = task.my_submission && task.my_submission.status;
    const isGraded = task.my_submission?.status === 'graded';
    const isExpired = task.deadline && new Date(task.deadline) < new Date();
    const canSubmit = !hasSubmitted && !isExpired;
    
    let submitSection = '';
    if (isGraded) {
        submitSection = `
            <div style="padding:20px;background:rgba(16,185,129,0.1);border-radius:12px;margin-bottom:20px">
                <p style="font-size:1.5rem;font-weight:700;color:#10b981">${task.my_submission.score}/${task.max_score}</p>
                <p style="color:var(--text-secondary);margin-top:8px">反馈: ${task.my_submission.feedback || '无'}</p>
            </div>
            <div style="padding:16px;background:var(--bg-card);border-radius:12px;border:1px solid var(--border-light)">
                <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:8px">我的提交内容：</p>
                <p style="color:var(--text-secondary)">${task.my_submission.content || ''}</p>
            </div>`;
    } else if (hasSubmitted) {
        submitSection = `
            <div style="padding:20px;background:rgba(99,102,241,0.1);border-radius:12px;margin-bottom:20px;text-align:center">
                <i class="fas fa-check-circle" style="font-size:2rem;color:#6366f1;margin-bottom:10px"></i>
                <p style="color:#6366f1;font-weight:600">已提交，等待批阅</p>
            </div>
            <div style="padding:16px;background:var(--bg-card);border-radius:12px;border:1px solid var(--border-light)">
                <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:8px">我的提交内容：</p>
                <p style="color:var(--text-secondary)">${task.my_submission.content || ''}</p>
            </div>`;
    } else if (isExpired) {
        submitSection = `
            <div style="padding:20px;background:rgba(239,68,68,0.1);border-radius:12px;text-align:center">
                <i class="fas fa-times-circle" style="font-size:2rem;color:#ef4444;margin-bottom:10px"></i>
                <p style="color:#ef4444;font-weight:600">任务已截止，无法提交</p>
                <p style="color:var(--text-muted);margin-top:8px;font-size:0.9rem">截止时间: ${formatDate(task.deadline)}</p>
            </div>`;
    } else {
        submitSection = `
            <form onsubmit="submitTaskForm(event, ${taskId})">
                <div class="form-group">
                    <label>提交内容</label>
                    <textarea name="content" rows="8" placeholder="请输入作业内容..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">提交作业</button>
            </form>`;
    }
    
    mainContent.innerHTML = `
        <a href="#/tasks" style="color:var(--text-muted)"><i class="fas fa-arrow-left"></i> 返回任务列表</a>
        <h2 class="mt-1 mb-3">${task.title}</h2>
        <div class="grid grid-2">
            <div class="card">
                <div class="card-header"><i class="fas fa-file-alt"></i> 任务内容</div>
                <div class="card-body">
                    <div style="color:var(--text-secondary);line-height:1.8;margin-bottom:24px">${task.content}</div>
                    <div style="display:flex;flex-direction:column;gap:12px;padding:20px;background:rgba(99,102,241,0.05);border-radius:12px;border:1px solid var(--border-light)">
                        <div style="display:flex;align-items:center;gap:10px;color:var(--text-muted)">
                            <i class="fas fa-user" style="width:16px;text-align:center"></i>
                            <span>发布者: ${task.creator_name}</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;color:${isExpired ? '#ef4444' : 'var(--text-muted)'}">
                            <i class="fas fa-clock" style="width:16px;text-align:center"></i>
                            <span>截止: ${task.deadline ? formatDate(task.deadline) : '无限制'}${isExpired ? ' (已截止)' : ''}</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;color:var(--text-muted)">
                            <i class="fas fa-star" style="width:16px;text-align:center"></i>
                            <span>满分: ${task.max_score}分</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><i class="fas fa-paper-plane"></i> 我的提交</div>
                <div class="card-body">${submitSection}</div>
            </div>
        </div>
    `;
}

async function submitTaskForm(event, taskId) {
    event.preventDefault();
    const content = event.target.content.value;
    if (!content.trim()) { showToast('请输入提交内容', 'error'); return; }
    try { await Api.submitTask(taskId, content); showToast('提交成功'); renderTaskDetailPage(taskId); } catch (error) { showToast(error.message, 'error'); }
}


async function renderForumPage(categoryId) {
    const mainContent = document.getElementById('mainContent');
    try {
        const { data: categories } = await Api.getForumCategories();
        if (!categoryId || categoryId === 'undefined') {
            mainContent.innerHTML = `<div class="page-header"><h2>交流论坛</h2><p>按知识点分区讨论</p></div>${categories.length ? `<div class="grid grid-2">${categories.map(cat => `<div class="forum-category" onclick="window.location.hash='#/forum/${cat.id}'"><div class="forum-category-icon"><i class="fas ${cat.icon || 'fa-comments'}"></i></div><div class="forum-category-info"><h4>${cat.name}</h4><p>${cat.description || ''}</p><small style="color:var(--text-muted)">${cat.post_count || 0} 个帖子</small></div></div>`).join('')}</div>` : '<div class="empty-state"><i class="fas fa-comments"></i><p>暂无论坛分区</p></div>'}`;
        } else {
            const category = categories.find(c => c.id == categoryId);
            const { data } = await Api.getForumPosts({ category_id: categoryId, pageSize: 20 });
            const { list } = data;
            mainContent.innerHTML = `<div class="d-flex justify-between align-center mb-3"><div><a href="#/forum" style="color:var(--text-muted)"><i class="fas fa-arrow-left"></i> 返回分区</a><h2 class="mt-1">${category?.name || '论坛'}</h2></div>${state.user ? `<button class="btn btn-primary" onclick="showCreatePostModal(${categoryId})"><i class="fas fa-plus"></i> 发帖</button>` : ''}</div>${list.length ? `<div class="post-list">${list.map(post => `<div class="post-item" onclick="window.location.hash='#/forum/post/${post.id}'"><div class="post-header"><div class="post-title">${parseInt(post.is_top) ? '<span class="post-tag" style="background:rgba(239,68,68,0.2);color:#ef4444">置顶</span>' : ''}${post.title}</div></div><div class="post-content">${(post.content || '').substring(0, 120)}...</div><div class="post-footer"><div class="post-author"><span>${post.author_name || '匿名'}</span><span style="color:var(--text-muted)">${formatDate(post.created_at)}</span></div><div class="post-stats"><span><i class="fas fa-eye"></i> ${post.view_count || 0}</span><span><i class="fas fa-comment"></i> ${post.reply_count || 0}</span></div></div></div>`).join('')}</div>` : '<div class="empty-state"><i class="fas fa-comments"></i><p>暂无帖子，快来发表第一篇吧！</p></div>'}`;
        }
    } catch (error) {
        mainContent.innerHTML = `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败: ${error.message}</p></div>`;
    }
}

async function renderPostDetailPage(postId) {
    const mainContent = document.getElementById('mainContent');
    try {
        const { data: post } = await Api.getForumPost(postId);
        mainContent.innerHTML = `<a href="#/forum/${post.category_id}" style="color:var(--text-muted)"><i class="fas fa-arrow-left"></i> 返回列表</a><div class="card mt-2 mb-3"><div class="card-body"><h2 style="margin-bottom:16px">${post.title}</h2><div class="d-flex align-center gap-2 mb-3" style="color:var(--text-muted)"><span>${post.author_name || '匿名'}</span><span>${formatDate(post.created_at)}</span><span><i class="fas fa-eye"></i> ${post.view_count || 0}</span></div><div style="color:var(--text-secondary);line-height:1.8">${post.content}</div></div></div><h4 style="margin-bottom:16px">回复 (${post.replies?.length || 0})</h4>${post.replies?.length ? `<div class="replies-list">${post.replies.map(reply => `<div class="card mb-2"><div class="card-body"><div class="d-flex align-center gap-2 mb-2"><span>${reply.author_name || '匿名'}</span><span style="color:var(--text-muted)">${formatDate(reply.created_at)}</span></div><p style="color:var(--text-secondary)">${reply.content}</p></div></div>`).join('')}</div>` : '<p style="color:var(--text-muted)">暂无回复</p>'}${state.user ? `<div class="card mt-3"><div class="card-body"><form onsubmit="submitReply(event, ${postId})"><div class="form-group"><textarea name="content" rows="4" placeholder="写下你的回复..."></textarea></div><button type="submit" class="btn btn-primary">发表回复</button></form></div></div>` : '<div class="card mt-3"><div class="card-body text-center"><p style="color:var(--text-muted)">请先登录后发表回复</p><button class="btn btn-primary mt-2" onclick="showLogin()">立即登录</button></div></div>'}`;
    } catch (error) {
        mainContent.innerHTML = `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>加载失败: ${error.message}</p></div>`;
    }
}

async function submitReply(event, postId) {
    event.preventDefault();
    const content = event.target.content.value;
    if (!content.trim()) { showToast('请输入回复内容', 'error'); return; }
    try { await Api.replyPost(postId, content); showToast('回复成功'); renderPostDetailPage(postId); } catch (error) { showToast(error.message, 'error'); }
}

async function renderProfilePage() {
    if (!state.user) { window.location.hash = '#/'; return; }
    const mainContent = document.getElementById('mainContent');
    const { data: user } = await Api.getProfile();
    const roleNames = { admin: '管理员', teacher: '教师', mentor: '企业导师', student: '学生' };
    mainContent.innerHTML = `<div class="profile-header"><div class="profile-avatar">${(user.real_name || user.username)[0]}</div><div class="profile-info"><h2>${user.real_name || user.username}</h2><p><i class="fas fa-user-tag"></i> ${roleNames[user.role]}</p><p><i class="fas fa-envelope"></i> ${user.email || '未设置邮箱'}</p></div></div><div class="grid grid-2"><div class="card"><div class="card-header"><i class="fas fa-edit"></i> 修改资料</div><div class="card-body"><form onsubmit="updateProfileForm(event)"><div class="form-group"><label>真实姓名</label><input type="text" name="real_name" value="${user.real_name || ''}"></div><div class="form-group"><label>邮箱</label><input type="email" name="email" value="${user.email || ''}"></div><div class="form-group"><label>手机</label><input type="tel" name="phone" value="${user.phone || ''}"></div><button type="submit" class="btn btn-primary">保存修改</button></form></div></div><div class="card"><div class="card-header"><i class="fas fa-lock"></i> 修改密码</div><div class="card-body"><form onsubmit="changePasswordForm(event)"><div class="form-group"><label>原密码</label><input type="password" name="old_password" required></div><div class="form-group"><label>新密码</label><input type="password" name="new_password" required></div><div class="form-group"><label>确认新密码</label><input type="password" name="confirm_password" required></div><button type="submit" class="btn btn-primary">修改密码</button></form></div></div></div>`;
}

async function updateProfileForm(event) {
    event.preventDefault();
    const form = event.target;
    try { await Api.updateProfile({ real_name: form.real_name.value, email: form.email.value, phone: form.phone.value }); showToast('更新成功'); } catch (error) { showToast(error.message, 'error'); }
}

async function changePasswordForm(event) {
    event.preventDefault();
    const form = event.target;
    if (form.new_password.value !== form.confirm_password.value) { showToast('两次输入的密码不一致', 'error'); return; }
    try { await Api.changePassword(form.old_password.value, form.new_password.value); showToast('密码修改成功'); form.reset(); } catch (error) { showToast(error.message, 'error'); }
}

async function handleLogin(event) {
    event.preventDefault();
    const form = event.target;
    try {
        const { data } = await Api.login(form.username.value, form.password.value);
        Api.setToken(data.token); Api.setUser(data.user); state.user = data.user;
        closeModal('loginModal'); updateNavUser(); showToast('登录成功'); window.location.hash = '#/';
    } catch (error) { showToast(error.message, 'error'); }
}

async function handleRegister(event) {
    event.preventDefault();
    const form = event.target;
    try {
        await Api.register({ username: form.username.value, password: form.password.value, real_name: form.real_name.value, role: form.role.value });
        closeModal('registerModal'); showToast('注册成功，请登录'); showLogin();
    } catch (error) { showToast(error.message, 'error'); }
}

function logout() { Api.removeToken(); state.user = null; updateNavUser(); showToast('已退出登录'); window.location.hash = '#/'; }
function showLogin() { closeModal('registerModal'); document.getElementById('loginModal').classList.add('show'); }
function showRegister() { closeModal('loginModal'); document.getElementById('registerModal').classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
function toggleDropdown(el) { const menu = el.nextElementSibling; menu.classList.toggle('show'); setTimeout(() => document.addEventListener('click', function close(e) { if (!el.contains(e.target)) { menu.classList.remove('show'); document.removeEventListener('click', close); } }), 0); }

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('zh-CN', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' });
}

async function downloadResource(id) {
    if (!state.user) { showToast('请先登录', 'error'); showLogin(); return; }
    try {
        const { data } = await Api.downloadResource(id);
        // 直接下载文件
        if (data.download_url) {
            const a = document.createElement('a');
            a.href = data.download_url;
            a.download = data.filename || 'download';
            a.target = '_blank';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            showToast('开始下载: ' + (data.filename || '文件'));
        } else {
            showToast('下载链接不可用', 'error');
        }
    } catch (error) { showToast(error.message, 'error'); }
}

function confirmDownload(btn, url, filename) {
    btn.closest('.modal').remove();
    // 触发下载
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.target = '_blank';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    showToast('开始下载');
}

async function completeCase(caseId) {
    try {
        const { data } = await Api.completeCase(caseId);
        // 显示成绩弹窗
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.id = 'resultModal';
        modal.innerHTML = `<div class="modal-content" style="text-align:center"><div class="modal-header"><h3>🎉 案例学习完成</h3><span class="modal-close" onclick="this.closest('.modal').remove();window.location.hash='#/cases'">&times;</span></div><div class="modal-body"><div style="font-size:4rem;margin-bottom:20px">🏆</div><div style="font-size:2.5rem;font-weight:700;color:#10b981;margin-bottom:10px">${data.score} 分</div><div style="color:var(--text-secondary);margin-bottom:20px">正确率: ${data.accuracy}%</div><div class="stats-grid" style="grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px"><div style="padding:16px;background:var(--bg-card);border-radius:12px"><div style="font-size:1.5rem;font-weight:600">${data.answered_count}</div><div style="color:var(--text-muted);font-size:0.85rem">已答题</div></div><div style="padding:16px;background:var(--bg-card);border-radius:12px"><div style="font-size:1.5rem;font-weight:600;color:#10b981">${data.correct_count}</div><div style="color:var(--text-muted);font-size:0.85rem">正确</div></div><div style="padding:16px;background:var(--bg-card);border-radius:12px"><div style="font-size:1.5rem;font-weight:600;color:#ef4444">${data.answered_count - data.correct_count}</div><div style="color:var(--text-muted);font-size:0.85rem">错误</div></div></div><button class="btn btn-primary btn-lg" onclick="this.closest('.modal').remove();window.location.hash='#/cases'">返回案例列表</button></div></div>`;
        document.body.appendChild(modal);
    } catch (error) {
        showToast(error.message, 'error');
    }
}

// 重新学习案例（重置进度）
async function restartCase(caseId) {
    if (!confirm('确定要重新学习此案例吗？当前进度和成绩将被重置。')) return;
    try {
        await Api.resetCaseProgress(caseId);
        showToast('已重置，开始重新学习');
        state.caseAnswers[caseId] = {}; // 清空本地答案缓存
        window.location.hash = `#/cases/${caseId}/1`;
    } catch (error) {
        showToast(error.message || '重置失败', 'error');
    }
}

function showCreatePostModal(categoryId) {
    const modal = document.createElement('div');
    modal.className = 'modal show'; modal.id = 'createPostModal';
    modal.innerHTML = `<div class="modal-content"><div class="modal-header"><h3>发表帖子</h3><span class="modal-close" onclick="this.closest('.modal').remove()">&times;</span></div><div class="modal-body"><form onsubmit="createPost(event, ${categoryId})"><div class="form-group"><label>标题</label><input type="text" name="title" required placeholder="请输入帖子标题"></div><div class="form-group"><label>内容</label><textarea name="content" rows="6" required placeholder="请输入帖子内容"></textarea></div><button type="submit" class="btn btn-primary btn-block">发布</button></form></div></div>`;
    document.body.appendChild(modal);
}

async function createPost(event, categoryId) {
    event.preventDefault();
    const form = event.target;
    try { await Api.createPost({ category_id: categoryId, title: form.title.value, content: form.content.value }); document.getElementById('createPostModal').remove(); showToast('发布成功'); renderForumPage(categoryId); } catch (error) { showToast(error.message, 'error'); }
}

// 移动端菜单切换
function toggleMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    navMenu.classList.toggle('show');
}

// 点击导航项后自动关闭移动端菜单
document.addEventListener('click', (e) => {
    const navMenu = document.getElementById('navMenu');
    const navToggle = document.getElementById('navToggle');
    if (e.target.closest('.nav-item')) {
        navMenu.classList.remove('show');
    }
    // 点击菜单外部区域关闭菜单
    if (!e.target.closest('.nav-menu') && !e.target.closest('.nav-toggle') && navMenu.classList.contains('show')) {
        navMenu.classList.remove('show');
    }
});
