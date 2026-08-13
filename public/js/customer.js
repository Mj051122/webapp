let cart = [], orderType = 'Dine In', paymentMethod = 'Cash', activeCategory = 'all', lastTrackingUrl = null;

let products = typeof DB_PRODUCTS !== 'undefined' ? DB_PRODUCTS : [];
let categories = typeof DB_CATEGORIES !== 'undefined' ? DB_CATEGORIES : [];
const DEFAULT_CATEGORY_IMAGE = 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png';

function escapeHtml(value){
  return String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  }[char]));
}

// Particles
(function(){
  const c = document.getElementById('particles');
  if(!c) return;
  for(let i = 0; i < 28; i++){
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.left = Math.random()*100+'%';
    p.style.top = Math.random()*100+'%';
    p.style.animationDelay = Math.random()*6+'s';
    p.style.animationDuration = (4+Math.random()*4)+'s';
    c.appendChild(p);
  }
})();

function goToPage(id){
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.getElementById(id)?.classList.add('active');
  window.scrollTo(0,0);
}

function selectOrderType(type){
  orderType = type;
  const icon = type === 'Dine In' ? 'fa-utensils' : 'fa-bag-shopping';
  const sidebarType = document.getElementById('sidebarType');
  if(sidebarType){
    sidebarType.replaceChildren();
    const iconNode = document.createElement('i');
    iconNode.className = `fas ${icon}`;
    const labelNode = document.createElement('span');
    labelNode.textContent = type;
    sidebarType.append(iconNode, ' ', labelNode);
  }
  renderSidebar(); renderMenu();
  goToPage('page-menu');
}

function renderSidebar(){
  const c = document.getElementById('sidebarCats');
  let html = `<button class="sidebar-cat ${activeCategory==='all'?'active':''}" onclick="filterCategory('all',this)"><span class="sidebar-cat-icon"><i class="fas fa-border-all"></i></span> All Items</button>`;
  categories.forEach(cat => {
    const key = String(cat.key ?? '');
    const imageUrl = escapeHtml(cat.image_url || DEFAULT_CATEGORY_IMAGE);
    html += `<button class="sidebar-cat ${activeCategory===cat.key?'active':''}" onclick="filterCategory('${escapeHtml(key)}',this)"><span class="sidebar-cat-icon sidebar-cat-photo"><img class="sidebar-cat-img" src="${imageUrl}" alt="${escapeHtml(cat.name)}" onerror="this.src='${DEFAULT_CATEGORY_IMAGE}'"></span> ${escapeHtml(cat.name)}</button>`;
  });
  c.innerHTML = html;
}

function filterCategory(key, btn){
  activeCategory = key;
  document.querySelectorAll('.sidebar-cat').forEach(b => b.classList.remove('active'));
  btn?.classList.add('active');
  const cat = categories.find(c => c.key === key);
  document.getElementById('catTitle').textContent = key === 'all' ? 'All Items' : (cat ? cat.name : key);
  renderMenu();
}

function renderMenu(){
  const bestGrid = document.getElementById('bestsellerGrid');
  const menuGrid = document.getElementById('menuGrid');
  const bestSection = document.getElementById('bestsellerSection');
  const search = (document.getElementById('menuSearch')?.value || '').toLowerCase();
  let filtered = products;
  if(activeCategory !== 'all') filtered = products.filter(p => p.category_id === activeCategory);
  if(search) filtered = filtered.filter(p => p.name.toLowerCase().includes(search) || (p.description||'').toLowerCase().includes(search));
  const bestsellers = filtered.filter(p => p.is_bestseller);
  const showBS = bestsellers.length > 0 && activeCategory === 'all' && !search;
  bestSection?.classList.toggle('hidden', !showBS);
  if(bestGrid && showBS) bestGrid.innerHTML = bestsellers.map(p => createFoodCard(p)).join('');
  if(menuGrid) menuGrid.innerHTML = filtered.map(p => createFoodCard(p)).join('');
  document.getElementById('menuEmpty')?.classList.toggle('hidden', filtered.length > 0);
}

function getAvailableStock(product){
  return Math.max(0, Number(product?.stock_quantity || 0));
}

function isProductOrderable(product){
  return Boolean(product?.is_orderable) && getAvailableStock(product) > 0;
}

