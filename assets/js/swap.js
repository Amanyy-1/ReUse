document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('swapGrid');
    const buttons = document.querySelectorAll('.cat-pill');
    const noResultsMsg = document.getElementById('noResultsMsg');
    const form = document.getElementById('headerSearchForm');
    const input = document.getElementById('headerSearchInput');
    let activeCategory = 'all';

    function render() {
        const query = input.value.trim().toLowerCase();
        const list = PRODUCTS.filter((p) =>
            p.type === 'swap' &&
            (activeCategory === 'all' || p.category === activeCategory) &&
            matchesQuery(p, query));
        grid.replaceChildren(...list.map(makeCard));
        noResultsMsg.style.display = list.length ? 'none' : 'block';
    }

    buttons.forEach((btn) => btn.addEventListener('click', () => {
        buttons.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        activeCategory = btn.dataset.category;
        render();
    }));

    input.addEventListener('input', render);
    form.addEventListener('submit', (e) => e.preventDefault());
    render();
});