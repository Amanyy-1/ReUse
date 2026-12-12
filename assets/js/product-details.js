document.addEventListener('DOMContentLoaded', () => {
    const id = new URLSearchParams(location.search).get('id') || 'oak-desk';
    const product = PRODUCTS.find((p) => p.id === id);
    const $ = (elementId) => document.getElementById(elementId);

    if (!product) {
        $('productContent').hidden = true;
        $('notFound').hidden = false;
        return;
    }

    document.title = 'ReUse - ' + product.title;
    $('crumbCategory').textContent = product.category[0].toUpperCase() + product.category.slice(1);
    $('crumbTitle').textContent = product.title;
    $('typeBadge').textContent = TYPE_LABELS[product.type];
    $('typeBadge').className = 'badge badge-' + product.type;
    $('condition').textContent = product.condition + ' condition';
    $('title').textContent = product.title;
    $('price').textContent = priceText(product);
    $('price').className = 'details-price price-' + product.type;
    $('location').textContent = product.city + (product.posted ? ' • Posted ' + product.posted : '');
    $('description').textContent = product.description ||
        product.title + ' in ' + product.condition.toLowerCase() + ' condition. Pickup from ' + product.city + '.';
    if (product.wants) {
        $('wants').textContent = 'Wants: ' + product.wants;
        $('wants').hidden = false;
    }

    const phone = product.phone || '01000000000';
    $('sellerName').textContent = product.seller || 'ReUse member';
    $('sellerCity').textContent = product.city;
    $('sellerPhone').textContent = phone;
    $('callBtn').href = 'tel:' + phone;

    setupGallery(product);

    // منتجات مشابهة: نفس التصنيف الأول
    const similar = PRODUCTS.filter((p) => p.id !== product.id)
        .sort((a, b) => (b.category === product.category) - (a.category === product.category))
        .slice(0, 4);

    const input = $('headerSearchInput');
    function renderSimilar() {
        const query = input.value.trim().toLowerCase();
        const list = similar.filter((p) => matchesQuery(p, query));
        $('similarGrid').replaceChildren(...list.map(makeCard));
        $('noResults').hidden = list.length > 0;
    }
    input.addEventListener('input', renderSimilar);
    renderSimilar();
});
