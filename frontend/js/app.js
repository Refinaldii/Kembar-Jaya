(function () {
    const appEl = document.getElementById('app');
    const cartBadgeEl = document.getElementById('cart-badge');
    const apiBannerEl = document.getElementById('api-status-banner');
    const apiStatusTextEl = document.getElementById('api-status-text');
    const adminLinkEl = document.getElementById('admin-panel-link');
    const pageBackButtonEl = document.getElementById('page-back-btn');
    const toastContainerEl = document.getElementById('toast-container');

    const productFilters = { q: '', category: '', sort: 'latest', page: 1 };
    const articleFilters = { q: '', category: '', page: 1 };
    let orderStatusFilter = '';
    let postLoginRedirect = '#/home';
    let lastProductsCache = [];
    const routeHistory = [];
    let routeHistoryIndex = -1;

    function esc(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(amount) {
        return 'Rp' + Math.round(Number(amount || 0)).toLocaleString('id-ID');
    }

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    }

    function sanitizeArticleHtml(raw) {
        if (!raw) return '<p>Konten artikel belum tersedia.</p>';
        const looksHtml = /<(p|h[1-6]|ul|ol|li|br|strong|em|blockquote)\b/i.test(raw);
        if (!looksHtml) {
            return raw
                .split(/\n{2,}/)
                .map((block) => `<p>${esc(block).replace(/\n/g, '<br>')}</p>`)
                .join('');
        }
        const tpl = document.createElement('template');
        tpl.innerHTML = raw;
        tpl.content.querySelectorAll('script, iframe, object, embed, style').forEach((node) => node.remove());
        tpl.content.querySelectorAll('*').forEach((el) => {
            [...el.attributes].forEach((attr) => {
                if (/^on/i.test(attr.name)) {
                    el.removeAttribute(attr.name);
                }
                if ((attr.name === 'href' || attr.name === 'src') && /^\s*javascript:/i.test(attr.value)) {
                    el.removeAttribute(attr.name);
                }
            });
        });
        return tpl.innerHTML;
    }

    function toast(message, isError = false) {
        const el = document.createElement('div');
        el.className = 'toast' + (isError ? ' error' : '');
        el.textContent = message;
        toastContainerEl.appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    function showApiBanner(message) {
        apiStatusTextEl.textContent = message;
        apiBannerEl.classList.remove('hidden');
    }

    function hideApiBanner() {
        apiBannerEl.classList.add('hidden');
    }

    function syncNavbar() {
        cartBadgeEl.textContent = String(window.KJF_STORE.getCartCount());
        adminLinkEl.href = window.KJF_CONFIG.getBackendOrigin() + '/admin';

        const user = window.KJF_STORE.getUser();
        const isLoggedIn = window.KJF_STORE.isLoggedIn();
        const isAdmin = isLoggedIn && user.role === 'admin';
        adminLinkEl.closest('li').classList.toggle('hidden', !isAdmin);
        document.querySelectorAll('.auth-only').forEach((el) => el.classList.toggle('hidden', !isLoggedIn));
        document.querySelectorAll('.guest-only').forEach((el) => el.classList.toggle('hidden', isLoggedIn));
        const userChip = document.getElementById('user-name-chip');
        if (userChip && user) {
            userChip.textContent = user.name || user.email;
        }

        const hash = window.location.hash || '#/home';
        const activeRoute = hash.replace(/^#\//, '').split('/')[0] || 'home';
        pageBackButtonEl.classList.toggle('hidden', activeRoute === 'home');
        document.querySelectorAll('.nav-links a[data-route]').forEach((a) => {
            a.classList.toggle('active', a.dataset.route === activeRoute);
        });
    }

    function productCardHtml(p) {
        const imgStyle = p.image_url ? `style="background-image:url('${esc(p.image_url)}')"` : '';
        const imgText = p.image_url ? '' : `🌱 ${esc(p.category?.name || 'Produk')}`;
        const catName = esc(p.category?.name || 'Umum');
        const stockState = p.stock > 0
            ? `<span class="stock-state ${p.stock <= 5 ? 'low' : ''}">Stok: ${p.stock}</span>`
            : '<span class="stock-state out">Stok Habis</span>';

        return `
            <div class="card">
                <div class="card-img" ${imgStyle}>${imgText}</div>
                <div class="card-body">
                    <div class="card-meta">${catName}</div>
                    <div class="card-stock-status">${stockState}</div>
                    <div class="card-title">${esc(p.name)}</div>
                    <div class="card-text">${esc((p.description || '').slice(0, 75))}${(p.description || '').length > 75 ? '...' : ''}</div>
                    <div class="card-price">${formatRupiah(p.price)}</div>
                    <div style="display:flex; gap:8px; margin-top:12px;">
                        <a href="#/products/${p.id}" class="btn btn-sm" style="flex:1;">Detail</a>
                        ${p.stock > 0 ? `<button type="button" class="btn btn-sm btn-dark" style="flex:1;" data-quick-add="${p.id}">+ Keranjang</button>` : '<button type="button" class="btn btn-sm btn-dark" style="flex:1;" disabled>Tidak tersedia</button>'}
                    </div>
                </div>
            </div>
        `;
    }

    function articleCardHtml(a) {
        const imgStyle = a.image_url ? `style="background-image:url('${esc(a.image_url)}')"` : '';
        const imgText = a.image_url ? '' : `📰 ${esc(a.category || 'Edukasi')}`;
        const slugOrId = encodeURIComponent(a.slug || a.id);

        return `
            <div class="card">
                <div class="card-img" ${imgStyle}>${imgText}</div>
                <div class="card-body">
                    <div class="card-meta">${esc(a.category || 'Edukasi')} &bull; ${formatDate(a.created_at)}</div>
                    <div class="card-title">${esc(a.title)}</div>
                    <div class="card-text">${esc(a.excerpt || '')}</div>
                    <div style="margin-top:14px;">
                        <a href="#/articles/${slugOrId}" class="btn btn-sm btn-block">Baca Selengkapnya</a>
                    </div>
                </div>
            </div>
        `;
    }

    async function renderHome() {
        appEl.innerHTML = '<div class="loading-box">Memuat beranda...</div>';
        const data = await window.KJF_API.getHome();
        hideApiBanner();
        lastProductsCache = data.products || [];

        const productsHtml = (data.products || []).length
            ? data.products.map(productCardHtml).join('')
            : '<div class="empty-box" style="grid-column:1/-1;">Belum ada produk unggulan.</div>';

        const articlesHtml = (data.articles || []).length
            ? data.articles
                  .map((a) => {
                      const imgStyle = a.image_url ? `style="background-image:url('${esc(a.image_url)}')"` : '';
                      const imgText = a.image_url ? '' : `📰 ${esc(a.category || 'Edukasi')}`;
                      const slugOrId = encodeURIComponent(a.slug || a.id);
                      return `
                          <div class="article-card">
                              <div class="article-img" ${imgStyle}>${imgText}</div>
                              <div class="article-content">
                                  <div class="card-meta">${esc(a.category || 'Edukasi')} &bull; ${formatDate(a.created_at)}</div>
                                  <div class="card-title">${esc(a.title)}</div>
                                  <div class="card-text" style="flex:0; margin-bottom:14px;">${esc(a.excerpt || '')}</div>
                                  <div><a href="#/articles/${slugOrId}" class="section-link">Baca Selengkapnya &rarr;</a></div>
                              </div>
                          </div>
                      `;
                  })
                  .join('')
            : '<div class="empty-box" style="grid-column:1/-1;">Belum ada berita atau artikel terbaru.</div>';
        const categories = (data.categories || []).filter((category) => Number(category.products_count) > 0);
        const categoriesHtml = categories
            .map(
                (category) =>
                    `<button type="button" class="filter-tab" data-home-category="${esc(category.slug)}">${esc(category.name)} (${category.products_count})</button>`
            )
            .join('');

        appEl.innerHTML = `
            <div class="hero">
                <div class="hero-text">KEMBAR JAYA FARM</div>
                <div class="hero-sub">Edukasi Pertanian Terpadu &amp; Produk Kebun Berkualitas untuk Semua</div>
                <div class="hero-actions">
                    <a href="#/products" class="btn btn-dark">Belanja Produk</a>
                    <a href="#/articles" class="btn btn-outline">Baca Berita &amp; Edukasi</a>
                </div>
            </div>

            <div class="section-header" style="margin-top:0;">
                <div class="section-title">Kategori Produk</div>
                <a href="#/products" class="section-link">Semua Produk &rarr;</a>
            </div>
            <div class="filter-tabs home-category-tabs">
                <button type="button" class="filter-tab" data-home-category="">Semua Produk</button>
                ${categoriesHtml}
            </div>

            <div class="grid grid-4">
                <a href="#/products" class="panel feature-panel">
                    <div style="font-size:28px; margin-bottom:8px;">🌱</div>
                    <div style="font-weight:700; margin-bottom:4px;">Produk Segar</div>
                    <div style="font-size:12px; color:var(--muted);">Bibit &amp; tanaman pilihan langsung dari kebun</div>
                </a>
                <a href="#/articles" class="panel feature-panel">
                    <div style="font-size:28px; margin-bottom:8px;">📚</div>
                    <div style="font-weight:700; margin-bottom:4px;">Edukasi Pertanian</div>
                    <div style="font-size:12px; color:var(--muted);">Artikel panduan bertani untuk pemula</div>
                </a>
                <a href="#/cart" class="panel feature-panel">
                    <div style="font-size:28px; margin-bottom:8px;">🛒</div>
                    <div style="font-weight:700; margin-bottom:4px;">Belanja Mudah</div>
                    <div style="font-size:12px; color:var(--muted);">Pemesanan praktis dengan pantauan status</div>
                </a>
                <button type="button" id="home-consult-btn" class="panel feature-panel">
                    <div style="font-size:28px; margin-bottom:8px;">💬</div>
                    <div style="font-weight:700; margin-bottom:4px;">Konsultasi Gratis</div>
                    <div style="font-size:12px; color:var(--muted);">Bantuan perawatan tanaman dari tim kami (WhatsApp segera hadir)</div>
                </button>
            </div>

            <div class="section-header">
                <div class="section-title">Produk Unggulan</div>
                <a href="#/products" class="section-link">Lihat Semua &rarr;</a>
            </div>
            <div class="grid grid-4">${productsHtml}</div>

            <div class="section-header">
                <div class="section-title">Berita &amp; Edukasi Terbaru</div>
                <a href="#/articles" class="section-link">Lihat Semua &rarr;</a>
            </div>
            <div class="grid grid-2">${articlesHtml}</div>

            <div class="panel" style="text-align:center; border:2px solid var(--primary-dark); margin-top:32px; padding:34px;">
                <h2 style="color:var(--primary-dark); margin-bottom:8px;">Mulai Bertani Sekarang!</h2>
                <p style="font-size:14px; color:var(--muted); margin-bottom:18px;">Temukan tanaman, bibit, pupuk organik, serta panduan budidaya lengkap di Kembar Jaya Farm.</p>
                <a href="#/products" class="btn btn-dark">Mulai Belanja</a>
            </div>
        `;

        appEl.querySelectorAll('[data-home-category]').forEach((button) => {
            button.addEventListener('click', () => {
                productFilters.q = '';
                productFilters.category = button.dataset.homeCategory;
                productFilters.sort = 'latest';
                productFilters.page = 1;
                window.location.hash = '#/products';
            });
        });

        const consultBtn = document.getElementById('home-consult-btn');
        if (consultBtn) {
            consultBtn.addEventListener('click', () => {
                const waDigits = String(window.KJF_CONFIG.whatsappNumber || '').replace(/\D/g, '');
                if (!waDigits) {
                    toast('Layanan Konsultasi Gratis via WhatsApp akan segera hadir.');
                    return;
                }
                const message = encodeURIComponent('Halo Kembar Jaya Farm, saya ingin konsultasi perawatan tanaman.');
                window.open(`https://wa.me/${waDigits}?text=${message}`, '_blank', 'noopener');
            });
        }
    }

    async function renderProducts() {
        appEl.innerHTML = '<div class="loading-box">Memuat katalog produk...</div>';
        const [catRes, prodRes] = await Promise.all([
            window.KJF_API.getCategories(),
            window.KJF_API.getProducts(productFilters),
        ]);
        hideApiBanner();

        const categories = (catRes.data || []).filter((category) => Number(category.products_count) > 0);
        const products = prodRes.data || [];
        const meta = prodRes.meta || { current_page: 1, last_page: 1 };
        lastProductsCache = products;

        const catOptions = categories
            .map(
                (c) =>
                    `<option value="${esc(c.slug)}" ${productFilters.category === c.slug ? 'selected' : ''}>${esc(c.name)} (${c.products_count ?? 0})</option>`
            )
            .join('');

        const paginationHtml =
            meta.last_page > 1
                ? `<div class="pagination">${Array.from({ length: meta.last_page }, (_, idx) => idx + 1)
                      .map(
                          (page) =>
                              `<button type="button" class="page-btn ${page === meta.current_page ? 'active' : ''}" data-prod-page="${page}">${page}</button>`
                      )
                      .join('')}</div>`
                : '';

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Katalog Produk</div>
            </div>

            <form id="product-filter-form" class="filter-bar">
                <input type="text" id="prod-q" class="form-input" style="flex:1; min-width:220px;" value="${esc(productFilters.q)}" placeholder="Cari tanaman, pupuk, bibit...">
                <select id="prod-cat" class="form-input" style="width:auto; min-width:180px;">
                    <option value="">Semua Kategori</option>
                    ${catOptions}
                </select>
                <select id="prod-sort" class="form-input" style="width:auto; min-width:170px;">
                    <option value="latest" ${productFilters.sort === 'latest' ? 'selected' : ''}>Urutkan: Terbaru</option>
                    <option value="price_asc" ${productFilters.sort === 'price_asc' ? 'selected' : ''}>Harga: Terendah</option>
                    <option value="price_desc" ${productFilters.sort === 'price_desc' ? 'selected' : ''}>Harga: Tertinggi</option>
                    <option value="name_asc" ${productFilters.sort === 'name_asc' ? 'selected' : ''}>Nama: A - Z</option>
                </select>
                <button type="submit" class="btn">Cari</button>
                <button type="button" id="prod-reset" class="btn btn-outline">Reset</button>
            </form>

            <div class="grid grid-4">
                ${products.length ? products.map(productCardHtml).join('') : '<div class="empty-box" style="grid-column:1/-1;">Produk tidak ditemukan.</div>'}
            </div>
            ${paginationHtml}
        `;

        document.getElementById('product-filter-form').addEventListener('submit', (e) => {
            e.preventDefault();
            productFilters.q = document.getElementById('prod-q').value.trim();
            productFilters.category = document.getElementById('prod-cat').value;
            productFilters.sort = document.getElementById('prod-sort').value;
            productFilters.page = 1;
            renderProducts().catch(handleError);
        });

        document.getElementById('prod-reset').addEventListener('click', () => {
            productFilters.q = '';
            productFilters.category = '';
            productFilters.sort = 'latest';
            productFilters.page = 1;
            renderProducts().catch(handleError);
        });

        appEl.querySelectorAll('[data-prod-page]').forEach((btn) => {
            btn.addEventListener('click', () => {
                productFilters.page = Number(btn.dataset.prodPage);
                renderProducts().catch(handleError);
            });
        });
    }

    async function renderProductDetail(id) {
        appEl.innerHTML = '<div class="loading-box">Memuat detail produk...</div>';
        const res = await window.KJF_API.getProduct(id);
        hideApiBanner();

        const p = res.data;
        const related = res.related || [];
        lastProductsCache = [p, ...related];

        const imgStyle = p.image_url ? `style="background-image:url('${esc(p.image_url)}')"` : '';
        const imgText = p.image_url ? '' : `🌱 ${esc(p.name)}`;

        let stockBadge = `<span class="status-badge status-completed">Tersedia (${p.stock} unit)</span>`;
        if (p.stock <= 0) {
            stockBadge = `<span class="status-badge status-danger">Stok Habis</span>`;
        } else if (p.stock <= 5) {
            stockBadge = `<span class="status-badge status-pending">Stok Terbatas (Sisa ${p.stock} unit)</span>`;
        }

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Detail Produk</div>
                <a href="#/products" class="section-link">&larr; Kembali ke Katalog</a>
            </div>

            <div class="product-detail">
                <div>
                    <div class="product-main-img" ${imgStyle}>${imgText}</div>
                </div>
                <div style="display:flex; flex-direction:column; gap:14px;">
                    <div class="card-meta">${esc(p.category?.name || 'Umum')}</div>
                    <h1 style="font-size:26px; color:var(--primary-dark);">${esc(p.name)}</h1>
                    <div style="font-size:28px; font-weight:800; color:var(--primary);">${formatRupiah(p.price)}</div>
                    <div>${stockBadge}</div>
                    <div style="border-top:1px solid var(--border); border-bottom:1px solid var(--border); padding:14px 0; font-size:14px; line-height:1.7; white-space:pre-line; color:#334;">
                        <strong>Deskripsi Produk:</strong>\n${esc(p.description || 'Produk pertanian berkualitas dari Kembar Jaya Farm.')}
                    </div>

                    ${
                        p.stock > 0
                            ? `
                        <div>
                            <div class="form-label">Jumlah Pembelian:</div>
                            <div class="qty-selector" style="margin-bottom:16px;">
                                <button type="button" class="qty-btn" id="detail-qty-minus">-</button>
                                <input type="number" id="detail-qty-input" class="qty-input" value="1" min="1" max="${p.stock}">
                                <button type="button" class="qty-btn" id="detail-qty-plus">+</button>
                            </div>
                            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                                <button type="button" id="btn-add-cart" class="btn" style="flex:1; min-width:170px;">+ Tambah ke Keranjang</button>
                                <button type="button" id="btn-buy-now" class="btn btn-dark" style="flex:1; min-width:170px;">Beli Sekarang &rarr;</button>
                            </div>
                        </div>
                    `
                            : '<div class="stock-unavailable" role="status"><strong>Stok sedang kosong</strong><span>Produk ini sementara belum bisa dibeli.</span><a href="#/products" class="btn btn-outline btn-sm">Lihat produk lainnya</a></div>'
                    }
                </div>
            </div>

            ${
                related.length
                    ? `
                <div class="section-header" style="margin-top:38px;">
                    <div class="section-title">Produk Terkait</div>
                </div>
                <div class="grid grid-4">${related.map(productCardHtml).join('')}</div>
            `
                    : ''
            }
        `;

        if (p.stock > 0) {
            const qtyInput = document.getElementById('detail-qty-input');
            document.getElementById('detail-qty-minus').addEventListener('click', () => {
                qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1);
            });
            document.getElementById('detail-qty-plus').addEventListener('click', () => {
                qtyInput.value = Math.min(p.stock, (parseInt(qtyInput.value, 10) || 1) + 1);
            });
            document.getElementById('btn-add-cart').addEventListener('click', () => {
                try {
                    const qty = parseInt(qtyInput.value, 10) || 1;
                    window.KJF_STORE.addToCart(p, qty);
                    toast(`"${p.name}" (${qty}x) ditambahkan ke keranjang.`);
                } catch (err) {
                    toast(err.message, true);
                }
            });
            document.getElementById('btn-buy-now').addEventListener('click', () => {
                try {
                    const qty = parseInt(qtyInput.value, 10) || 1;
                    window.KJF_STORE.addToCart(p, qty);
                    window.location.hash = '#/checkout';
                } catch (err) {
                    toast(err.message, true);
                }
            });
        }
    }

    async function renderArticles() {
        appEl.innerHTML = '<div class="loading-box">Memuat berita &amp; artikel edukasi...</div>';
        const res = await window.KJF_API.getArticles(articleFilters);
        hideApiBanner();

        const articles = res.data || [];
        const categories = res.categories || [];
        const meta = res.meta || { current_page: 1, last_page: 1 };

        const showFeatured =
            !articleFilters.q && !articleFilters.category && meta.current_page === 1 && articles.length > 0;
        const featured = showFeatured ? articles[0] : null;
        const gridArticles = showFeatured ? articles.slice(1) : articles;

        const tabsHtml = [
            `<button type="button" class="filter-tab ${!articleFilters.category ? 'active' : ''}" data-art-cat="">Semua</button>`,
            ...categories.map(
                (cat) =>
                    `<button type="button" class="filter-tab ${articleFilters.category === cat ? 'active' : ''}" data-art-cat="${esc(cat)}">${esc(cat)}</button>`
            ),
        ].join('');

        let featuredHtml = '';
        if (featured) {
            const imgStyle = featured.image_url ? `style="width:45%; min-height:260px; background-image:url('${esc(featured.image_url)}')"` : 'style="width:45%; min-height:260px;"';
            const imgText = featured.image_url ? '' : `📰 ${esc(featured.category || 'Artikel Utama')}`;
            const slugOrId = encodeURIComponent(featured.slug || featured.id);
            featuredHtml = `
                <div class="article-card" style="margin-bottom:24px;">
                    <div class="article-img" ${imgStyle}>${imgText}</div>
                    <div class="article-content">
                        <div class="card-meta">${esc(featured.category || 'Edukasi')} &bull; ${formatDate(featured.created_at)}</div>
                        <h2 style="font-size:22px; color:var(--primary-dark); margin-bottom:10px;">${esc(featured.title)}</h2>
                        <p class="card-text" style="flex:0; margin-bottom:18px;">${esc(featured.excerpt || '')}</p>
                        <div>
                            <a href="#/articles/${slugOrId}" class="btn">Baca Selengkapnya &rarr;</a>
                        </div>
                    </div>
                </div>
            `;
        }

        const paginationHtml =
            meta.last_page > 1
                ? `<div class="pagination">${Array.from({ length: meta.last_page }, (_, idx) => idx + 1)
                      .map(
                          (page) =>
                              `<button type="button" class="page-btn ${page === meta.current_page ? 'active' : ''}" data-art-page="${page}">${page}</button>`
                      )
                      .join('')}</div>`
                : '';

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Berita &amp; Artikel Edukasi Pertanian</div>
            </div>

            <form id="article-search-form" class="filter-bar">
                <input type="text" id="art-q" class="form-input" style="flex:1; min-width:220px;" value="${esc(articleFilters.q)}" placeholder="Cari berita atau panduan budidaya...">
                <button type="submit" class="btn">Cari Artikel</button>
                <button type="button" id="art-reset" class="btn btn-outline">Reset</button>
            </form>

            <div class="filter-tabs">${tabsHtml}</div>

            ${featuredHtml}

            <div class="grid grid-3">
                ${
                    gridArticles.length
                        ? gridArticles.map(articleCardHtml).join('')
                        : !featured
                          ? '<div class="empty-box" style="grid-column:1/-1;">Belum ada berita atau artikel yang cocok.</div>'
                          : ''
                }
            </div>
            ${paginationHtml}
        `;

        document.getElementById('article-search-form').addEventListener('submit', (e) => {
            e.preventDefault();
            articleFilters.q = document.getElementById('art-q').value.trim();
            articleFilters.page = 1;
            renderArticles().catch(handleError);
        });

        document.getElementById('art-reset').addEventListener('click', () => {
            articleFilters.q = '';
            articleFilters.category = '';
            articleFilters.page = 1;
            renderArticles().catch(handleError);
        });

        appEl.querySelectorAll('[data-art-cat]').forEach((btn) => {
            btn.addEventListener('click', () => {
                articleFilters.category = btn.dataset.artCat;
                articleFilters.page = 1;
                renderArticles().catch(handleError);
            });
        });

        appEl.querySelectorAll('[data-art-page]').forEach((btn) => {
            btn.addEventListener('click', () => {
                articleFilters.page = Number(btn.dataset.artPage);
                renderArticles().catch(handleError);
            });
        });
    }

    async function renderArticleDetail(slugOrId) {
        appEl.innerHTML = '<div class="loading-box">Memuat artikel...</div>';
        const res = await window.KJF_API.getArticle(slugOrId);
        hideApiBanner();

        const a = res.data;
        const related = res.related || [];
        const imgStyle = a.image_url ? `style="background-image:url('${esc(a.image_url)}')"` : '';
        const imgText = a.image_url ? '' : `📰 ${esc(a.category || 'Edukasi Pertanian')}`;

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Baca Berita &amp; Edukasi</div>
                <a href="#/articles" class="section-link">&larr; Kembali ke Daftar Berita</a>
            </div>

            <article class="article-reader">
                <div class="card-meta">${esc(a.category || 'Edukasi')} &bull; ${formatDate(a.created_at)} &bull; Oleh ${esc(a.author || 'Admin')}</div>
                <h1 style="font-size:28px; color:var(--primary-dark); line-height:1.3; margin-top:8px;">${esc(a.title)}</h1>
                <div class="article-cover" ${imgStyle}>${imgText}</div>
                <div class="article-body">${sanitizeArticleHtml(a.content)}</div>
            </article>

            ${
                related.length
                    ? `
                <div class="section-header" style="margin-top:40px;">
                    <div class="section-title">Artikel Terkait</div>
                </div>
                <div class="grid grid-3">${related.map(articleCardHtml).join('')}</div>
            `
                    : ''
            }
        `;
    }

    function renderCart() {
        const cart = window.KJF_STORE.getCart();
        const total = window.KJF_STORE.getCartTotal();

        const rowsHtml = cart.length
            ? cart
                  .map(
                      (item) => `
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:54px; height:54px; border-radius:8px; background:linear-gradient(135deg,#e8f5e9,#c8e6c9); display:flex; align-items:center; justify-content:center; background-size:cover; background-position:center; flex-shrink:0; ${item.image_url ? `background-image:url('${esc(item.image_url)}')` : ''}">
                                ${item.image_url ? '' : '🌱'}
                            </div>
                            <div>
                                <a href="#/products/${item.product_id}" style="font-weight:600; color:var(--text); text-decoration:none;">${esc(item.name)}</a>
                                <div style="font-size:12px; color:var(--muted);">Stok: ${item.stock}</div>
                            </div>
                        </div>
                    </td>
                    <td>${formatRupiah(item.price)}</td>
                    <td>
                        <div class="qty-selector">
                            <button type="button" class="qty-btn" data-cart-dec="${item.product_id}">-</button>
                            <input type="number" class="qty-input" value="${item.quantity}" min="1" max="${item.stock}" data-cart-input="${item.product_id}">
                            <button type="button" class="qty-btn" data-cart-inc="${item.product_id}">+</button>
                        </div>
                    </td>
                    <td style="font-weight:700; color:var(--primary-dark);">${formatRupiah(item.price * item.quantity)}</td>
                    <td>
                        <button type="button" class="btn btn-sm btn-danger" data-cart-remove="${item.product_id}">Hapus</button>
                    </td>
                </tr>
            `
                  )
                  .join('')
            : `<tr><td colspan="5" style="text-align:center; padding:36px; color:var(--muted);">Keranjang belanja masih kosong. <a href="#/products" class="section-link">Belanja sekarang</a>.</td></tr>`;

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Keranjang Belanja</div>
                <a href="#/products" class="section-link">&larr; Lanjut Belanja</a>
            </div>

            <div class="panel">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>

                ${
                    cart.length
                        ? `
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-top:24px; padding-top:20px; border-top:2px solid var(--border);">
                        <div>
                            <div style="font-size:20px; font-weight:700;">Total Belanja: <span style="color:var(--primary);">${formatRupiah(total)}</span></div>
                        </div>
                        <a href="#/checkout" class="btn btn-dark">Lanjut ke Pembayaran &rarr;</a>
                    </div>
                `
                        : ''
                }
            </div>
        `;

        appEl.querySelectorAll('[data-cart-dec]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.dataset.cartDec);
                const item = window.KJF_STORE.getCart().find((i) => i.product_id === id);
                if (item) {
                    window.KJF_STORE.updateCartQty(id, item.quantity - 1);
                    renderCart();
                }
            });
        });

        appEl.querySelectorAll('[data-cart-inc]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.dataset.cartInc);
                const item = window.KJF_STORE.getCart().find((i) => i.product_id === id);
                if (item) {
                    if (item.quantity >= item.stock) {
                        toast(`Stok maksimal ${item.stock} unit.`, true);
                        return;
                    }
                    window.KJF_STORE.updateCartQty(id, item.quantity + 1);
                    renderCart();
                }
            });
        });

        appEl.querySelectorAll('[data-cart-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const id = Number(input.dataset.cartInput);
                const val = Math.max(1, parseInt(input.value, 10) || 1);
                window.KJF_STORE.updateCartQty(id, val);
                renderCart();
            });
        });

        appEl.querySelectorAll('[data-cart-remove]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.dataset.cartRemove);
                window.KJF_STORE.removeFromCart(id);
                toast('Produk dihapus dari keranjang.');
                renderCart();
            });
        });
    }

    function renderCheckout() {
        const cart = window.KJF_STORE.getCart();
        if (!cart.length) {
            toast('Keranjang belanja masih kosong.', true);
            window.location.hash = '#/cart';
            return;
        }

        const user = window.KJF_STORE.getUser();
        const token = window.KJF_STORE.getToken();
        if (!user || !token) {
            postLoginRedirect = '#/checkout';
            toast('Silakan login terlebih dahulu untuk melanjutkan pembelian.');
            window.location.hash = '#/login';
            return;
        }

        const subtotal = window.KJF_STORE.getCartTotal();
        const summaryItemsHtml = cart
            .map(
                (item) => `
                <div style="display:flex; justify-content:space-between; font-size:14px; gap:10px;">
                    <span>${esc(item.name)} <strong>(x${item.quantity})</strong></span>
                    <span style="white-space:nowrap;">${formatRupiah(item.price * item.quantity)}</span>
                </div>
            `
            )
            .join('');

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Checkout &amp; Pembayaran</div>
                <a href="#/cart" class="section-link">&larr; Kembali ke Keranjang</a>
            </div>

            <div class="checkout-grid">
                <form id="checkout-form" class="panel">
                    <h3 style="color:var(--primary-dark); margin-bottom:16px;">Informasi Penerima &amp; Alamat</h3>
                    <div id="checkout-error" class="alert alert-error hidden"></div>

                    <div class="grid grid-2" style="margin:0 0 14px; gap:14px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Nama Penerima</label>
                            <input type="text" name="recipient_name" class="form-input" value="${esc(user.name || '')}" maxlength="120" autocomplete="name" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">No. Telepon / WhatsApp</label>
                            <input type="tel" id="checkout-recipient-phone" name="recipient_phone" class="form-input" placeholder="08xxxxxxxxxx" inputmode="numeric" pattern="[0-9]{10,15}" minlength="10" maxlength="12" autocomplete="tel" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="shipping_address" class="form-input" rows="3" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan..." required></textarea>
                    </div>

                    <div class="grid grid-2" style="margin:0 0 14px; gap:14px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Kota / Kecamatan</label>
                            <input type="text" name="shipping_city" class="form-input" maxlength="120" autocomplete="address-level2" placeholder="Contoh: Sleman, Yogyakarta" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Kode Pos (Opsional)</label>
                            <input type="text" id="checkout-postal-code" name="postal_code" class="form-input" inputmode="numeric" pattern="[0-9]{5}" autocomplete="postal-code" placeholder="55281">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Pengiriman (Opsional)</label>
                        <input type="text" name="notes" class="form-input" placeholder="Patokan rumah atau catatan khusus...">
                    </div>

                    <h3 style="color:var(--primary-dark); margin:20px 0 12px;">Metode Pembayaran</h3>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="bank_transfer" checked>
                        <div>
                            <div style="font-weight:600;">Transfer Bank (BCA / Mandiri)</div>
                            <div style="font-size:12px; color:var(--muted);">Konfirmasi transfer langsung dari halaman detail pesanan</div>
                        </div>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="e_wallet">
                        <div>
                            <div style="font-weight:600;">E-Wallet (GoPay / OVO / DANA)</div>
                            <div style="font-size:12px; color:var(--muted);">Pembayaran cepat via dompet digital</div>
                        </div>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cod">
                        <div>
                            <div style="font-weight:600;">Cash on Delivery (Bayar di Tempat)</div>
                            <div style="font-size:12px; color:var(--muted);">Bayar langsung saat barang diterima</div>
                        </div>
                    </label>

                    <button type="submit" id="checkout-submit" class="btn btn-dark btn-block" style="margin-top:16px; padding:14px;">Konfirmasi &amp; Buat Pesanan &rarr;</button>
                </form>

                <div class="panel">
                    <h3 style="color:var(--primary-dark); margin-bottom:16px;">Ringkasan Pesanan</h3>
                    <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:16px;">${summaryItemsHtml}</div>
                    <div style="border-top:1px solid var(--border); padding-top:12px; display:flex; flex-direction:column; gap:8px; font-size:14px;">
                        <div style="display:flex; justify-content:space-between;">
                            <span>Subtotal</span>
                            <span>${formatRupiah(subtotal)}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; color:var(--muted);">
                            <span>Ongkos Kirim</span>
                            <span>Rp0 (Menyusul)</span>
                        </div>
                    </div>
                    <div style="border-top:2px solid var(--border); margin-top:14px; padding-top:14px; display:flex; justify-content:space-between; font-size:18px; font-weight:700;">
                        <span>Total</span>
                        <span style="color:var(--primary);">${formatRupiah(subtotal)}</span>
                    </div>
                </div>
            </div>
        `;

        document.getElementById('checkout-recipient-phone').addEventListener('input', (event) => {
            event.target.value = event.target.value.replace(/\D/g, '').slice(0, 12);
        });
        document.getElementById('checkout-postal-code').addEventListener('input', (event) => {
            event.target.value = event.target.value.replace(/\D/g, '').slice(0, 5);
        });

        document.getElementById('checkout-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const errBox = document.getElementById('checkout-error');
            const submitBtn = document.getElementById('checkout-submit');
            errBox.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses pesanan...';

            try {
                const payload = {
                    recipient_name: form.recipient_name.value.trim(),
                    recipient_phone: form.recipient_phone.value.trim(),
                    shipping_address: form.shipping_address.value.trim(),
                    shipping_city: form.shipping_city.value.trim(),
                    postal_code: form.postal_code.value.trim() || null,
                    notes: form.notes.value.trim() || null,
                    payment_method: form.payment_method.value,
                    items: cart.map((item) => ({
                        product_id: item.product_id,
                        quantity: item.quantity,
                    })),
                };

                const res = await window.KJF_API.createOrder(payload);
                orderStatusFilter = '';
                window.KJF_STORE.clearCart();
                toast(res.message || 'Pesanan berhasil dibuat!');
                window.location.hash = `#/orders/${res.data.id}`;
            } catch (err) {
                errBox.textContent = err.message;
                errBox.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Konfirmasi & Buat Pesanan →';
            }
        });
    }

    async function renderOrders() {
        if (!window.KJF_STORE.getToken()) {
            postLoginRedirect = '#/orders';
            window.location.hash = '#/login';
            return;
        }

        appEl.innerHTML = '<div class="loading-box">Memuat riwayat pesanan...</div>';
        const res = await window.KJF_API.getOrders(orderStatusFilter);
        hideApiBanner();

        const orders = res.data || [];
        const statuses = [
            ['', 'Semua'],
            ['pending', 'Menunggu'],
            ['paid', 'Dibayar / Diproses'],
            ['shipped', 'Dikirim'],
            ['completed', 'Selesai'],
        ];

        const tabsHtml = statuses
            .map(
                ([val, label]) =>
                    `<button type="button" class="filter-tab ${orderStatusFilter === val ? 'active' : ''}" data-order-status="${val}">${label}</button>`
            )
            .join('');

        const rowsHtml = orders.length
            ? orders
                  .map((o) => {
                      const totalItems = (o.items || []).reduce((sum, i) => sum + Number(i.quantity || 0), 0);
                      return `
                          <tr>
                              <td style="font-weight:700; color:var(--primary-dark);">${esc(o.order_number)}</td>
                              <td style="font-size:13px;">${formatDate(o.created_at)}</td>
                              <td style="font-size:13px;">${totalItems} item</td>
                              <td style="font-size:13px;">${esc(o.payment_method_label)}</td>
                              <td style="font-weight:700;">${formatRupiah(o.total_amount)}</td>
                              <td><span class="status-badge status-${esc(o.status)}">${esc(o.status_label)}</span></td>
                              <td><a href="#/orders/${o.id}" class="btn btn-sm">Detail</a></td>
                          </tr>
                      `;
                  })
                  .join('')
            : `<tr><td colspan="7" style="text-align:center; padding:36px; color:var(--muted);">Belum ada pesanan. <a href="#/products" class="section-link">Belanja sekarang</a>.</td></tr>`;

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Riwayat Pesanan Saya</div>
            </div>
            <div class="filter-tabs">${tabsHtml}</div>
            <div class="panel">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Tanggal</th>
                                <th>Item</th>
                                <th>Metode</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>
        `;

        appEl.querySelectorAll('[data-order-status]').forEach((btn) => {
            btn.addEventListener('click', () => {
                orderStatusFilter = btn.dataset.orderStatus;
                renderOrders().catch(handleError);
            });
        });
    }

    async function renderOrderDetail(id) {
        if (!window.KJF_STORE.getToken()) {
            postLoginRedirect = `#/orders/${id}`;
            window.location.hash = '#/login';
            return;
        }

        appEl.innerHTML = '<div class="loading-box">Memuat detail pesanan...</div>';
        const res = await window.KJF_API.getOrder(id);
        hideApiBanner();

        const o = res.data;
        const canUploadPaymentProof = o.status === 'pending' && o.payment_method !== 'cod';

        appEl.innerHTML = `
            <div class="page-bar">
                <div class="page-title">Detail Pesanan ${esc(o.order_number)}</div>
                <a href="#/orders" class="section-link">&larr; Kembali ke Riwayat Pesanan</a>
            </div>

            <div class="grid grid-2" style="margin-top:0;">
                <div class="panel">
                    <h3 style="color:var(--primary-dark); margin-bottom:12px;">Informasi Pesanan</h3>
                    <p style="font-size:14px; line-height:1.9;">
                        <strong>No. Pesanan:</strong> ${esc(o.order_number)}<br>
                        <strong>Tanggal:</strong> ${formatDate(o.created_at)}<br>
                        <strong>Status:</strong> <span class="status-badge status-${esc(o.status)}">${esc(o.status_label)}</span><br>
                        <strong>Pembayaran:</strong> ${esc(o.payment_method_label)}
                    </p>
                    ${
                        canUploadPaymentProof
                            ? `
                        <div style="margin-top:16px; padding:16px; background:#f8fbf8; border-radius:10px; border:1px solid var(--border);">
                            <div style="font-weight:700; color:var(--primary-dark); margin-bottom:6px;">Instruksi Pembayaran</div>
                            <p style="font-size:13px; color:var(--muted); line-height:1.6; margin-bottom:12px;">
                                ${
                                    o.payment_method === 'bank_transfer'
                                        ? `Transfer sebesar <strong>${formatRupiah(o.total_amount)}</strong> ke Rekening BCA <strong>780-561-6393</strong> a.n. <strong>Kembar Jaya Farm</strong>.`
                                        : `Bayar melalui E-Wallet sebesar <strong>${formatRupiah(o.total_amount)}</strong> ke nomor <strong>0812-3456-7890</strong> a.n. <strong>Kembar Jaya Farm</strong>.`
                                }
                            </p>
                            ${
                                o.has_payment_proof
                                    ? '<div class="alert alert-info" role="status">Bukti sudah dikirim dan menunggu verifikasi admin. <button type="button" id="btn-download-payment-proof" class="btn btn-sm">Unduh bukti</button></div>'
                                    : ''
                            }
                            <form id="payment-proof-form">
                                <div id="payment-proof-error" class="alert alert-error hidden" role="alert"></div>
                                <div class="form-group">
                                    <label class="form-label" for="payment-proof-file">Bukti pembayaran (JPG, PNG, WEBP, atau PDF; maks. 5 MB)</label>
                                    <input type="file" id="payment-proof-file" class="form-input" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
                                </div>
                                <button type="submit" id="payment-proof-submit" class="btn">${o.has_payment_proof ? 'Ganti Bukti' : 'Kirim Bukti Pembayaran'}</button>
                            </form>
                        </div>
                    `
                            : ''
                    }
                </div>

                <div class="panel">
                    <h3 style="color:var(--primary-dark); margin-bottom:12px;">Alamat Pengiriman</h3>
                    <p style="font-size:14px; line-height:1.9;">
                        <strong>Penerima:</strong> ${esc(o.recipient_name || '-')}<br>
                        <strong>Telepon:</strong> ${esc(o.recipient_phone || '-')}<br>
                        <strong>Alamat:</strong> ${esc(o.shipping_address)}<br>
                        <strong>Kota / Kode Pos:</strong> ${esc(o.shipping_city || '-')} ${o.postal_code ? `(${esc(o.postal_code)})` : ''}<br>
                        ${o.notes ? `<strong>Catatan:</strong> ${esc(o.notes)}` : ''}
                    </p>
                </div>
            </div>

            <div class="panel" style="margin-top:20px;">
                <h3 style="color:var(--primary-dark); margin-bottom:12px;">Daftar Produk</h3>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${(o.items || [])
                                .map(
                                    (item) => `
                                <tr>
                                    <td style="font-weight:600;">${esc(item.product_name)}</td>
                                    <td>${formatRupiah(item.price)}</td>
                                    <td>${item.quantity}</td>
                                    <td style="font-weight:700;">${formatRupiah(item.subtotal)}</td>
                                </tr>
                            `
                                )
                                .join('')}
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:16px; text-align:right; font-size:18px; font-weight:800; color:var(--primary-dark);">
                    Total: ${formatRupiah(o.total_amount)}
                </div>
            </div>
        `;

        const paymentProofForm = document.getElementById('payment-proof-form');
        if (paymentProofForm) {
            paymentProofForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const fileInput = document.getElementById('payment-proof-file');
                const errorBox = document.getElementById('payment-proof-error');
                const submitButton = document.getElementById('payment-proof-submit');
                const file = fileInput.files[0];
                if (!file) return;

                errorBox.classList.add('hidden');
                submitButton.disabled = true;
                submitButton.textContent = 'Mengunggah...';

                try {
                    const uploadRes = await window.KJF_API.uploadPaymentProof(o.id, file);
                    toast(uploadRes.message || 'Bukti pembayaran berhasil dikirim.');
                    await renderOrderDetail(o.id);
                } catch (err) {
                    errorBox.textContent = err.message;
                    errorBox.classList.remove('hidden');
                    submitButton.disabled = false;
                    submitButton.textContent = o.has_payment_proof ? 'Ganti Bukti' : 'Kirim Bukti Pembayaran';
                }
            });
        }

        const downloadProofButton = document.getElementById('btn-download-payment-proof');
        if (downloadProofButton) {
            downloadProofButton.addEventListener('click', async () => {
                downloadProofButton.disabled = true;
                try {
                    const proof = await window.KJF_API.getPaymentProof(o.id);
                    const extension = o.payment_proof_extension || (proof.type === 'application/pdf' ? 'pdf' : (proof.type.split('/')[1] || 'jpg'));
                    const url = URL.createObjectURL(proof);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = `bukti-pembayaran-${o.order_number}.${extension}`;
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(url), 60000);
                } catch (err) {
                    toast(err.message, true);
                } finally {
                    downloadProofButton.disabled = false;
                }
            });
        }
    }

    function renderAuth() {
        appEl.innerHTML = `
            <div class="panel auth-box">
                <div style="text-align:center; margin-bottom:18px;">
                    <div style="font-size:28px; margin-bottom:6px;">🌿</div>
                    <h2 style="color:var(--primary-dark);">Kembar Jaya Farm</h2>
                    <p style="font-size:13px; color:var(--muted);">Masuk atau buat akun untuk berbelanja</p>
                </div>

                <div class="auth-tabs">
                    <button type="button" id="tab-login" class="btn">Masuk</button>
                    <button type="button" id="tab-register" class="btn btn-outline">Daftar</button>
                </div>

                <div id="auth-error" class="alert alert-error hidden"></div>

                <form id="login-form">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="contoh@email.com" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <div style="text-align:right; margin:-4px 0 14px;">
                        <a href="#/forgot-password" class="section-link" style="font-size:13px;">Lupa password?</a>
                    </div>
                    <button type="submit" class="btn btn-dark btn-block">Masuk</button>
                </form>

                <form id="register-form" class="hidden">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" class="form-input" placeholder="Nama lengkap Anda" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="contoh@email.com" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-input" placeholder="Ulangi password" required>
                    </div>
                    <button type="submit" class="btn btn-dark btn-block">Daftar Akun</button>
                </form>
            </div>
        `;

        const tabLogin = document.getElementById('tab-login');
        const tabReg = document.getElementById('tab-register');
        const loginForm = document.getElementById('login-form');
        const regForm = document.getElementById('register-form');
        const errBox = document.getElementById('auth-error');

        tabLogin.addEventListener('click', () => {
            errBox.classList.add('hidden');
            loginForm.classList.remove('hidden');
            regForm.classList.add('hidden');
            tabLogin.classList.remove('btn-outline');
            tabReg.classList.add('btn-outline');
        });

        tabReg.addEventListener('click', () => {
            errBox.classList.add('hidden');
            regForm.classList.remove('hidden');
            loginForm.classList.add('hidden');
            tabReg.classList.remove('btn-outline');
            tabLogin.classList.add('btn-outline');
        });

        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            errBox.classList.add('hidden');
            try {
                const res = await window.KJF_API.login(loginForm.email.value.trim(), loginForm.password.value);
                orderStatusFilter = '';
                window.KJF_STORE.setAuth(res.token, res.user);
                toast('Berhasil masuk!');
                const dest = postLoginRedirect || '#/home';
                postLoginRedirect = '#/home';
                window.location.hash = dest;
            } catch (err) {
                errBox.textContent = err.message;
                errBox.classList.remove('hidden');
            }
        });

        regForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            errBox.classList.add('hidden');
            try {
                const res = await window.KJF_API.register({
                    name: regForm.name.value.trim(),
                    email: regForm.email.value.trim(),
                    password: regForm.password.value,
                    password_confirmation: regForm.password_confirmation.value,
                });
                orderStatusFilter = '';
                window.KJF_STORE.setAuth(res.token, res.user);
                toast('Registrasi berhasil!');
                const dest = postLoginRedirect || '#/home';
                postLoginRedirect = '#/home';
                window.location.hash = dest;
            } catch (err) {
                errBox.textContent = err.message;
                errBox.classList.remove('hidden');
            }
        });
    }

    function renderForgotPassword() {
        appEl.innerHTML = `
            <div class="panel auth-box">
                <div style="text-align:center; margin-bottom:18px;">
                    <div style="font-size:28px; margin-bottom:6px;">🔑</div>
                    <h2 style="color:var(--primary-dark);">Lupa Password?</h2>
                    <p style="font-size:13px; color:var(--muted);">Masukkan email Anda untuk menerima link reset password.</p>
                </div>

                <div id="forgot-success" class="alert alert-info hidden"></div>
                <div id="forgot-error" class="alert alert-error hidden"></div>

                <form id="forgot-password-form">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="contoh@email.com" required>
                    </div>
                    <button type="submit" id="forgot-submit-btn" class="btn btn-dark btn-block">Kirim Link Reset Password</button>
                </form>

                <div style="text-align:center; margin-top:16px; font-size:13px;">
                    Ingat password? <a href="#/login" class="section-link">Kembali ke Login</a>
                </div>
            </div>
        `;

        document.getElementById('forgot-password-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const successBox = document.getElementById('forgot-success');
            const errBox = document.getElementById('forgot-error');
            const submitBtn = document.getElementById('forgot-submit-btn');

            successBox.classList.add('hidden');
            errBox.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mengirim...';

            try {
                const res = await window.KJF_API.forgotPassword(form.email.value.trim());
                successBox.textContent = res.message || 'Link reset password telah dikirim ke email Anda.';
                successBox.classList.remove('hidden');
                form.reset();
            } catch (err) {
                errBox.textContent = err.message;
                errBox.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Kirim Link Reset Password';
            }
        });
    }

    function renderResetPassword(queryString) {
        const qs = new URLSearchParams(queryString || '');
        const token = qs.get('token') || '';
        const email = qs.get('email') || '';

        appEl.innerHTML = `
            <div class="panel auth-box">
                <div style="text-align:center; margin-bottom:18px;">
                    <div style="font-size:28px; margin-bottom:6px;">🔒</div>
                    <h2 style="color:var(--primary-dark);">Buat Password Baru</h2>
                    <p style="font-size:13px; color:var(--muted);">Masukkan password baru untuk akun Anda.</p>
                </div>

                <div id="reset-error" class="alert alert-error hidden"></div>

                <form id="reset-password-form">
                    <input type="hidden" name="token" value="${esc(token)}">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" value="${esc(email)}" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="contoh@email.com" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-input" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" class="form-input" placeholder="Ulangi password baru" required>
                    </div>
                    <button type="submit" id="reset-submit-btn" class="btn btn-dark btn-block">Simpan Password Baru</button>
                </form>
            </div>
        `;

        document.getElementById('reset-password-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const errBox = document.getElementById('reset-error');
            const submitBtn = document.getElementById('reset-submit-btn');

            errBox.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            try {
                const res = await window.KJF_API.resetPassword({
                    token: form.token.value.trim(),
                    email: form.email.value.trim(),
                    password: form.password.value,
                    password_confirmation: form.password_confirmation.value,
                });
                toast(res.message || 'Password berhasil direset.');
                window.location.hash = '#/login';
            } catch (err) {
                errBox.textContent = err.message;
                errBox.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Simpan Password Baru';
            }
        });
    }

    function handleError(err) {
        if (err && err.status === 401) {
            postLoginRedirect = window.location.hash || '#/home';
            toast('Sesi berakhir, silakan login kembali.', true);
            window.location.hash = '#/login';
            return;
        }
        if (err && err.isNetworkError) {
            showApiBanner(err.message);
        }
        appEl.innerHTML = `
            <div class="empty-box">
                <h3 style="color:var(--danger); margin-bottom:8px;">Gagal Memuat Data</h3>
                <p style="margin-bottom:16px;">${esc(err ? err.message : 'Terjadi kesalahan.')}</p>
                <button type="button" class="btn" id="retry-route-btn">Coba Lagi</button>
            </div>
        `;
        const retryBtn = document.getElementById('retry-route-btn');
        if (retryBtn) {
            retryBtn.addEventListener('click', () => router());
        }
    }

    function navigateBack() {
        const homeRoute = '#/home';
        const currentRoute = window.location.hash || homeRoute;

        if (routeHistoryIndex > 0) {
            routeHistoryIndex -= 1;
            window.location.hash = routeHistory[routeHistoryIndex];
            return;
        }

        if (currentRoute !== homeRoute) {
            routeHistory.splice(0, routeHistory.length, homeRoute);
            routeHistoryIndex = 0;
            window.location.hash = homeRoute;
        }
    }

    async function router() {
        const currentRoute = window.location.hash || '#/home';
        const raw = currentRoute.replace(/^#\/?/, '');
        const [pathPart, queryPart = ''] = raw.split('?');
        const parts = pathPart.split('/').filter(Boolean);
        const route = parts[0] || 'home';
        const param = parts[1] ? decodeURIComponent(parts[1]) : null;

        const isPublicRoute =
            route === 'home' || route === 'login' || route === 'forgot-password' || route === 'reset-password';
        if (!window.KJF_STORE.isLoggedIn() && !isPublicRoute) {
            postLoginRedirect = currentRoute;
            toast('Silakan login terlebih dahulu untuk mengakses halaman ini.');
            window.location.hash = '#/login';
            return;
        }

        if (routeHistory[routeHistoryIndex] !== currentRoute) {
            routeHistory.splice(routeHistoryIndex + 1);
            routeHistory.push(currentRoute);
            routeHistoryIndex = routeHistory.length - 1;
        }

        syncNavbar();
        document.getElementById('nav-links').classList.remove('open');

        try {
            if (route === 'home') {
                await renderHome();
            } else if (route === 'products' && param) {
                await renderProductDetail(param);
            } else if (route === 'products') {
                await renderProducts();
            } else if (route === 'articles' && param) {
                await renderArticleDetail(param);
            } else if (route === 'articles') {
                await renderArticles();
            } else if (route === 'cart') {
                renderCart();
            } else if (route === 'checkout') {
                renderCheckout();
            } else if (route === 'orders' && param) {
                await renderOrderDetail(param);
            } else if (route === 'orders') {
                await renderOrders();
            } else if (route === 'login') {
                renderAuth();
            } else if (route === 'forgot-password') {
                renderForgotPassword();
            } else if (route === 'reset-password') {
                renderResetPassword(queryPart);
            } else {
                await renderHome();
            }
        } catch (err) {
            handleError(err);
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Global delegated quick-add-to-cart button
    appEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-quick-add]');
        if (!btn) return;
        const id = Number(btn.dataset.quickAdd);
        if (!window.KJF_STORE.isLoggedIn()) {
            postLoginRedirect = `#/products/${id}`;
            toast('Silakan login terlebih dahulu untuk menambahkan produk ke keranjang.');
            window.location.hash = '#/login';
            return;
        }
        const prod = lastProductsCache.find((p) => p.id === id);
        if (!prod) return;
        try {
            window.KJF_STORE.addToCart(prod, 1);
            toast(`"${prod.name}" ditambahkan ke keranjang.`);
        } catch (err) {
            toast(err.message, true);
        }
    });

    document.getElementById('nav-toggle').addEventListener('click', () => {
        document.getElementById('nav-links').classList.toggle('open');
    });

    pageBackButtonEl.addEventListener('click', navigateBack);

    document.getElementById('logout-btn').addEventListener('click', () => {
        orderStatusFilter = '';
        postLoginRedirect = '#/home';
        window.KJF_STORE.clearAuth();
        toast('Anda telah keluar.');
        window.location.hash = '#/home';
    });

    document.getElementById('api-retry-btn').addEventListener('click', () => {
        syncNavbar();
        router();
    });

    window.addEventListener('kjf:state-changed', syncNavbar);
    window.addEventListener('hashchange', router);

    router();
})();