function createFoodCard(p){
  const inCart = cart.find(c => c.id == p.id);
  const stock = getAvailableStock(p);
  const outOfStock = !isProductOrderable(p);
  let badges = '';
  if(p.is_bestseller) badges += `<div class="badge-bs">⭐ Best Seller</div>`;
  if(p.is_sulit) badges += `<div class="badge-sulit"><span>💸 SULIT</span></div>`;
  if(outOfStock) badges += `<div class="stock-badge-customer stock-badge-oos">Out of Stock</div>`;
  const imageUrl = escapeHtml(p.image_url || 'https://cdn-icons-png.flaticon.com/512/1046/1046784.png');
  const name = escapeHtml(p.name);
  const description = escapeHtml(p.description || '');
  const price = Number(p.price || 0).toFixed(2);
  return `<div class="menu-card ${outOfStock ? 'out-of-stock' : ''}" onclick="addToCart(${p.id})">
    <div class="mc-img">${badges}<img src="${imageUrl}" alt="${name}" loading="lazy" onerror="this.src='https://cdn-icons-png.flaticon.com/512/1046/1046784.png'"></div>
    <div class="mc-body">
      <div class="mc-name">${name}</div>
      <div class="mc-desc">${description}</div>
      <div class="mc-foot">
        <div class="mc-price">₱${price}</div>
        <button class="mc-add ${inCart?'added':''}" onclick="event.stopPropagation();addToCart(${p.id})" ${outOfStock ? 'disabled aria-disabled="true"' : ''}>
          <i class="fas ${outOfStock ? 'fa-ban' : (inCart?'fa-check':'fa-plus')}"></i>
        </button>
      </div>
    </div>
  </div>`;
}

function filterMenu(){ renderMenu(); }

function addToCart(id){
  const p = products.find(x => x.id == id);
  if(!p) return;
  const stock = getAvailableStock(p);
  if(!isProductOrderable(p)){
    showToast(`${p.name} is out of stock.`, 'error');
    return;
  }
  const ex = cart.find(c => c.id == id);
  if(ex && ex.qty >= stock){
    showToast(`Only ${stock} ${p.name} left.`, 'info');
    return;
  }
  if(ex) ex.qty++;
  else cart.push({...p, qty:1});
  updateCart(); renderMenu();
  showToast(`${p.name} added!`, 'success');
}

function changeQty(id, delta){
  const item = cart.find(c => c.id == id);
  if(!item) return;
  if(delta > 0){
    const p = products.find(x => x.id == id) || item;
    const stock = getAvailableStock(p);
    if(!isProductOrderable(p) || item.qty >= stock){
      showToast(`Only ${stock} ${item.name} left.`, 'info');
      return;
    }
  }
  item.qty += delta;
  if(item.qty <= 0) cart = cart.filter(c => c.id != id);
  updateCart(); renderMenu();
}

function updateCart(){
  const body = document.getElementById('cartBody');
  const btn = document.getElementById('checkoutBtn');
  const totalPrice = cart.reduce((s,c) => s + c.price * c.qty, 0);
  if(btn) btn.disabled = cart.length === 0;
  if(body){
    if(cart.length === 0){
      body.innerHTML = `<div class="cart-empty"><i class="fas fa-basket-shopping"></i><p>Your cart is empty</p><span>Start adding delicious items!</span></div>`;
    } else {
      body.innerHTML = cart.map(item => `
        <div class="cart-item">
          <div class="ci-img"><img src="${escapeHtml(item.image_url || 'https://cdn-icons-png.flaticon.com/512/1046/1046784.png')}" alt="${escapeHtml(item.name)}" onerror="this.src='https://cdn-icons-png.flaticon.com/512/1046/1046784.png'"></div>
          <div class="ci-info"><div class="ci-name">${escapeHtml(item.name)}</div><div class="ci-price">₱${(Number(item.price || 0) * item.qty).toFixed(2)}</div></div>
          <div class="ci-controls">
            <button class="qty-btn danger" onclick="changeQty(${item.id},-1)"><i class="fas fa-minus"></i></button>
            <span class="ci-qty">${item.qty}</span>
            <button class="qty-btn" onclick="changeQty(${item.id},1)"><i class="fas fa-plus"></i></button>
          </div>
        </div>`).join('');
    }
  }
  document.getElementById('cartSubtotal').textContent = '₱' + totalPrice;
  document.getElementById('cartTotal').textContent = '₱' + totalPrice;
}

function selectPayment(m){
  paymentMethod = m;
  document.getElementById('qrSection')?.classList.toggle('hidden', m !== 'Cashless');
}

function populateCheckout(){
  const icon = orderType === 'Dine In' ? 'fa-utensils' : 'fa-bag-shopping';
  const summaryType = document.getElementById('summaryType');
  if(summaryType){
    summaryType.replaceChildren();
    const iconNode = document.createElement('i');
    iconNode.className = `fas ${icon}`;
    summaryType.append(iconNode, ' ', orderType);
  }
  const total = cart.reduce((s,c) => s + c.price * c.qty, 0);
  document.getElementById('summaryItems').innerHTML = cart.map(i => `
    <div class="sum-item">
      <div class="sum-item-name">${escapeHtml(i.name)} <span>x${i.qty}</span></div>
      <div class="sum-item-price">₱${(Number(i.price || 0) * i.qty).toFixed(2)}</div>
    </div>`).join('');
  document.getElementById('summaryTotal').textContent = '₱' + total;
}

