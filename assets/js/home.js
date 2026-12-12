document.addEventListener('DOMContentLoaded', () => {
    const categoryButtons = document.querySelectorAll('.cat-pill');
    const productCards = document.querySelectorAll('.product-card');
    const noResultsMsg = document.getElementById('noResultsMsg');

    const heroForm = document.getElementById('heroSearchForm');
    const heroInput = document.getElementById('heroSearchInput');
    const headerForm = document.getElementById('headerSearchForm');
    const headerInput = document.getElementById('headerSearchInput');

    let activeCategory = 'all';

    function getSearchQuery() {
        const headerVal = headerInput ? headerInput.value.trim() : '';
        const heroVal = heroInput ? heroInput.value.trim() : '';
        return (headerVal || heroVal).toLowerCase();
    }

    function filterProducts() {
        const query = getSearchQuery();
        let visibleCount = 0;

        productCards.forEach((card) => {
            const cardCategory = (card.dataset.category || '').toLowerCase();
            const cardText = card.textContent.toLowerCase();

            const matchesCategory = activeCategory === 'all' || cardCategory === activeCategory;
            const matchesSearch = query === '' || cardText.includes(query);

            if (matchesCategory && matchesSearch) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (noResultsMsg) {
            noResultsMsg.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    categoryButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            categoryButtons.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = (btn.dataset.category || 'all').toLowerCase();
            filterProducts();
        });
    });

    if (heroInput) {
        heroInput.addEventListener('input', () => {
            if (headerInput) headerInput.value = heroInput.value;
            filterProducts();
        });
    }

    if (headerInput) {
        headerInput.addEventListener('input', () => {
            if (heroInput) heroInput.value = headerInput.value;
            filterProducts();
        });
    }

    [
        { form: heroForm, input: heroInput },
        { form: headerForm, input: headerInput }
    ].forEach(({ form, input }) => {
        if (form && input) {
            form.addEventListener('submit', (e) => {
                if (input.value.trim() === '') {
                    e.preventDefault();
                    input.focus();
                    input.placeholder = 'Type something to search...';
                }
            });
        }
    });
});