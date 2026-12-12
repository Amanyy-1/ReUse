// دوال مشتركة: مسار الصور، السعر، وشكل الكارت
const ROOT = document.body.dataset.root || "./";
const TYPE_LABELS = { sell: "Sell", donate: "Donate", swap: "Swap" };

function imageUrl(src) {
    if (/^(https?:|data:)/i.test(src)) return src;
    let path = src.replace(/\\/g, "/").replace(/^(\.\.?\/|\/)+/, "");
    if (path.startsWith("uploads/")) path = "assets/" + path;
    if (!path.startsWith("assets/")) path = "assets/uploads/Images/" + path;
    return ROOT + path;
}

function priceText(p) {
    if (p.type === "donate") return "Free";
    const value = "EGP " + p.price.toLocaleString("en-US");
    return p.type === "swap" ? "~ " + value : value;
}

// لو الصورة مش موجودة بتتشال ويظهر المربع الرمادي
function makeImage(src, alt) {
    const img = document.createElement("img");
    img.src = imageUrl(src);
    img.alt = alt;
    img.addEventListener("error", () => img.remove());
    return img;
}

function makeCard(p) {
    const card = document.createElement("a");
    card.className = "product-card";
    card.href = ROOT + "pages/product-details.html?id=" + encodeURIComponent(p.id);
    card.dataset.category = p.category;
    card.innerHTML = `
        <div class="card-thumb"><span class="badge badge-${p.type}">${TYPE_LABELS[p.type]}</span></div>
        <div class="card-body">
            <h3 class="card-title">${p.title}</h3>
            <p class="card-meta">${p.condition} &bull; ${p.city}</p>
            <div class="card-price price-${p.type}">${priceText(p)}</div>
            ${p.wants ? `<p class="card-wants">Wants: ${p.wants}</p>` : ""}
        </div>`;
    if (p.images && p.images[0]) card.querySelector(".card-thumb").prepend(makeImage(p.images[0], p.title));
    return card;
}

function matchesQuery(p, query) {
    const text = [p.title, p.city, p.condition, p.category, TYPE_LABELS[p.type], p.wants || ""].join(" ").toLowerCase();
    return text.includes(query);
}