function populateReview(){
  const name = document.getElementById('customerName')?.value || 'Guest';
  document.getElementById('revType').textContent = orderType;
  document.getElementById('revPay').textContent = paymentMethod;
  document.getElementById('revName').textContent = name;
  const total = cart.reduce((s,c) => s + c.price * c.qty, 0);
  document.getElementById('reviewItems').innerHTML = cart.map(i => `
    <div class="ri-row">
      <div class="ri-left">
        <div class="ri-img"><img src="${escapeHtml(i.image_url || 'https://cdn-icons-png.flaticon.com/512/1046/1046784.png')}" onerror="this.src='https://cdn-icons-png.flaticon.com/512/1046/1046784.png'"></div>
        <div><div class="ri-name">${escapeHtml(i.name)}</div><div class="ri-qty">x${i.qty} · ₱${Number(i.price || 0).toFixed(2)} each</div></div>
      </div>
      <div class="ri-price">₱${(Number(i.price || 0) * i.qty).toFixed(2)}</div>
    </div>`).join('');
  document.getElementById('revTotal').textContent = '₱' + total;
}

function confirmOrder(){
  const items = cart.map(item => ({ id: item.id, qty: item.qty }));
  const token = document.querySelector('meta[name="csrf-token"]')?.content;

  fetch('/orders', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': token
    },
    body: JSON.stringify({
      order_type: orderType,
      payment_method: paymentMethod,
      payment_reference: paymentMethod === 'Cashless' ? (document.getElementById('paymentReference')?.value || '') : '',
      customer_name: document.getElementById('customerName')?.value || 'Guest',
      items: items
    })
  })
  .then(async res => {
    const data = await res.json();
    if(!res.ok) throw data;
    return data;
  })
  .then(data => {
    if(data.success){
      document.getElementById('queueNumber').textContent = '#' + String(data.queue_number).padStart(3,'0');
      document.getElementById('successPay').textContent = paymentMethod;
      document.getElementById('successTotal').textContent = '₱' + data.total.toFixed(2);
      lastTrackingUrl = data.tracking_url || (data.tracking_code ? `/track-order/${encodeURIComponent(data.tracking_code)}` : null);
      const trackLink = document.getElementById('trackOrderLink');
      if(trackLink && lastTrackingUrl){
        trackLink.href = lastTrackingUrl;
        trackLink.setAttribute('aria-disabled', 'false');
      }
      const itemCount = cart.length;
      document.getElementById('estWait').textContent = itemCount <= 3 ? '5-10 min' : itemCount <= 6 ? '10-15 min' : '15-20 min';
      cart.forEach(item => {
        const product = products.find(p => p.id == item.id);
        if(product){
          product.stock_quantity = Math.max(0, getAvailableStock(product) - item.qty);
          product.is_out_of_stock = product.stock_quantity <= 0;
          product.is_low_stock = product.stock_quantity > 0 && product.stock_quantity <= Number(product.low_stock_threshold || 0);
          product.is_orderable = Boolean(product.is_available) && product.stock_quantity > 0;
        }
      });
      cart = [];
      updateCart();
      goToPage('page-success');
    } else {
      showToast('Failed to place order. Try again.', 'error');
    }
  })
  .catch(err => {
    console.error('Order error:', err);
    if(err?.items){
      applyStockErrors(err.items);
    }
    showToast(err?.message || 'Something went wrong!', 'error');
  });
}

function applyStockErrors(items){
  items.forEach(item => {
    const product = products.find(p => p.id == item.id);
    if(product){
      product.stock_quantity = Math.max(0, Number(item.available || 0));
      product.is_out_of_stock = product.stock_quantity <= 0;
      product.is_low_stock = product.stock_quantity > 0 && product.stock_quantity <= Number(product.low_stock_threshold || 0);
      product.is_orderable = Boolean(product.is_available) && product.stock_quantity > 0;
    }

    const cartItem = cart.find(c => c.id == item.id);
    if(cartItem && cartItem.qty > Number(item.available || 0)){
      if(Number(item.available || 0) <= 0) cart = cart.filter(c => c.id != item.id);
      else cartItem.qty = Number(item.available);
    }
  });

  updateCart();
  renderMenu();
}

function newOrder(){
  cart = []; orderType = 'Dine In'; paymentMethod = 'Cash'; activeCategory = 'all';
  lastTrackingUrl = null;
  const trackLink = document.getElementById('trackOrderLink');
  if(trackLink){
    trackLink.href = '#';
    trackLink.setAttribute('aria-disabled', 'true');
  }
  updateCart();
  goToPage('page-landing');
}

function showToast(msg, type='info'){
  const c = document.getElementById('toastContainer');
  const icons = {success:'fa-check-circle', error:'fa-times-circle', info:'fa-info-circle'};
  const t = document.createElement('div');
  t.className = `toast toast-${type}`;
  const icon = document.createElement('i');
  icon.className = `fas ${icons[type] || icons.info}`;
  const message = document.createElement('span');
  message.className = 'toast-msg';
  message.textContent = msg;
  t.append(icon, message);
  c.appendChild(t);
  setTimeout(() => { t.style.opacity='0'; t.style.transform='translateX(60px)'; t.style.transition='all .3s ease'; }, 2200);
  setTimeout(() => t.remove(), 2700);
}

renderSidebar();
renderMenu();
