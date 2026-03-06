// ── Admin Shared Logic ────────────────────────────────────────────────────────
// Called by each admin page's inline script after this file loads.

// ── Admin Dashboard ───────────────────────────────────────────────────────────
async function initAdminDashboard() {
  const user = checkAuth('admin');
  if (!user) return;
  renderSidebar('analytics');

  const hour  = new Date().getHours();
  const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  document.getElementById('adminWelcome').textContent = `${greet}, ${user.name.split(' ')[0]}!`;
  document.getElementById('adminSub').textContent     = `${user.school?.name ?? 'School'} · Analytics Overview`;

  try {
    const res = await api.get('/admin/analytics');
    const s   = res.summary;

    document.getElementById('aStudents').textContent = s.total_students;
    document.getElementById('aRevenue').textContent  = formatRand(s.total_revenue);
    document.getElementById('aOrders').textContent   = s.total_orders;

    const top = res.top_sellers?.[0];
    document.getElementById('aTopSeller').textContent = top ? top.user?.name?.split(' ')[0] ?? '—' : '—';

    // Top sellers table
    const levelEmoji = { bronze: '🥉', silver: '🥈', gold: '🥇' };
    document.getElementById('topSellersTable').innerHTML = (res.top_sellers ?? []).map((s, i) => `
      <tr>
        <td style="color:var(--muted)">${i + 1}</td>
        <td style="font-weight:500">${escapeHtml(s.user?.name ?? '—')}</td>
        <td>${levelEmoji[s.seller_level] ?? ''} <span style="text-transform:capitalize">${s.seller_level}</span></td>
        <td style="color:var(--accent)">${s.total_sales}</td>
        <td>${Number(s.seller_rating).toFixed(1)} ★</td>
      </tr>`).join('') || `<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px">No data yet</td></tr>`;

    // Recent orders
    const orders = res.recent_orders ?? [];
    document.getElementById('recentOrders').innerHTML = orders.length
      ? orders.slice(0, 6).map((o, i) => `
          <div class="tx-item" ${i === Math.min(orders.length, 6) - 1 ? 'style="border:none"' : ''}>
            <div class="tx-icon in">🧾</div>
            <div class="tx-info">
              <div class="tx-name">${escapeHtml(o.product?.name ?? 'Product')} × ${o.quantity}</div>
              <div class="tx-date">${escapeHtml(o.buyer?.name ?? '—')} → ${escapeHtml(o.seller?.user?.name ?? '—')} · ${timeAgo(o.created_at)}</div>
            </div>
            <div>
              <div class="tx-amount in">+${formatRand(o.total_amount)}</div>
              <span class="status-pill ${getStatusClass(o.status)}" style="font-size:10px">${o.status}</span>
            </div>
          </div>`).join('')
      : '<div class="empty-state"><div class="empty-icon">🧾</div><p>No orders yet</p></div>';

  } catch (e) {
    toast(e.message, 'error');
  }
}

// ── Students Page ─────────────────────────────────────────────────────────────
let allStudents   = [];
let studentPage   = 1;
const STU_PER_PAGE = 15;

async function initStudentsPage() {
  const user = checkAuth('admin');
  if (!user) return;
  renderSidebar('students');
  loadStudents();
}

async function loadStudents() {
  try {
    const res = await api.get('/admin/students');
    allStudents = res.data ?? [];
    renderStudentsTable();
  } catch (e) {
    toast(e.message, 'error');
  }
}

function filterStudents() {
  studentPage = 1;
  renderStudentsTable();
}

function renderStudentsTable() {
  const search   = (document.getElementById('studentSearch')?.value ?? '').toLowerCase();
  const filtered = search
    ? allStudents.filter(s => s.user?.name?.toLowerCase().includes(search) || s.student_number?.includes(search))
    : allStudents;

  const pages = Math.ceil(filtered.length / STU_PER_PAGE);
  const slice = filtered.slice((studentPage - 1) * STU_PER_PAGE, studentPage * STU_PER_PAGE);
  const levelEmoji = { bronze: '🥉', silver: '🥈', gold: '🥇' };

  document.getElementById('studentsTable').innerHTML = slice.length
    ? slice.map(s => `
        <tr>
          <td>
            <div style="font-weight:500">${escapeHtml(s.user?.name ?? '—')}</div>
            <div style="font-size:11px;color:var(--muted)">${escapeHtml(s.user?.email ?? '')}</div>
          </td>
          <td style="font-family:monospace;font-size:12px;color:var(--muted)">${s.student_number}</td>
          <td>${escapeHtml(s.grade)}${s.class ? ' ' + escapeHtml(s.class) : ''}</td>
          <td>${levelEmoji[s.seller_level] ?? ''} <span style="text-transform:capitalize">${s.seller_level}</span></td>
          <td style="color:var(--accent)">${s.total_sales}</td>
          <td>${formatRand(s.wallet?.balance ?? 0)}</td>
          <td>${s.is_verified ? '<span class="status-pill status-active">Verified</span>' : '<span class="status-pill status-low">Pending</span>'}</td>
          <td>
            <button class="btn btn-danger btn-sm" onclick="deactivateStudent(${s.id})">Deactivate</button>
          </td>
        </tr>`).join('')
    : `<tr><td colspan="8"><div class="empty-state"><div class="empty-icon">👥</div><p>No students found.</p></div></td></tr>`;

  // Pagination
  if (pages > 1) {
    let pHtml = '';
    for (let p = 1; p <= pages; p++) {
      pHtml += `<button class="${p === studentPage ? 'active' : ''}" onclick="goStudentPage(${p})">${p}</button>`;
    }
    document.getElementById('studentPagination').innerHTML = pHtml;
  } else {
    document.getElementById('studentPagination').innerHTML = '';
  }
}

