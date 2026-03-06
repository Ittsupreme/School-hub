// ── Wallet Page ───────────────────────────────────────────────────────────────
checkAuth('student');
renderSidebar('wallet');
renderChatbot();

let allTx        = [];
let currentBal   = 0;
let currentPage  = 1;
const PER_PAGE   = 10;

loadWallet();

async function loadWallet() {
  try {
    const [balRes, txRes] = await Promise.all([
      api.get('/wallet/balance'),
      api.get('/wallet/transactions'),
    ]);

    const w = balRes.wallet;
    currentBal = w.balance;

    document.getElementById('walletBalance').textContent = formatRand(w.balance);
    document.getElementById('walletMeta').textContent    = `Student ID: ${balRes.student_number}`;
    document.getElementById('wEarned').textContent       = formatRand(w.total_earned);
    document.getElementById('wSpent').textContent        = formatRand(w.total_spent);
    document.getElementById('wPending').textContent      = formatRand(w.pending_payout);
    document.getElementById('availBal').textContent      = formatRand(w.balance);

    allTx = txRes.data ?? [];
    document.getElementById('wTxCount').textContent = allTx.length;
    renderTx();
  } catch (e) {
    toast(e.message, 'error');
  }
}

function filterTransactions() {
  currentPage = 1;
  renderTx();
}

function renderTx() {
  const filter   = document.getElementById('txFilter').value;
  const filtered = filter ? allTx.filter(t => t.type === filter) : allTx;
  const pages    = Math.ceil(filtered.length / PER_PAGE);
  const slice    = filtered.slice((currentPage - 1) * PER_PAGE, currentPage * PER_PAGE);

  if (!slice.length) {
    document.getElementById('txList').innerHTML =
      '<div class="empty-state"><div class="empty-icon">💳</div><p>No transactions found.</p></div>';
    document.getElementById('txPagination').innerHTML = '';
    return;
  }

  document.getElementById('txList').innerHTML = slice.map((t, i) => `
    <div class="tx-item" ${i === slice.length - 1 ? 'style="border:none"' : ''}>
      <div class="tx-icon ${t.type==='credit'?'in':'out'}">${t.type==='credit'?'💵':'📤'}</div>
      <div class="tx-info">
        <div class="tx-name">${escapeHtml(t.description)}</div>
        <div class="tx-date">${timeAgo(t.created_at)}${t.mpesa_reference ? ' · Ref: ' + t.mpesa_reference : ''}</div>
      </div>
      <div>
        <div class="tx-amount ${t.type==='credit'?'in':'out'}">
          ${t.type==='credit'?'+':'-'}${formatRand(t.amount)}
        </div>
        <div style="text-align:right;margin-top:2px">
          <span class="status-pill ${getStatusClass(t.status)}" style="font-size:10px">${t.status}</span>
        </div>
      </div>
    </div>`).join('');

  // Pagination
  if (pages > 1) {
    let pHtml = '';
    for (let p = 1; p <= pages; p++) {
      pHtml += `<button class="${p === currentPage ? 'active' : ''}" onclick="goPage(${p})">${p}</button>`;
    }
    document.getElementById('txPagination').innerHTML = pHtml;
  } else {
    document.getElementById('txPagination').innerHTML = '';
  }
}

function goPage(p) {
  currentPage = p;
  renderTx();
}

async function submitPayout() {
  const amount = parseFloat(document.getElementById('payoutAmount').value);
  const phone  = document.getElementById('payoutPhone').value.trim();

  if (!amount || amount < 10) { toast('Minimum payout is R10.', 'error'); return; }
  if (amount > currentBal)    { toast('Insufficient balance.', 'error'); return; }
  if (!phone)                 { toast('Enter your M-Pesa phone number.', 'error'); return; }

  try {
    const res = await api.post('/wallet/payout', { amount, phone });
    closeModal('payoutModal');
    toast(`Payout of ${formatRand(amount)} initiated! Check your M-Pesa.`);
    loadWallet();
  } catch (e) {
    toast(e.message, 'error');
  }
}
