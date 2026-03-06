// ── SchoolHub API Client ──────────────────────────────────────────────────────
const API_BASE = 'http://localhost:8000/api';

const api = {
  _getHeaders() {
    const token = localStorage.getItem('schoolhub_token');
    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    if (token) headers['Authorization'] = `Bearer ${token}`;
    return headers;
  },

  _loginUrl() {
    // Works from any depth in the frontend folder
    const depth = location.pathname.split('/').filter(Boolean).length;
    const adminDepth = location.pathname.includes('/admin/') ? 2 : 0;
    if (adminDepth) return '../index.html';
    return 'index.html';
  },

  async _request(method, path, body = null) {
    const opts = { method, headers: this._getHeaders() };
    if (body) opts.body = JSON.stringify(body);

    let res;
    try {
      res = await fetch(API_BASE + path, opts);
    } catch (e) {
      throw new Error('Cannot reach the server. Is Laravel running on port 8000?');
    }

    if (res.status === 401) {
      localStorage.removeItem('schoolhub_token');
      localStorage.removeItem('schoolhub_user');
      window.location.href = this._loginUrl();
      return;
    }

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
      const msg = data.message || Object.values(data.errors || {})[0]?.[0] || `HTTP ${res.status}`;
      throw new Error(msg);
    }

    return data;
  },

  get:  (path)        => api._request('GET',    path),
  post: (path, body)  => api._request('POST',   path, body),
  put:  (path, body)  => api._request('PUT',    path, body),
  del:  (path)        => api._request('DELETE', path),
};
