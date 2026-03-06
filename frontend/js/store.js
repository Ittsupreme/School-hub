// ── Store Page ────────────────────────────────────────────────────────────────
checkAuth('student');
renderSidebar('store');
renderChatbot();

let myProducts   = [];
let allProducts  = [];
let selectedProductId = null;

loadMyProducts();
loadMarketplace();

function switchTab(tab) {
  const isListings = tab === 'listings';
  document.getElementById('tabListings').classList.toggle('active', isListings);
  document.getElementById('tabMarket').classList.toggle('active', !isListings);
  document.getElementById('sectionListings').style.display = isListings ? '' : 'none';
  document.getElementById('sectionMarket').style.display   = isListings ? 'none' : '';
}

// ── My Listings ───────────────────────────────────────────────────────────────
async function loadMyProducts() {
  try {
    const res = await api.get('/store/my-products');
    myProducts = res.products ?? [];
    renderListingsStats();
    renderListingsTable();
  } catch (e) {
    toast(e.message, 'error');
  }
}

function renderListingsStats() {
  document.getElementById('cntActive').textContent = myProducts.filter(p => p.status === 'active').length;
  document.getElementById('cntLow').textContent    = myProducts.filter(p => p.status === 'low_stock').length;
  document.getElementById('cntSold').textContent   = myProducts.filter(p => p.status === 'sold_out').length;
  document.getElementById('cntTotal').textContent  = myProducts.reduce((s, p) => s + p.sold_count, 0);
}

function renderListingsTable() {
  const tbody = document.getElementById('listingsTable');
  if (!myProducts.length) {
    tbody.innerHTML = `<tr><td colspan="7"><div class="empty-state"><div class="empty-icon">📦</div><p>No products yet. Add your first listing!</p></div></td></tr>`;
    return;
  }
  tbody.innerHTML = myProducts.map(p => `
    <tr>
      <td>
        <div class="product-name" style="font-weight:500">${escapeHtml(p.name)}</div>
        <div style="font-size:11px;color:var(--muted)">${escapeHtml(p.description ?? '')}</div>
      </td>
      <td style="color:var(--muted);font-size:13px;text-transform:capitalize">${p.category}</td>
      <td style="font-family:'Syne',sans-serif;font-weight:600">${formatRand(p.price)}</td>
      <td style="color:${p.stock<=0?'var(--danger)':p.stock<=5?'var(--accent2)':'var(--text)'}">${p.stock}</td>
      <td style="color:var(--accent)">${p.sold_count}</td>
      <td><span class="status-pill ${getStatusClass(p.status)}">${p.status.replace('_',' ')}</span></td>
      <td>
        <button class="btn btn-danger btn-sm" onclick="deleteProduct(${p.id})">Remove</button>
      </td>
    </tr>`).join('');
}

async function addProduct() {
  const name     = document.getElementById('pName').value.trim();
  const price    = parseFloat(document.getElementById('pPrice').value);
  const stock    = parseInt(document.getElementById('pStock').value);
  const category = document.getElementById('pCategory').value;
  const desc     = document.getElementById('pDesc').value.trim();

  if (!name || !price || isNaN(stock)) { toast('Please fill all required fields.', 'error'); return; }

  try {
    await api.post('/store/products', { name, price, stock, category, description: desc });
    closeModal('addProductModal');
    toast('Product added successfully!');
    // Reset form
    ['pName','pPrice','pStock','pDesc'].forEach(id => document.getElementById(id).value = '');
    loadMyProducts();
  } catch (e) {
    toast(e.message, 'error');
  }
}

async function deleteProduct(id) {
  if (!confirm('Remove this product from your store?')) return;
  try {
    await api.del(`/store/products/${id}`);
    toast('Product removed.');
    loadMyProducts();
  } catch (e) {
    toast(e.message, 'error');
  }
}

// ── Marketplace ───────────────────────────────────────────────────────────────
async function loadMarketplace() {
  try {
    const res = await api.get('/store/products');
    allProducts = res.data ?? [];
    renderMarket(allProducts);
  } catch (e) {
    document.getElementById('marketGrid').innerHTML =
      `<div class="empty-state" style="grid-column:1/-1"><div class="empty-icon">🛍</div><p>${escapeHtml(e.message)}</p></div>`;
  }
}

function filterMarket() {
  const search = document.getElementById('searchInput').value.toLowerCase();
  const cat    = document.getElementById('catFilter').value;
  const filtered = allProducts.filter(p =>
    (!search || p.name.toLowerCase().includes(search)) &&
    (!cat    || p.category === cat)
  );
  renderMarket(filtered);
}

function renderMarket(products) {
  const grid = document.getElementById('marketGrid');
  if (!products.length) {
    grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1"><div class="empty-icon">🔍</div><p>No products found.</p></div>`;
    return;
  }
  grid.innerHTML = products.map(p => `
    <div class="product-card">
      <div>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
          <div class="product-card-name">${escapeHtml(p.name)}</div>
          <span class="event-tag tag-${p.category === 'digital' ? 'exam' : p.category === 'food' ? 'sale' : 'other'}">${p.category}</span>
        </div>
        <div class="product-card-desc" style="margin-top:6px">${escapeHtml(p.description ?? '')}</div>
      </div>
      <div class="product-card-price">${formatRand(p.price)}</div>
      <div class="product-card-footer">
        <span style="font-size:12px;color:var(--muted)">Stock: ${p.stock}</span>
        <button class="btn btn-primary btn-sm" onclick="openPurchaseModal(${p.id}, '${escapeHtml(p.name)}', ${p.price})">Buy</button>
      </div>
      <div style="font-size:11px;color:var(--muted)">By: ${escapeHtml(p.student?.user?.name ?? 'Student')}</div>
    </div>`).join('');
}

// ── Purchase flow ─────────────────────────────────────────────────────────────
function openPurchaseModal(id, name, price) {
  selectedProductId = id;
  document.getElementById('purchaseInfo').textContent = name;
  document.getElementById('buyQty').value = 1;
  document.getElementById('purchaseTotal').textContent = formatRand(price);
  document.getElementById('buyQty').dataset.price = price;
  document.getElementById('buyQty').oninput = () => {
    const qty = parseInt(document.getElementById('buyQty').value) || 1;
    document.getElementById('purchaseTotal').textContent = formatRand(price * qty);
  };
  openModal('purchaseModal');
}

async function confirmPurchase() {
  const qty   = parseInt(document.getElementById('buyQty').value);
  const phone = document.getElementById('buyPhone').value.trim();
  if (!phone) { toast('Please enter your M-Pesa phone number.', 'error'); return; }

  try {
    const res = await api.post(`/store/products/${selectedProductId}/purchase`, { quantity: qty, phone });
    closeModal('purchaseModal');
    toast(`M-Pesa prompt sent! Order #${res.order_id} — ${formatRand(res.amount)}`);
  } catch (e) {
    toast(e.message, 'error');
  }
}