function goStudentPage(p) {
  studentPage = p;
  renderStudentsTable();
}

async function registerStudent() {
  const name     = document.getElementById('rName').value.trim();
  const email    = document.getElementById('rEmail').value.trim();
  const grade    = document.getElementById('rGrade').value.trim();
  const cls      = document.getElementById('rClass').value.trim();
  const phone    = document.getElementById('rPhone').value.trim();
  const password = document.getElementById('rPassword').value;

  if (!name || !email || !grade || !password) {
    toast('Name, email, grade and password are required.', 'error');
    return;
  }
  if (password.length < 8) {
    toast('Password must be at least 8 characters.', 'error');
    return;
  }

  try {
    await api.post('/admin/students', { name, email, grade, class: cls, phone, password });
    closeModal('regModal');
    toast(`Student ${name} registered successfully!`);
    ['rName','rEmail','rGrade','rClass','rPhone','rPassword'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    loadStudents();
  } catch (e) {
    toast(e.message, 'error');
  }
}

async function deactivateStudent(id) {
  if (!confirm('Deactivate this student account?')) return;
  try {
    await api.del(`/admin/students/${id}`);
    toast('Student deactivated.');
    loadStudents();
  } catch (e) {
    toast(e.message, 'error');
  }
}

// ── Events Page ───────────────────────────────────────────────────────────────
let allAdminEvents = [];

async function initEventsPage() {
  const user = checkAuth('admin');
  if (!user) return;
  renderSidebar('events');
  loadAdminEvents();

  // Pre-fill today's date
  const today = new Date().toISOString().split('T')[0];
  const dateEl = document.getElementById('eDate');
  if (dateEl) dateEl.value = today;
}

async function loadAdminEvents() {
  try {
    const res = await api.get('/admin/events');
    allAdminEvents = res.events ?? [];
    renderEventsTable(allAdminEvents);
  } catch (e) {
    toast(e.message, 'error');
  }
}

function filterEvents() {
  const type = document.getElementById('typeFilter').value;
  const filtered = type ? allAdminEvents.filter(e => e.type === type) : allAdminEvents;
  renderEventsTable(filtered);
}

function renderEventsTable(events) {
  document.getElementById('eventsTable').innerHTML = events.length
    ? events.map(e => {
        const synced = !!e.calcom_event_id;
        return `
          <tr>
            <td>
              <div style="font-weight:500">${escapeHtml(e.title)}</div>
              ${e.description ? `<div style="font-size:11px;color:var(--muted)">${escapeHtml(e.description)}</div>` : ''}
            </td>
            <td style="color:var(--muted)">${formatDate(e.event_date)}</td>
            <td style="color:var(--muted);font-size:12px">${e.start_time ? formatTime(e.start_time) : '—'}${e.end_time ? ' – ' + formatTime(e.end_time) : ''}</td>
            <td style="color:var(--muted);font-size:12px">${escapeHtml(e.location ?? '—')}</td>
            <td><span class="event-tag ${getTagClass(e.type)}">${capitalize(e.type)}</span></td>
            <td>
              <span class="status-pill ${synced ? 'status-synced' : 'status-unsynced'}" style="font-size:10px">
                ${synced ? '● Synced' : '○ Not synced'}
              </span>
            </td>
            <td style="display:flex;gap:6px;flex-wrap:wrap">
              <button class="btn btn-secondary btn-sm" onclick="syncEvent(${e.id})" title="Sync to Cal.com">📆 Sync</button>
              <button class="btn btn-danger btn-sm" onclick="deleteEvent(${e.id})">Delete</button>
            </td>
          </tr>`;
      }).join('')
    : `<tr><td colspan="7"><div class="empty-state"><div class="empty-icon">📅</div><p>No events yet. Create your first one!</p></div></td></tr>`;
}

async function createEvent() {
  const title    = document.getElementById('eTitle').value.trim();
  const date     = document.getElementById('eDate').value;
  const type     = document.getElementById('eType').value;
  const start    = document.getElementById('eStart').value || null;
  const end      = document.getElementById('eEnd').value || null;
  const location = document.getElementById('eLocation').value.trim() || null;
  const desc     = document.getElementById('eDesc').value.trim() || null;

  if (!title || !date) { toast('Title and date are required.', 'error'); return; }

  try {
    await api.post('/admin/events', {
      title, event_date: date, type,
      start_time: start, end_time: end, location, description: desc,
    });
    closeModal('eventModal');
    toast('Event created and synced to Cal.com!');
    ['eTitle','eDate','eStart','eEnd','eLocation','eDesc'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    loadAdminEvents();
  } catch (e) {
    toast(e.message, 'error');
  }
}

async function syncEvent(id) {
  try {
    const res = await api.post(`/admin/events/${id}/sync-calendar`);
    toast(res.message ?? 'Synced!');
    loadAdminEvents();
  } catch (e) {
    toast(e.message, 'error');
  }
}

async function deleteEvent(id) {
  if (!confirm('Delete this event? It will also be cancelled on Cal.com.')) return;
  try {
    await api.del(`/admin/events/${id}`);
    toast('Event deleted.');
    loadAdminEvents();
  } catch (e) {
    toast(e.message, 'error');
  }
}
