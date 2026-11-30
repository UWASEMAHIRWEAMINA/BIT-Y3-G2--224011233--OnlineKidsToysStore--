// Live search
const searchInput = document.querySelector('#liveSearch');
const productGrid = document.querySelector('#productGrid');
const noResultsMsg = document.querySelector('#noResultsMsg');

if (searchInput && productGrid) {
  let timer;
  searchInput.addEventListener('input', (e) => {
    clearTimeout(timer);
    const q = e.target.value.trim();

    timer = setTimeout(async () => {
      try {
        const res = await fetch('/online-kids-toys-store/api/toys/search.php?q=' + encodeURIComponent(q));
        const data = await res.json();
        const toys = data.data || [];

        productGrid.innerHTML = '';

        if (noResultsMsg) {
          if (toys.length === 0) {
            noResultsMsg.style.display = 'block';
          } else {
            noResultsMsg.style.display = 'none';
          }
        }

        toys.forEach(t => {
          const div = document.createElement('div');
          div.className = 'card';
          div.innerHTML = `
            <h3>${t.name}</h3>
            <p>${t.category} | Age ${t.age_group}</p>
            <p class="price">$${Number(t.price).toFixed(2)}</p>
            <p>Stock: ${t.stock}</p>
            <a class="btn" href="/online-kids-toys-store/public/toy.php?id=${t.toy_id}">View</a>
          `;
          productGrid.appendChild(div);
        });
      } catch (err) {
        console.error('Search error:', err);
      }
    }, 300);
  });
}

// Confirm dialogs
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', (e) => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
});
