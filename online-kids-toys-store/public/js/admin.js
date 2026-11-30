const menuToggle = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('#adminSidebar');
const backdrop = document.querySelector('[data-sidebar-close]');

function closeAdminSidebar() {
  if (!sidebar || !menuToggle || !backdrop) return;
  sidebar.classList.remove('open');
  backdrop.classList.remove('open');
  menuToggle.setAttribute('aria-expanded', 'false');
}

if (menuToggle && sidebar && backdrop) {
  menuToggle.addEventListener('click', () => {
    const open = sidebar.classList.toggle('open');
    backdrop.classList.toggle('open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
  });
  backdrop.addEventListener('click', closeAdminSidebar);
}

document.querySelectorAll('[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

// Live search for admin pages
function initLiveSearch(config) {
  const input = document.querySelector(config.inputSelector);
  const tableBody = document.querySelector(config.tableBodySelector);
  const noResults = document.querySelector(config.noResultsSelector);

  if (!input || !tableBody) return;

  let timer;
  input.addEventListener('input', () => {
    clearTimeout(timer);
    const q = input.value.trim();

    timer = setTimeout(async () => {
      try {
        const params = new URLSearchParams();
        params.append('q', q);
        config.filterSelectors.forEach(sel => {
          const el = document.querySelector(sel);
          if (el && el.name) {
            const val = el.type === 'checkbox' ? (el.checked ? el.value : '') : el.value;
            if (val !== '') params.append(el.name, val);
          }
        });

        const res = await fetch(config.endpoint + '?' + params.toString());
        const data = await res.json();
        const records = data.data || [];

        tableBody.innerHTML = '';

        if (noResults) {
          if (records.length === 0) {
            noResults.style.display = 'table-row';
          } else {
            noResults.style.display = 'none';
          }
        }

        records.forEach(record => {
          const row = document.createElement('tr');
          row.innerHTML = config.renderRow(record, csrfToken);
          tableBody.appendChild(row);
        });
      } catch (err) {
        console.error('Search error:', err);
      }
    }, 300);
  });
}

// Toys live search
initLiveSearch({
  inputSelector: '#toySearch',
  tableBodySelector: '#toyResults',
  noResultsSelector: '#toyNoResults',
  endpoint: '/online-kids-toys-store/api/admin/search-toys.php',
  filterSelectors: ['select[name="category"]', 'input[name="stock"]'],
  renderRow: (t, csrf) => `
    <td class="table-primary">#${t.toy_id} &middot; ${t.name}</td>
    <td>${t.category}</td>
    <td>${t.age_group}</td>
    <td>$${Number(t.price).toFixed(2)}</td>
    <td>${t.stock < 10 ? '<span class="stock-badge">' + t.stock + ' left</span>' : t.stock}</td>
    <td><div class="actions"><a href="/online-kids-toys-store/admin/toys/edit.php?id=${t.toy_id}">Edit</a>
      <form method="post" data-confirm="Delete this toy? Toys used in existing orders cannot be deleted.">
        <input type="hidden" name="csrf_token" value="${csrf}">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="toy_id" value="${t.toy_id}">
        <button class="btn btn-danger btn-small" type="submit">Delete</button>
      </form></div></td>
  `
});

// Users live search
initLiveSearch({
  inputSelector: '#userSearch',
  tableBodySelector: '#userResults',
  noResultsSelector: '#userNoResults',
  endpoint: '/online-kids-toys-store/api/admin/search-users.php',
  filterSelectors: ['select[name="role"]'],
  renderRow: (u, csrf) => `
    <td class="table-primary">#${u.user_id} &middot; ${u.username}</td>
    <td>${u.email}</td>
    <td><span class="status-pill">${u.role}</span></td>
    <td>${u.created_at}</td>
    <td><div class="actions"><a href="/online-kids-toys-store/admin/users/edit.php?id=${u.user_id}">Edit</a>
      <form method="post" data-confirm="Delete this user? Their orders will also be deleted.">
        <input type="hidden" name="csrf_token" value="${csrf}">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="user_id" value="${u.user_id}">
        <button class="btn btn-danger btn-small" type="submit">Delete</button>
      </form></div></td>
  `
});

// Orders live search
initLiveSearch({
  inputSelector: '#orderSearch',
  tableBodySelector: '#orderResults',
  noResultsSelector: '#orderNoResults',
  endpoint: '/online-kids-toys-store/api/admin/search-orders.php',
  filterSelectors: ['select[name="status"]'],
  renderRow: (o, csrf) => `
    <td class="table-primary">#${o.order_id}</td>
    <td><span class="table-primary">${o.username}</span><span class="table-secondary">${o.email}</span></td>
    <td>${o.order_date}</td>
    <td>$${Number(o.total).toFixed(2)}</td>
    <td><form class="inline-form" method="post">
      <input type="hidden" name="csrf_token" value="${csrf}">
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="order_id" value="${o.order_id}">
      <select name="status">${['pending','processing','shipped','delivered','cancelled'].map(s => `<option value="${s}" ${o.status === s ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`).join('')}</select>
      <button class="btn btn-secondary btn-small" type="submit">Save</button>
    </form></td>
    <td><div class="actions"><a href="/online-kids-toys-store/admin/orders/detail.php?id=${o.order_id}">View</a>
      <form method="post" data-confirm="Delete this order and all of its items?">
        <input type="hidden" name="csrf_token" value="${csrf}">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="order_id" value="${o.order_id}">
        <button class="btn btn-danger btn-small" type="submit">Delete</button>
      </form></div></td>
  `
});

// Order items live search
initLiveSearch({
  inputSelector: '#itemSearch',
  tableBodySelector: '#itemResults',
  noResultsSelector: '#itemNoResults',
  endpoint: '/online-kids-toys-store/api/admin/search-order-items.php',
  filterSelectors: ['input[name="order_id"]'],
  renderRow: (i, csrf) => `
    <td class="table-primary">#${i.item_id}</td>
    <td><a href="/online-kids-toys-store/admin/orders/detail.php?id=${i.order_id}">#${i.order_id}</a><span class="table-secondary">${i.username} &middot; ${i.status}</span></td>
    <td>${i.toy_name}</td>
    <td>${i.quantity}</td>
    <td>$${Number(i.unit_price).toFixed(2)}</td>
    <td>$${Number(i.unit_price * i.quantity).toFixed(2)}</td>
    <td><div class="actions"><a href="/online-kids-toys-store/admin/order-items/index.php?edit=${i.item_id}">Edit</a>
      <form method="post" data-confirm="Delete this order item? The order total will be recalculated.">
        <input type="hidden" name="csrf_token" value="${csrf}">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="item_id" value="${i.item_id}">
        <button class="btn btn-danger btn-small" type="submit">Delete</button>
      </form></div></td>
  `
});
