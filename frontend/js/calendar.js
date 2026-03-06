// ── Calendar Page ─────────────────────────────────────────────────────────────
checkAuth('student');
renderSidebar('calendar');
renderChatbot();

let currentDate = new Date();
let allEvents   = [];

loadEvents();

async function loadEvents() {
  try {
    const res = await api.get('/calendar/events');
    allEvents = res.events ?? [];
    renderCalendar();
    renderEventsList();
  } catch (e) {
    toast(e.message, 'error');
  }
}

function changeMonth(dir) {
  currentDate.setMonth(currentDate.getMonth() + dir);
  renderCalendar();
  renderEventsList();
}

function renderCalendar() {
  const year  = currentDate.getFullYear();
  const month = currentDate.getMonth();
  const today = new Date();

  const label = currentDate.toLocaleString('en', { month: 'long', year: 'numeric' });
  document.getElementById('monthLabel').textContent = label;
  document.getElementById('calTitle').textContent   = label;

  // Event dates for this month
  const eventDays = new Set(
    allEvents
      .filter(e => {
        const d = new Date(e.event_date);
        return d.getFullYear() === year && d.getMonth() === month;
      })
      .map(e => new Date(e.event_date).getDate())
  );

  const firstDay  = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const dayNames  = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

  let html = dayNames.map(d => `<div class="cal-header">${d}</div>`).join('');

  // Empty cells before first day
  for (let i = 0; i < firstDay; i++) html += `<div class="cal-day empty"></div>`;

  for (let d = 1; d <= daysInMonth; d++) {
    const isToday   = d === today.getDate() && month === today.getMonth() && year === today.getFullYear();
    const isPast    = new Date(year, month, d) < new Date(today.getFullYear(), today.getMonth(), today.getDate());
    const hasEvent  = eventDays.has(d);
    const classes   = ['cal-day', isToday ? 'today' : '', hasEvent ? 'has-event event-day' : '', isPast && !isToday ? 'past' : ''].filter(Boolean).join(' ');
    html += `<div class="${classes}">${d}</div>`;
  }

  document.getElementById('calGrid').innerHTML = html;
}

function renderEventsList() {
  const year  = currentDate.getFullYear();
  const month = currentDate.getMonth();

  const monthEvents = allEvents
    .filter(e => {
      const d = new Date(e.event_date);
      return d.getFullYear() === year && d.getMonth() === month;
    })
    .sort((a, b) => new Date(a.event_date) - new Date(b.event_date));

  document.getElementById('eventCount').textContent = `${monthEvents.length} event${monthEvents.length !== 1 ? 's' : ''}`;

  if (!monthEvents.length) {
    document.getElementById('eventsList').innerHTML =
      '<div class="empty-state"><div class="empty-icon">📅</div><p>No events this month.</p></div>';
    return;
  }

  document.getElementById('eventsList').innerHTML = monthEvents.map((e, i) => {
    const d = new Date(e.event_date);
    const isLast = i === monthEvents.length - 1;
    return `
      <div class="event-item" ${isLast ? 'style="border:none"' : ''}>
        <div class="event-date-box">
          <div class="month">${d.toLocaleString('en',{month:'short'})}</div>
          <div class="day" style="color:var(--accent)">${d.getDate()}</div>
        </div>
        <div class="event-info">
          <div class="event-title">${escapeHtml(e.title)}</div>
          <div class="event-meta">
            ${e.start_time ? formatTime(e.start_time) + (e.end_time ? ' – ' + formatTime(e.end_time) : '') + ' · ' : ''}
            ${escapeHtml(e.location ?? '')}
          </div>
          ${e.description ? `<div style="font-size:11px;color:var(--muted);margin-top:3px">${escapeHtml(e.description)}</div>` : ''}
        </div>
        <span class="event-tag ${getTagClass(e.type)}">${capitalize(e.type)}</span>
      </div>`;
  }).join('');
}
