// ── Profile Page ──────────────────────────────────────────────────────────────
checkAuth('student');
renderSidebar('profile');
renderChatbot();

loadProfile();

async function loadProfile() {
  try {
    const res = await api.get('/student/profile');
    const u   = res.user;
    const s   = u.student;
    const p   = res.seller_progress;

    // Profile card
    const initials = u.name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
    const levelColors = { bronze: '#cd7f32', silver: '#aaa9ad', gold: '#ffd700' };
    const levelEmoji  = { bronze: '🥉', silver: '🥈', gold: '🥇' };

    document.getElementById('profileCard').innerHTML = `
      <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px">
        <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--accent3),var(--accent));display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:800;font-size:24px;flex-shrink:0">
          ${initials}
        </div>
        <div>
          <div style="font-family:'Syne',sans-serif;font-size:20px;font-weight:700">${escapeHtml(u.name)}</div>
          <div style="color:var(--muted);font-size:13px">${escapeHtml(s.grade)}${s.class ? ' · ' + escapeHtml(s.class) : ''} · Student Seller</div>
          ${s.is_verified ? `<div style="display:inline-flex;align-items:center;gap:4px;background:rgba(0,212,170,.12);color:var(--accent);font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;margin-top:6px">✓ Verified by School</div>` : ''}
        </div>
      </div>
      <div style="display:grid;gap:0">
        ${row('Student ID', s.student_number)}
        ${row('School', u.school?.name ?? '—')}
        ${row('Grade', `${s.grade}${s.class ? ' ' + s.class : ''}`)}
        ${row('Phone', s.phone ?? '—')}
        ${row('Seller Level', `<span style="color:${levelColors[s.seller_level]};font-weight:600">${levelEmoji[s.seller_level]} ${capitalize(s.seller_level)} Seller</span>`)}
        ${row('Total Sales', `${s.total_sales} units sold`, true)}
      </div>`;

    // Progress bars
    const sales   = Math.min(s.total_sales / 50 * 100, 100);
    const rating  = Math.min(s.seller_rating / 5 * 100, 100);
    const events  = Math.min(s.events_participated / 5 * 100, 100);

    document.getElementById('salesLabel').textContent  = `Sales (${s.total_sales} / 50)`;
    document.getElementById('salesPct').textContent    = `${Math.round(sales)}%`;
    document.getElementById('ratingLabel').textContent = `Rating (${Number(s.seller_rating).toFixed(1)} / 5.0)`;
    document.getElementById('ratingPct').textContent   = `${Math.round(rating)}%`;
    document.getElementById('eventsLabel').textContent = `Events (${s.events_participated} / 5)`;
    document.getElementById('eventsPct').textContent   = `${Math.round(events)}%`;

    // Animate bars after a tick
    setTimeout(() => {
      document.getElementById('salesBar').style.width  = `${sales}%`;
      document.getElementById('ratingBar').style.width = `${rating}%`;
      document.getElementById('eventsBar').style.width = `${events}%`;
    }, 100);

    // Progress tip
    const needsSales  = Math.max(0, 50 - s.total_sales);
    const needsEvents = Math.max(0, 5 - s.events_participated);

    if (s.seller_level === 'gold') {
      document.getElementById('progressTip').innerHTML = `<div style="font-size:13px;font-weight:600">🏆 You've reached Gold Seller status!</div><div style="font-size:12px;color:var(--muted);margin-top:4px">Congratulations — you're at the top level.</div>`;
    } else {
      const tips = [];
      if (needsSales > 0)  tips.push(`${needsSales} more sale${needsSales>1?'s':''}`);
      if (needsEvents > 0) tips.push(`${needsEvents} more event${needsEvents>1?'s':''}`);
      document.getElementById('progressTip').innerHTML = `
        <div style="font-size:13px;font-weight:600">🎯 Almost there!</div>
        <div style="font-size:12px;color:var(--muted);margin-top:4px">
          ${tips.length ? 'Complete ' + tips.join(' and ') + ' to reach the next level.' : 'Keep your rating above 4.5 to reach Gold!'}
        </div>`;
    }
  } catch (e) {
    toast(e.message, 'error');
  }
}

function row(label, value, last = false) {
  return `
    <div style="display:flex;justify-content:space-between;padding:10px 0;${last?'':'border-bottom:1px solid var(--border)'}">
      <span style="color:var(--muted);font-size:13px">${label}</span>
      <span style="font-size:13px;font-weight:500">${value}</span>
    </div>`;
}
