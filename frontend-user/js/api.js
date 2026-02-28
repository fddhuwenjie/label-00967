const API_BASE = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' 
    ? '/api' 
    : window.location.origin + '/api';

class Api {
    static getToken() { return localStorage.getItem('token'); }
    static setToken(token) { localStorage.setItem('token', token); }
    static removeToken() { localStorage.removeItem('token'); localStorage.removeItem('user'); }
    static getUser() { const u = localStorage.getItem('user'); return u ? JSON.parse(u) : null; }
    static setUser(user) { localStorage.setItem('user', JSON.stringify(user)); }

    static async request(url, options = {}) {
        const token = this.getToken();
        const headers = { 'Content-Type': 'application/json', ...options.headers };
        if (token) headers['Authorization'] = `Bearer ${token}`;
        const response = await fetch(`${API_BASE}${url}`, { ...options, headers });
        const data = await response.json();
        if (data.code === 401) { this.removeToken(); throw new Error('请先登录'); }
        if (data.code !== 0) throw new Error(data.message || '请求失败');
        return data;
    }

    static get(url, params = {}) {
        const qs = new URLSearchParams(params).toString();
        return this.request(qs ? `${url}?${qs}` : url, { method: 'GET' });
    }
    static post(url, data = {}) { return this.request(url, { method: 'POST', body: JSON.stringify(data) }); }

    static login(username, password) { return this.post('/auth/login', { username, password }); }
    static register(data) { return this.post('/auth/register', data); }
    static getProfile() { return this.get('/auth/profile'); }
    static updateProfile(data) { return this.post('/auth/update-profile', data); }
    static changePassword(old_password, new_password) { return this.post('/auth/change-password', { old_password, new_password }); }
    static getResources(params = {}) { return this.get('/resources', params); }
    static getResource(id) { return this.get('/resources/show', { id }); }
    static downloadResource(id) { return this.get('/resources/download', { id }); }
    static previewResource(id) { return this.get('/resources/preview', { id }); }
    static saveResourceProgress(resource_id, progress) { return this.post('/resources/save-progress', { resource_id, progress }); }
    static favoriteResource(resource_id) { return this.post('/resources/favorite', { resource_id }); }
    static getFavorites(params = {}) { return this.get('/resources/favorites', params); }
    static getKnowledgePoints() { return this.get('/knowledge'); }
    static getCases(params = {}) { return this.get('/cases', params); }
    static getCase(id) { return this.get('/cases/show', { id }); }
    static getCaseStage(case_id, stage_order) { return this.get('/cases/stage', { case_id, stage_order }); }
    static submitDecision(case_id, decision_id, selected_option) { return this.post('/cases/submit-decision', { case_id, decision_id, selected_option }); }
    static completeCase(case_id) { return this.post('/cases/complete', { case_id }); }
    static resetCaseProgress(case_id) { return this.post('/cases/reset-progress', { case_id }); }
    static getCaseProgress(case_id) { return this.get('/cases/progress', { case_id }); }
    static getTasks(params = {}) { return this.get('/tasks', params); }
    static getTask(id) { return this.get('/tasks/show', { id }); }
    static submitTask(task_id, content) { return this.post('/tasks/submit', { task_id, content }); }
    static getForumCategories() { return this.get('/forum/categories'); }
    static getForumPosts(params = {}) { return this.get('/forum/posts', params); }
    static getForumPost(id) { return this.get('/forum/post', { id }); }
    static createPost(data) { return this.post('/forum/create-post', data); }
    static replyPost(post_id, content) { return this.post('/forum/reply', { post_id, content }); }
    static getDashboard() { return this.get('/stats/dashboard'); }
}
