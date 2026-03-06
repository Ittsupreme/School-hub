// ── SchoolHub App Utilities ───────────────────────────────────────────────────

// ── Auth guard ────────────────────────────────────────────────────────────────
function checkAuth(requiredRole = null) {
  const token = localStorage.getItem('schoolhub_token');
  const user  = JSON.parse(localStorage.getItem('schoolhub_user') || 'null');
  const isAdmin = location.pathname.includes('/admin/');

  if (!token || !user) {
    window.location.href = isAdmin ? '../index.html' : 'index.html';
    return null;
  }
  if (requiredRole && user.role !== requiredRole) {
    window.location.href = isAdmin ? '../index.html' : 'index.html';
    return null;
  }
  return user;
}

function logout() {
  api.post('/auth/logout').catch(() => {});
  localStorage.removeItem('schoolhub_token');
  localStorage.removeItem('schoolhub_user');
  const isAdmin = location.pathname.includes('/admin/');
  window.location.href = isAdmin ? '../index.html' : 'index.html';
}

// ── Sidebar ───────────────────────────────────────────────────────────────────
function renderSidebar(activePage) {
  const user    = JSON.parse(localStorage.getItem('schoolhub_user') || '{}');
  const student = user.student;
  const isAdmin = user.role === 'admin';
  const root    = location.pathname.includes('/admin/') ? '../' : '';

  const initials = user.name
    ? user.name.split(' ').map(w => w[0]).join('').slice(0, 2)
    : 'SH';

  const roleLabel = isAdmin
    ? 'School Admin'
    : `${student?.grade ?? 'Student'} · ${student?.seller_level ? capitalize(student.seller_level) + ' Seller' : 'Student'}`;

  const studentNav = `
    <nav class="nav-section">
      <div class="nav-label">Main</div>
      <a class="nav-item ${activePage==='dashboard'?'active':''}" href="${root}dashboard.html">
        <span class="icon">⬡</span><span>Dashboard</span>
      </a>
      <a class="nav-item ${activePage==='store'?'active':''}" href="${root}store.html">
        <span class="icon">🛍</span><span>My Store</span>
      </a>
      <a class="nav-item ${activePage==='calendar'?'active':''}" href="${root}calendar.html">
        <span class="icon">📅</span><span>Calendar</span>
      </a>
      <a class="nav-item ${activePage==='wallet'?'active':''}" href="${root}wallet.html">
        <span class="icon">💳</span><span>Wallet</span>
      </a>
    </nav>
    <nav class="nav-section">
      <div class="nav-label">Account</div>
      <a class="nav-item ${activePage==='profile'?'active':''}" href="${root}profile.html">
        <span class="icon">👤</span><span>Profile</span>
      </a>
      <a class="nav-item" href="#" onclick="logout();return false;">
        <span class="icon">⬡</span><span>Logout</span>
      </a>
    </nav>`;

  const adminNav = `
    <nav class="nav-section">
      <div class="nav-label">Admin</div>
      <a class="nav-item ${activePage==='analytics'?'active':''}" href="${root}admin/index.html">
        <span class="icon">📊</span><span>Analytics</span>
      </a>
      <a class="nav-item ${activePage==='students'?'active':''}" href="${root}admin/students.html">
        <span class="icon">👥</span><span>Students</span>
      </a>
      <a class="nav-item ${activePage==='events'?'active':''}" href="${root}admin/events.html">
        <span class="icon">📅</span><span>Events</span>
      </a>
    </nav>
    <nav class="nav-section">
      <div class="nav-label">Account</div>
      <a class="nav-item" href="#" onclick="logout();return false;">
        <span class="icon">⬡</span><span>Logout</span>
      </a>
    </nav>`;

  const html = `
    <div class="logo">
      <div class="logo-mark">SchoolHub</div>
      <div class="logo-sub">${isAdmin ? 'Admin Portal' : 'Student Portal'}</div>
    </div>
    ${isAdmin ? adminNav : studentNav}
    <div class="user-card">
      <div class="avatar">${initials}</div>
      <div class="user-info">
        <div class="user-name">${user.name ?? 'User'}</div>
        <div class="user-role">${roleLabel}</div>
      </div>
    </div>`;

  const sidebar = document.getElementById('sidebar');
  if (sidebar) sidebar.innerHTML = html;
}

