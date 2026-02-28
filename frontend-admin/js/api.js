const API_BASE = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' 
    ? '/api' 
    : window.location.origin + '/api';

class Api {
    static getToken() { return localStorage.getItem('admin_token'); }
    static setToken(token) { localStorage.setItem('admin_token', token); }
    static removeToken() { localStorage.removeItem('admin_token'); localStorage.removeItem('admin_user'); }
    static getUser() { const u = localStorage.getItem('admin_user'); return u ? JSON.parse(u) : null; }
    static setUser(user) { localStorage.setItem('admin_user', JSON.stringify(user)); }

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

    static get(url, params = {}) { const qs = new URLSearchParams(params).toString(); return this.request(qs ? `${url}?${qs}` : url, { method: 'GET' }); }
    static post(url, data = {}) { return this.request(url, { method: 'POST', body: JSON.stringify(data) }); }

    static login(username, password) { return this.post('/auth/login', { username, password }); }
    static getProfile() { return this.get('/auth/profile'); }
    static getDashboard() { return this.get('/stats/dashboard'); }
    static getUsers(params = {}) { return this.get('/users', params); }
    static createUser(data) { return this.post('/users/create', data); }
    static updateUser(data) { return this.post('/users/update', data); }
    static deleteUser(id) { return this.get('/users/delete', { id }); }
    static getResources(params = {}) { return this.get('/resources', params); }
    static getTasks(params = {}) { return this.get('/tasks', params); }
    static createTask(data) { return this.post('/tasks/create', data); }
    static getSubmissions(task_id) { return this.get('/tasks/submissions', { task_id }); }
    static gradeSubmission(data) { return this.post('/tasks/grade', data); }
    static batchGradeSubmissions(data) { return this.post('/tasks/batch-grade', data); }
    static getForumPosts(params = {}) { return this.get('/forum/posts', params); }
    static getPendingPosts() { return this.get('/forum/pending'); }
    static auditPost(id, action) { return this.post('/forum/audit', { id, action }); }
    static auditReply(id, action) { return this.post('/forum/audit-reply', { id, action }); }
    static toggleTopPost(id) { return this.post('/forum/toggle-top', { id }); }
    static getClasses() { return this.get('/classes'); }
    static getClassStudents(class_id) { return this.get('/classes/students', { class_id }); }
    static getTaskClassReport(task_id, class_id) { return this.get('/tasks/class-report', { task_id, class_id }); }
    static getResourceReport() { return this.get('/resources/report'); }
}
