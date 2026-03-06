// ── Dashboard Page ────────────────────────────────────────────────────────────
const user = checkAuth('student');
if (user) {
  renderSidebar('dashboard');
  renderChatbot();
  loadDashboard();
}

async function loadDashboard() {
  // Welcome greeting
  const hour = new Date().getHours();
  const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  document.getElementById('welcomeMsg').textContent = `${greet}, ${user.name.split(' ')[0]}! 🎉`;

  // Load in parallel
  const [walletRes, eventsRes, txRes, profileRes] = await Promise.allSettled([
    api.get('/wallet/balance'),
    api.get('/calendar/events'),
    api.get('/wallet/transactions'),
    api.get('/student/profile'),
  ]);

  // Wallet
  if (walletRes.status === 'fulfilled') {
    const w = walletRes.value.wallet;
    document.getElementById('statBalance').textContent = formatRand(w.balance);
    document.getElementById('statEarned').textContent  = `Total earned: ${formatRand(w.total_earned)}`;
  }

  // Profile / store stats
  if (profileRes.status === 'fulfilled') {
    const s = profileRes.value.user?.student;
    if (s) {
      const products = profileRes.value.user?.student?.products ?? [];
      const active   = products.filter(p => p.status === 'active').length;
      document.getElementById('statProducts').textContent = active || s.total_sales || '—';
      document.getElementById('statSold').textContent     = `${s.total_sales} total sold`;
      document.getElementById('statRating').textContent   = s.seller_rating > 0 ? Number(s.seller_rating).toFixed(1) : '—';
      document.getElementById('statLevel').textContent    = capitalize(s.seller_level) + ' Seller';
    }
    document.getElementById('welcomeSub').textContent =
      `Seller ID: ${profileRes.value.user?.student?.student_number ?? '—'}`;
  }

  // Events
  if (eventsRes.status === 'fulfilled') {
    const events = eventsRes.value.events ?? [];
    const upcoming = events
      .filter(e => new Date(e.event_date) >= new Date())
      .slice(0, 3);

    document.getElementById('statEvents').textContent  = upcoming.length;
    document.getElementById('statNextEvent').textContent =
      upcoming[0] ? `Next: ${formatDate(upcoming[0].event_date)}` : 'No upcoming events';

    document.getElementById('upcomingEvents').innerHTML = upcoming.length
      ? upcoming.map(e => {
          const d = new Date(e.event_date);
          return `
            <div class="event-item">
              <div class="event-date-box">
                <div class="month">${d.toLocaleString('en',{month:'short'})}</div>
                <div class="day" style="color:var(--accent)">${d.getDate()}</div>
              </div>
              <div class="event-info">
                <div class="event-title">${escapeHtml(e.title)}</div>
                <div class="event-meta">${e.start_time ? formatTime(e.start_time) + ' · ' : ''}${escapeHtml(e.location ?? '')}</div>
              </div>
              <span class="event-tag ${getTagClass(e.type)}">${capitalize(e.type)}</span>
            </div>`;
        }).join('')
      : '<div class="empty-state"><div class="empty-icon">📅</div><p>No upcoming events</p></div>';
  }

  // Transactions & mini chart
  if (txRes.status === 'fulfilled') {
    const txs = txRes.value.data ?? [];
    renderMiniChart(txs);
    renderRecentTx(txs.slice(0, 4));
  }
}

function renderMiniChart(txs) {
  const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const dayTotals = new Array(7).fill(0);

  txs
    .filter(t => t.type === 'credit' && t.status === 'completed')
    .forEach(t => {
      const d = new Date(t.created_at);
      dayTotals[d.getDay()] += t.amount;
    });

  const max = Math.max(...dayTotals, 1);
  const today = new Date().getDay();

  const chart = document.getElementById('miniChart');
  chart.innerHTML = dayTotals.map((amt, i) => {
    const pct = Math.round((amt / max) * 90) + 10;
    const isToday = i === today;
    return `
      <div class="bar-wrap">
        <div class="bar" style="height:${pct}%;${isToday?'background:var(--accent)':''}"></div>
        <div class="bar-label">${days[i].charAt(0)}</div>
      </div>`;
  }).join('');

  const weekTotal = dayTotals.reduce((a, b) => a + b, 0);
  document.getElementById('weekTotal').textContent =
    weekTotal > 0 ? `${formatRand(weekTotal)} in credits this week` : 'No sales data yet';
}

function renderRecentTx(txs) {
  if (!txs.length) {
    document.getElementById('recentTx').innerHTML =
      '<div class="empty-state"><div class="empty-icon">💳</div><p>No transactions yet</p></div>';
    return;
  }
  document.getElementById('recentTx').innerHTML = txs.map((t, i) => `
    <div class="tx-item" ${i === txs.length-1 ? 'style="border:none"' : ''}>
      <div class="tx-icon ${t.type==='credit'?'in':'out'}">${t.type==='credit'?'💵':'📦'}</div>
      <div class="tx-info">
        <div class="tx-name">${escapeHtml(t.description)}</div>
        <div class="tx-date">${timeAgo(t.created_at)}</div>
      </div>
      <div class="tx-amount ${t.type==='credit'?'in':'out'}">
        ${t.type==='credit'?'+':'-'}${formatRand(t.amount)}
      </div>
    </div>`).join('');
}