// ── Chatbot widget ────────────────────────────────────────────────────────────
function renderChatbot() {
  const user = JSON.parse(localStorage.getItem('schoolhub_user') || '{}');

  const html = `
    <button class="chatbot-btn" id="chatbotBtn" title="AI Assistant">💬</button>
    <div class="chatbot-panel" id="chatbotPanel">
      <div class="chatbot-header">
        <div class="bot-avatar">🤖</div>
        <div>
          <div class="bot-name">SchoolHub AI</div>
          <div class="bot-status">● Online</div>
        </div>
        <button class="chatbot-close" id="chatbotClose">✕</button>
      </div>
      <div class="chatbot-messages" id="chatMessages">
        <div class="chat-msg bot">
          <div class="chat-bubble">Hi ${user.name?.split(' ')[0] ?? 'there'}! 👋 I'm your SchoolHub assistant. Ask me anything about your store, wallet, or events!</div>
        </div>
      </div>
      <div class="chatbot-input">
        <input type="text" id="chatInput" placeholder="Ask anything…" />
        <button class="chatbot-send" id="chatSend">➤</button>
      </div>
    </div>`;

  const wrap = document.createElement('div');
  wrap.innerHTML = html;
  document.body.appendChild(wrap);

  const btn   = document.getElementById('chatbotBtn');
  const panel = document.getElementById('chatbotPanel');
  const close = document.getElementById('chatbotClose');
  const input = document.getElementById('chatInput');
  const send  = document.getElementById('chatSend');
  const msgs  = document.getElementById('chatMessages');

  btn.addEventListener('click', () => panel.classList.toggle('open'));
  close.addEventListener('click', () => panel.classList.remove('open'));

  async function sendMessage() {
    const text = input.value.trim();
    if (!text) return;
    input.value = '';

    appendMsg('user', text);

    // Typing indicator
    const typingId = 'typing-' + Date.now();
    msgs.insertAdjacentHTML('beforeend', `
      <div class="chat-msg bot" id="${typingId}">
        <div class="chat-bubble"><div class="typing-dots"><span></span><span></span><span></span></div></div>
      </div>`);
    msgs.scrollTop = msgs.scrollHeight;

    try {
      const res = await api.post('/chatbot/message', { message: text });
      document.getElementById(typingId)?.remove();
      appendMsg('bot', res.reply ?? 'No response.');
    } catch (e) {
      document.getElementById(typingId)?.remove();
      appendMsg('bot', 'Sorry, I had trouble connecting. Please try again.');
    }
  }

  function appendMsg(role, text) {
    msgs.insertAdjacentHTML('beforeend', `
      <div class="chat-msg ${role}">
        <div class="chat-bubble">${escapeHtml(text)}</div>
      </div>`);
    msgs.scrollTop = msgs.scrollHeight;
  }

  send.addEventListener('click', sendMessage);
  input.addEventListener('keydown', e => { if (e.key === 'Enter') sendMessage(); });
}

// ── Utilities ─────────────────────────────────────────────────────────────────
function formatRand(amount) {
  return 'R ' + Number(amount ?? 0).toLocaleString('en-ZA', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString('en-ZA', { day: 'numeric', month: 'short', year: 'numeric' });
}

function formatTime(timeStr) {
  if (!timeStr) return '';
  const [h, m] = timeStr.split(':');
  const date = new Date();
  date.setHours(+h, +m);
  return date.toLocaleTimeString('en-ZA', { hour: '2-digit', minute: '2-digit' });
}

function timeAgo(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  const now = new Date();
  const diff = now - d;
  const mins = Math.floor(diff / 60000);
  if (mins < 1) return 'Just now';
  if (mins < 60) return `${mins}m ago`;
  const hours = Math.floor(mins / 60);
  if (hours < 24) return `${hours}h ago`;
  const days = Math.floor(hours / 24);
  if (days === 1) return 'Yesterday';
  return formatDate(dateStr);
}

function capitalize(str) {
  return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function getTagClass(type) {
  return { sale: 'tag-sale', exam: 'tag-exam', holiday: 'tag-holiday', meeting: 'tag-meeting' }[type] ?? 'tag-other';
}

function getStatusClass(status) {
  return {
    active: 'status-active', low_stock: 'status-low', sold_out: 'status-sold',
    pending: 'status-pending', completed: 'status-completed', failed: 'status-failed',
  }[status] ?? '';
}

// ── Toast notifications ───────────────────────────────────────────────────────
function toast(message, type = 'success') {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const icon = type === 'success' ? '✓' : '✕';
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<span class="toast-icon">${icon}</span><span>${escapeHtml(message)}</span>`;
  container.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}

// ── Modal helpers ─────────────────────────────────────────────────────────────
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('show');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('show');
}

// Close modals on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('show');
  }
});
