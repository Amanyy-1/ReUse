document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('productsGrid');
    const buttons = document.querySelectorAll('.cat-pill');
    const noResultsMsg = document.getElementById('noResultsMsg');
    const heroInput = document.getElementById('heroSearchInput');
    const headerInput = document.getElementById('headerSearchInput');
    const params = new URLSearchParams(location.search);

    let activeCategory = 'all';
    let showAll = params.has('all');

    // عشان البحث يفضل شغال بعد الضغط على Enter أو Search
    heroInput.value = headerInput.value = params.get('q') || '';

    function render() {
        const query = headerInput.value.trim().toLowerCase();
        let list = PRODUCTS;
        // من غير بحث أو تصنيف بنعرض أحدث المنتجات بس
        if (!showAll && !query && activeCategory === 'all') list = list.filter((p) => p.latest);
        list = list.filter((p) =>
            (activeCategory === 'all' || p.category === activeCategory) && matchesQuery(p, query));
        grid.replaceChildren(...list.map(makeCard));
        noResultsMsg.style.display = list.length ? 'none' : 'block';
    }

    buttons.forEach((btn) => btn.addEventListener('click', () => {
        buttons.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        activeCategory = btn.dataset.category;
        render();
    }));

    heroInput.addEventListener('input', () => { headerInput.value = heroInput.value; render(); });
    headerInput.addEventListener('input', () => { heroInput.value = headerInput.value; render(); });

    render();
});