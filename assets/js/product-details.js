(function () {
  "use strict";

  // لازم نمسك الـ script الحالي دلوقتي (قبل أي callback) عشان نعرف مكان المشروع
  const SELF = document.currentScript;
  const ROOT = new URL("../../", SELF.src).href; // فولدر المشروع (assets/js/ -> ../../)
  const DETAILS_URL = ROOT + "pages/product-details.html?id=";
  const DEFAULT_ID = "oak-desk";        // لو الصفحة اتفتحت من غير ?id=
  const DEFAULT_PHONE = "01000000000";  // للمنتجات اللي ملهاش phone في products.js
  const TYPE_LABELS = { sell: "Sell", donate: "Donate", swap: "Swap" };

  /* ---------- أدوات صغيرة ---------- */
  const norm = (s) => String(s || "").trim().toLowerCase().replace(/\s+/g, " ");
  const cap = (s) => (s ? s[0].toUpperCase() + s.slice(1) : "");
  const detailsUrl = (p) => DETAILS_URL + encodeURIComponent(p.id);

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function imgUrl(src) {
    if (!src) return "";
    if (/^(https?:|data:)/i.test(src)) return src;
    let path = src.replace(/\\/g, "/").replace(/^(\.\.?\/|\/)+/, "");
    if (path.startsWith("uploads/")) path = "assets/" + path;
    if (!path.startsWith("assets/")) path = "assets/uploads/Images/" + path;
    return ROOT + path;
  }

  function priceText(p) {
    if (p.type === "donate") return "Free";
    const value = "EGP " + Number(p.price).toLocaleString("en-US");
    return p.type === "swap" ? "~ " + value : value;
  }

  function matches(p, query) {
    return [p.title, p.city, p.condition, p.category, TYPE_LABELS[p.type], p.wants || ""]
      .join(" ")
      .toLowerCase()
      .includes(query);
  }

  // لو products.js مش محمّل في الصفحة (زي donate و product-details) نحمّله إحنا
  function withProducts(callback) {
    if (typeof PRODUCTS !== "undefined") return callback();
    const script = document.createElement("script");
    script.src = new URL("products.js", SELF.src).href;
    script.onload = callback;
    script.onerror = () => console.error("product-details.js: مقدرتش أحمّل products.js");
    document.head.appendChild(script);
  }

  /* ---------- صفحة Donate: الكروت الثابتة تفتح التفاصيل ---------- */
  function wireDonateCards() {
    document.querySelectorAll(".products .card").forEach((card) => {
      const title = norm(card.querySelector("h3") && card.querySelector("h3").textContent);
      const product =
        PRODUCTS.find((p) => p.type === "donate" && norm(p.title) === title) ||
        PRODUCTS.find((p) => norm(p.title) === title);

      if (!product) {
        console.warn("مفيش منتج في products.js بالاسم ده:", title);
        return;
      }

      const open = () => (location.href = detailsUrl(product));
      card.setAttribute("role", "link");
      card.tabIndex = 0;
      card.addEventListener("click", open);
      card.addEventListener("keydown", (e) => {
        if (e.key === "Enter") open();
      });
    });
  }

  /* ---------- صفحة Product Details ---------- */
  function renderDetails() {
    const $ = (selector) => document.querySelector(selector);
    const id = new URLSearchParams(location.search).get("id") || DEFAULT_ID;
    const product = PRODUCTS.find((p) => p.id === id);

    if (!product) {
      const msg = el("p", "", "Product not found. ");
      const back = el("a", "", "Back to home");
      back.href = ROOT + "index.html";
      msg.style.cssText = "padding:60px 0;text-align:center;font-size:16px";
      msg.append(back);
      $("main").replaceChildren(msg);
      return;
    }

    document.title = "ReUse - " + product.title;

    // breadcrumb
    $(".breadcrumb a:nth-of-type(2)").textContent = cap(product.category);
    $(".breadcrumb strong").textContent = product.title;

    // الصورة
    const mainImg = $("#mainImage");
    mainImg.src = imgUrl(product.images && product.images[0]);
    mainImg.alt = product.title;

    // النوع + الحالة + العنوان + السعر + المكان
    const tag = $(".product-meta .tag");
    tag.textContent = TYPE_LABELS[product.type];
    tag.className = "tag " + product.type;
    $(".product-meta .condition").textContent = product.condition + " condition";
    $(".product-info h1").textContent = product.title;
    $(".product-info .price").textContent = priceText(product);
    $(".product-info .location").textContent =
      product.city + (product.posted ? " • Posted " + product.posted : "");

    // الوصف (+ "Wants" لو Swap)
    const desc = $(".product-info .description");
    desc.textContent =
      product.description ||
      product.title + " in " + product.condition.toLowerCase() + " condition. Pickup from " + product.city + ".";
    if (product.wants) {
      const wants = el("p", "description");
      wants.append(el("strong", "", "Wants: "), product.wants);
      desc.after(wants);
    }

    // البائع
    const phone = product.phone || DEFAULT_PHONE;
    $(".seller-info h4").textContent = product.seller || "ReUse member";
    $(".seller-info p").replaceChildren(product.city + " • Phone: ", el("strong", "", phone));
    $(".call-btn").href = "tel:" + phone;

    // Similar items (نفس التصنيف الأول) + البحث فوق
    const grid = $("#similarGrid");
    const none = $("#noResults");
    const input = $("#headerSearchInput");
    const form = $("#headerSearchForm");
    const others = PRODUCTS.filter((p) => p.id !== product.id);
    const similar = others
      .slice()
      .sort((a, b) => (b.category === product.category) - (a.category === product.category))
      .slice(0, 4);

    function similarCard(p) {
      const card = el("a", "item-card");
      card.href = detailsUrl(p);
      card.style.cssText = "display:block;color:inherit;text-decoration:none";

      const thumb = el("div", "item-image");
      if (p.images && p.images[0]) {
        const img = el("img");
        img.src = imgUrl(p.images[0]);
        img.alt = p.title;
        img.addEventListener("error", () => img.remove());
        thumb.append(img);
      }

      const priceClass = p.type === "donate" ? " free" : p.type === "swap" ? " swap-price" : "";
      card.append(
        thumb,
        el("span", "tag " + p.type, TYPE_LABELS[p.type]),
        el("h3", "", p.title),
        el("p", "", p.condition + " • " + p.city),
        el("strong", "item-price" + priceClass, priceText(p))
      );
      return card;
    }

    function renderSimilar() {
      const query = norm(input.value);
      const list = query ? others.filter((p) => matches(p, query)) : similar;
      grid.replaceChildren(...list.map(similarCard));
      none.hidden = list.length > 0;
    }

    input.addEventListener("input", renderSimilar);
    form.addEventListener("submit", (e) => e.preventDefault()); // عشان الـ ?id= ما يضيعش
    renderSimilar();
  }

  /* ---------- تشغيل ---------- */
  function init() {
    if (document.querySelector(".product-layout")) return withProducts(renderDetails);
    if (document.querySelector(".products .card")) return withProducts(wireDonateCards);
    // index.html و swap.html: الكروت لينكات جاهزة من cards.js
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();