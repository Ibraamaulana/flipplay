const isLiveServerPage = window.location.port !== ''
    && !['80', '443', '8000'].includes(window.location.port);
const API_ORIGIN = isLiveServerPage
    ? `${window.location.protocol}//${window.location.hostname}:8000`
    : window.location.origin;
const API_BASE = `${API_ORIGIN}/api/v1`;
const CATEGORIES = ['Anime', 'Drama', 'Manga', 'Light Novel'];
const GENRES = ['Action', 'Adventure', 'Comedy', 'Drama', 'Family', 'Fantasy', 'Historical', 'Horror', 'Mystery', 'Romance', 'Sci-Fi', 'Slice of Life', 'Thriller'];
const root = document.querySelector('#app');
const header = document.querySelector('#site-header');
function storedUser() {
    try {
        return JSON.parse(localStorage.getItem('flipplay_user') || 'null');
    } catch {
        localStorage.removeItem('flipplay_user');

        return null;
    }
}

const session = {
    token: localStorage.getItem('flipplay_token'),
    user: storedUser(),
};
let renderSequence = 0;
let creatorItems = new Map();
let editingMediaId = null;

function escapeHtml(value) {
    const element = document.createElement('span');
    element.textContent = value ?? '';

    return element.innerHTML;
}

function imageUrl(url) {
    if (!url) {
        return '';
    }

    try {
        const parsed = new URL(url, API_ORIGIN);

        return parsed.pathname.startsWith('/storage/')
            ? `${API_ORIGIN}${parsed.pathname}${parsed.search}`
            : parsed.href;
    } catch {
        return '';
    }
}

function coverMarkup(url, title, className = '') {
    const source = imageUrl(url);
    const fallback = `<span class="cover-placeholder" aria-hidden="true">${escapeHtml((title || '?').slice(0, 1).toUpperCase())}</span>`;

    return source
        ? `<img class="${className}" src="${escapeHtml(source)}" alt="Sampul ${escapeHtml(title)}" data-cover-image>`
        : fallback;
}

class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

function clearSession() {
    session.token = null;
    session.user = null;
    localStorage.removeItem('flipplay_token');
    localStorage.removeItem('flipplay_user');
}

async function apiRequest(endpoint, options = {}) {
    const headers = { Accept: 'application/json', ...options.headers };

    if (session.token) {
        headers.Authorization = `Bearer ${session.token}`;
    }

    if (options.body && !(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }

    let response;

    try {
        response = await fetch(`${API_BASE}${endpoint}`, {
            ...options,
            headers,
            credentials: 'same-origin',
        });
    } catch {
        throw new ApiError('Tidak dapat terhubung ke server. Pastikan Laravel dan MySQL Laragon berjalan.', 0);
    }

    const body = response.status === 204 ? null : await response.json().catch(() => null);

    if (!response.ok) {
        if (response.status === 401 && endpoint !== '/auth/login') {
            clearSession();
            window.location.hash = '/login?reason=expired';
        }

        throw new ApiError(body?.message || 'Terjadi kesalahan pada server.', response.status, body?.errors || {});
    }

    return body;
}

function setStatus(element, message, kind = '') {
    if (!element) {
        return;
    }

    element.textContent = message;
    element.classList.toggle('status-error', kind === 'error');
    element.classList.toggle('status-success', kind === 'success');
}

function showErrors(form, errors) {
    form.querySelectorAll('.field-error').forEach((element) => {
        element.textContent = '';
    });

    Object.entries(errors).forEach(([field, messages]) => {
        const element = form.querySelector(`#err-${CSS.escape(field.split('.')[0])}`);

        if (element && messages.length) {
            element.textContent = messages[0];
        }
    });
}

function routeUrl(path, params = {}) {
    const query = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) {
            query.set(key, String(value));
        }
    });

    return `#${path}${query.size ? `?${query}` : ''}`;
}

function currentRoute() {
    const route = new URL(window.location.hash.slice(1) || '/catalog', window.location.origin);

    return { path: route.pathname, params: route.searchParams };
}

function renderNavigation() {
    const categoryLinks = CATEGORIES.map((category) => (
        `<a href="${routeUrl('/catalog', { category })}">${escapeHtml(category)}</a>`
    )).join('');
    const accountLinks = session.user
        ? `<a href="#/shelf">Rak Saya</a>
            ${session.user.role === 'creator' ? '<a href="#/creator">Creator Studio</a>' : ''}
            <button class="nav-link-button" type="button" data-logout>Keluar</button>`
        : '<a href="#/login">Masuk</a><a href="#/register">Daftar</a>';

    header.innerHTML = `<div class="header-inner">
        <a class="wordmark" href="#/catalog" aria-label="FlipPlay beranda">Flip<span>Play</span></a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" data-menu-toggle>Menu</button>
        <nav id="main-nav" class="nav-links" aria-label="Navigasi utama">
            <a href="#/catalog">Jelajahi</a>${categoryLinks}${accountLinks}
        </nav>
        <form class="header-search" role="search">
            <input name="search" type="search" placeholder="Cari judul" aria-label="Cari judul">
            <button type="submit">Cari</button>
        </form>
    </div>`;

    header.querySelector('.header-search').addEventListener('submit', (event) => {
        event.preventDefault();
        const search = new FormData(event.currentTarget).get('search');
        window.location.hash = routeUrl('/catalog', { search }).slice(1);
    });

    header.querySelector('[data-menu-toggle]').addEventListener('click', (event) => {
        const navigation = header.querySelector('#main-nav');
        const isOpen = navigation.classList.toggle('is-open');
        event.currentTarget.setAttribute('aria-expanded', String(isOpen));
    });
}

function mediaCard(media) {
    const genres = Array.isArray(media.genres) ? media.genres.join(' · ') : '';
    const cover = coverMarkup(media.cover_url, media.title);
    const saveAction = session.user?.member?.id
        ? `<button class="button button-small" type="button" data-add-shelf="${media.id}">+ Rak</button>`
        : session.user
            ? ''
            : '<a class="button button-small" href="#/login">+ Rak</a>';

    return `<article class="media-card">
        <div class="poster">
            <a class="media-card-cover" href="${routeUrl('/media', { id: media.id })}">${cover}</a>
            ${media.rating ? `<span class="rating">★ ${escapeHtml(media.rating)}</span>` : ''}
            <div class="media-card-bottom">${saveAction}</div>
        </div>
        <h3><a href="${routeUrl('/media', { id: media.id })}">${escapeHtml(media.title)}</a></h3>
        <p class="media-card-meta">${escapeHtml(media.release_year)}, ${escapeHtml(media.category)}</p>
        <p class="media-card-genres">${escapeHtml(genres)}</p>
    </article>`;
}

function loadingCards(count = 8) {
    return Array.from({ length: count }, () => '<div class="loading-card" aria-hidden="true"></div>').join('');
}

function catalogFilters(params, compact = false) {
    const category = params.get('category') || '';
    const options = (values, selected) => values.map((value) => (
        `<option value="${escapeHtml(value)}" ${selected === value ? 'selected' : ''}>${escapeHtml(value)}</option>`
    )).join('');

    return `<form class="filter-form" id="catalog-filters" aria-label="Cari dan filter katalog">
        <div class="field-wrap filter-search">
            <label class="label" for="filter-search">Cari judul</label>
            <input class="field" id="filter-search" name="search" type="search" value="${escapeHtml(params.get('search') || '')}" placeholder="Ketik judul">
        </div>
        <div class="field-wrap">
            <label class="label" for="filter-category">Kategori</label>
            <select class="field" id="filter-category" name="category"><option value="">Semua</option>${options(CATEGORIES, category)}</select>
        </div>
        <div class="field-wrap">
            <label class="label" for="filter-year">Tahun</label>
            <input class="field" id="filter-year" name="year" type="number" min="1900" max="2100" value="${escapeHtml(params.get('year') || '')}" placeholder="2024">
        </div>
        ${compact ? '' : `<div class="field-wrap">
            <label class="label" for="filter-genre">Genre</label>
            <select class="field" id="filter-genre" name="genre"><option value="">Semua</option>${options(GENRES, params.get('genre') || '')}</select>
        </div>
        <div class="field-wrap">
            <label class="label" for="filter-rating">Rating</label>
            <select class="field" id="filter-rating" name="min_rating"><option value="">Semua</option>${[9, 8, 7, 6, 5].map((rating) => `<option value="${rating}" ${params.get('min_rating') === String(rating) ? 'selected' : ''}>${rating} ke atas</option>`).join('')}</select>
        </div>
        <div class="field-wrap">
            <label class="label" for="filter-sort">Urutkan</label>
            <select class="field" id="filter-sort" name="sort">${[
                ['latest', 'Terbaru ditambahkan'],
                ['rating', 'Rating tertinggi'],
                ['year', 'Tahun terbaru'],
                ['title', 'Judul A-Z'],
            ].map(([value, label]) => `<option value="${value}" ${(params.get('sort') || 'latest') === value ? 'selected' : ''}>${label}</option>`).join('')}</select>
        </div>`}
        <div class="filter-actions">
            <button class="button button-primary" type="submit">Terapkan</button>
            <a class="button" href="#/catalog">Reset</a>
        </div>
    </form>`;
}

function bannerSlide(media) {
    const link = routeUrl('/media', { id: media.id });
    const save = session.user?.member?.id
        ? `<button class="round-button" type="button" data-add-shelf="${media.id}">+ Rak</button>`
        : session.user ? '' : '<a class="round-button" href="#/login">+ Rak</a>';
    const tags = [media.category, ...(Array.isArray(media.genres) ? media.genres : [])]
        .map((tag) => `<span>${escapeHtml(tag)}</span>`).join('');
    const source = imageUrl(media.cover_url);

    return `<article class="slide">
        ${source ? `<img class="slide-art" src="${escapeHtml(source)}" alt=""><img class="slide-full" src="${escapeHtml(source)}" alt="">` : ''}
        <div class="slide-copy">
            <h2>${escapeHtml(media.title)}</h2>
            <p class="slide-meta">${media.rating ? `<b>★ ${escapeHtml(media.rating)}</b>` : ''}<span>${escapeHtml(media.release_year)}</span></p>
            <p class="slide-tags">${tags}</p>
            <p class="slide-description">${escapeHtml(media.description || '')}</p>
            <div class="slide-actions"><a class="round-button primary" href="${link}">Detail</a>${save}</div>
        </div>
    </article>`;
}

function scrollerMarkup(className, label, items) {
    return `<div class="scroller">
        <button class="scroll-button prev" type="button" data-scroll="-1" aria-label="${label} sebelumnya">‹</button>
        <div class="${className}">${items}</div>
        <button class="scroll-button next" type="button" data-scroll="1" aria-label="${label} berikutnya">›</button>
    </div>`;
}

async function renderShowcase(sequence) {
    const container = root.querySelector('#home-showcase');
    const rows = [
        ['Terbaru', 'sort=latest', '#/catalog?sort=latest'],
        ['Rating tertinggi', 'sort=rating', '#/catalog?sort=rating'],
        ...CATEGORIES.map((category) => [category, `category=${encodeURIComponent(category)}&sort=rating`, routeUrl('/catalog', { category })]),
    ];
    const results = await Promise.all(rows.map(([, query]) => apiRequest(`/media?${query}`)
        .then((result) => result.data)
        .catch(() => [])));

    if (sequence !== renderSequence) {
        return;
    }

    const banner = results[1].slice(0, 5);
    container.innerHTML = (banner.length ? scrollerMarkup('banner', 'Sorotan', banner.map(bannerSlide).join('')) : '')
        + rows.map(([title, , link], index) => (results[index].length ? `<section class="row">
            <div class="section-heading"><h2>${escapeHtml(title)}</h2><a href="${link}">Lihat semua</a></div>
            ${scrollerMarkup('row-track', escapeHtml(title), results[index].map(mediaCard).join(''))}
        </section>` : '')).join('');

    container.addEventListener('click', (event) => {
        const arrow = event.target.closest('[data-scroll]');

        if (arrow) {
            const track = arrow.parentElement.querySelector('.banner, .row-track');
            track.scrollBy({ left: Number(arrow.dataset.scroll) * track.clientWidth, behavior: 'smooth' });
        }
    });
    container.addEventListener('click', addShelfHandler);

    const track = container.querySelector('.banner');

    if (track) {
        track.parentElement.insertAdjacentHTML('beforeend', `<div class="dots">${banner.map((media, index) => `<button type="button" data-dot="${index}" aria-label="Sorotan ${index + 1}"></button>`).join('')}</div>`);
        const dots = [...track.parentElement.querySelectorAll('[data-dot]')];
        const mark = () => dots.forEach((dot, index) => dot.classList.toggle('active', index === Math.round(track.scrollLeft / track.clientWidth)));
        dots.forEach((dot, index) => dot.addEventListener('click', () => track.scrollTo({ left: index * track.clientWidth, behavior: 'smooth' })));
        track.addEventListener('scroll', mark, { passive: true });
        mark();
    }
}

async function renderCatalog(route, sequence) {
    const isHome = route.path === '/catalog' && ![...route.params.keys()].length;
    const params = new URLSearchParams(route.params);
    const categoryTitle = params.get('category');
    const heading = categoryTitle ? escapeHtml(categoryTitle) : 'Jelajahi katalog';
    const hero = isHome
        ? '<div id="home-showcase"><div class="banner loading-card"></div></div>'
        : `<section class="section"><h1 class="page-title">${heading}</h1></section>`;

    root.innerHTML = `${hero}<section id="catalog" class="section" aria-labelledby="catalog-heading">
        <div class="section-heading"><div><p class="eyebrow">Temukan cerita</p><h2 id="catalog-heading">${isHome ? 'Katalog terbaru' : heading}</h2></div></div>
        ${catalogFilters(params)}
        <p class="status" id="catalog-status" role="status">Memuat katalog...</p>
        <div id="media-grid" class="media-grid">${loadingCards()}</div>
        <nav id="catalog-pagination" class="pagination" aria-label="Halaman katalog"></nav>
    </section>`;

    const filterForm = root.querySelector('#catalog-filters');
    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const submitted = new URLSearchParams(new FormData(filterForm));
        window.location.hash = routeUrl('/catalog', Object.fromEntries(submitted.entries())).slice(1);
    });
    root.querySelector('[data-catalog-jump]')?.addEventListener('click', (event) => {
        event.preventDefault();
        root.querySelector('#catalog')?.scrollIntoView({ behavior: 'smooth' });
    });

    const mediaGrid = root.querySelector('#media-grid');
    mediaGrid.addEventListener('click', addShelfHandler);

    if (isHome) {
        renderShowcase(sequence);
    }

    const query = new URLSearchParams(params);
    query.set('page', params.get('page') || '1');
    query.set('sort', params.get('sort') || 'latest');

    try {
        const result = await apiRequest(`/media?${query}`);

        if (sequence !== renderSequence) {
            return;
        }

        root.querySelector('#catalog-status').textContent = result.data.length
            ? `${result.meta.total} judul ditemukan`
            : 'Belum ada judul yang cocok. Coba ubah filter.';
        mediaGrid.innerHTML = result.data.length
            ? result.data.map(mediaCard).join('')
            : '<div class="empty-state">Belum ada hasil. Coba ubah filter atau kata kunci.</div>';
        renderPagination(root.querySelector('#catalog-pagination'), result.meta, (page) => {
            const next = new URLSearchParams(params);
            next.set('page', String(page));
            window.location.hash = routeUrl('/catalog', Object.fromEntries(next.entries())).slice(1);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    } catch (error) {
        if (sequence === renderSequence) {
            setStatus(root.querySelector('#catalog-status'), `Katalog gagal dimuat: ${error.message}`, 'error');
            mediaGrid.innerHTML = '';
        }
    }

}

function renderPagination(element, meta, navigate) {
    element.innerHTML = '';

    if (meta.current_page > 1) {
        element.insertAdjacentHTML('beforeend', '<button class="button" type="button" data-previous>← Sebelumnya</button>');
        element.querySelector('[data-previous]').addEventListener('click', () => navigate(meta.current_page - 1));
    }

    if (meta.current_page < meta.last_page) {
        element.insertAdjacentHTML('beforeend', '<button class="button" type="button" data-next>Berikutnya →</button>');
        element.querySelector('[data-next]').addEventListener('click', () => navigate(meta.current_page + 1));
    }
}

async function addShelfHandler(event) {
    const button = event.target.closest('[data-add-shelf]');

    if (!button) {
        return;
    }

    if (!session.user?.member?.id) {
        window.location.hash = '/login';

        return;
    }

    button.disabled = true;

    try {
        await apiRequest(`/members/${session.user.member.id}/shelf`, {
            method: 'POST',
            body: JSON.stringify({ media_id: Number(button.dataset.addShelf) }),
        });
        button.textContent = 'Tersimpan';
        button.classList.add('button-primary');
    } catch (error) {
        button.disabled = false;
        button.textContent = error.status === 409 ? 'Sudah di rak' : 'Gagal menyimpan';
        button.title = error.message;
    }
}

function renderLogin(params) {
    const reason = params.get('reason');
    const message = reason === 'expired'
        ? 'Sesi berakhir. Silakan masuk kembali.'
        : reason === 'logout'
            ? 'Kamu sudah keluar.'
        : params.get('registered')
            ? 'Akun berhasil dibuat. Silakan masuk.'
            : '';
    const kind = params.get('registered') ? 'success' : '';

    root.innerHTML = `<section class="form-panel">
        <p class="eyebrow">Akun FlipPlay</p><h1 class="page-title">Masuk<span class="accent">.</span></h1>
        <p class="status ${kind ? 'status-success' : ''}" id="form-status" role="status">${escapeHtml(message)}</p>
        <form id="login-form" class="form-grid" novalidate>
            <div class="field-wrap"><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" autocomplete="email" required><p class="field-error" id="err-email"></p></div>
            <div class="field-wrap"><label class="label" for="password">Kata sandi</label><input class="field" id="password" name="password" type="password" autocomplete="current-password" required><p class="field-error" id="err-password"></p></div>
            <div class="form-footer"><button class="button button-primary" type="submit">Masuk</button></div>
        </form>
        <p class="helper-text">Belum punya akun? <a class="accent" href="#/register">Daftar</a></p>
    </section>`;

    root.querySelector('#login-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('[type="submit"]');
        const status = root.querySelector('#form-status');
        button.disabled = true;
        setStatus(status, 'Memeriksa akun...');
        showErrors(form, {});

        try {
            const result = await apiRequest('/auth/login', {
                method: 'POST',
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            session.token = result.token;
            session.user = result.user;
            localStorage.setItem('flipplay_token', result.token);
            localStorage.setItem('flipplay_user', JSON.stringify(result.user));
            window.location.hash = '/catalog';
        } catch (error) {
            if (error.status === 422) {
                showErrors(form, error.errors);
                setStatus(status, 'Periksa kembali data yang dimasukkan.', 'error');
            } else {
                setStatus(status, error.message, 'error');
            }
        } finally {
            button.disabled = false;
        }
    });
}

function renderRegister() {
    root.innerHTML = `<section class="form-panel">
        <p class="eyebrow">Bergabung dengan FlipPlay</p><h1 class="page-title">Daftar<span class="accent">.</span></h1>
        <p class="status" id="form-status" role="status"></p>
        <form id="register-form" class="form-grid" novalidate>
            <div class="field-wrap"><label class="label" for="name">Nama</label><input class="field" id="name" name="name" autocomplete="name" required><p class="field-error" id="err-name"></p></div>
            <div class="field-wrap"><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" autocomplete="email" required><p class="field-error" id="err-email"></p></div>
            <div class="field-wrap"><label class="label" for="password">Kata sandi (minimal 8 karakter)</label><input class="field" id="password" name="password" type="password" autocomplete="new-password" required><p class="field-error" id="err-password"></p></div>
            <div class="field-wrap"><label class="label" for="password-confirmation">Ulangi kata sandi</label><input class="field" id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required><p class="field-error" id="err-password_confirmation"></p></div>
            <div class="form-footer"><button class="button button-primary" type="submit">Buat akun</button></div>
        </form>
        <p class="helper-text">Sudah punya akun? <a class="accent" href="#/login">Masuk</a></p>
    </section>`;

    root.querySelector('#register-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('[type="submit"]');
        const status = root.querySelector('#form-status');
        button.disabled = true;
        setStatus(status, 'Membuat akun...');
        showErrors(form, {});

        try {
            await apiRequest('/auth/register', {
                method: 'POST',
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            window.location.hash = '/login?registered=1';
        } catch (error) {
            if (error.status === 422) {
                showErrors(form, error.errors);
                setStatus(status, 'Periksa kembali data yang dimasukkan.', 'error');
            } else {
                setStatus(status, error.message, 'error');
            }
        } finally {
            button.disabled = false;
        }
    });
}

async function renderMediaDetail(params, sequence) {
    const mediaId = params.get('id');

    if (!mediaId || !/^\d+$/.test(mediaId)) {
        root.innerHTML = '<section class="section"><p class="status status-error">Judul tidak ditemukan.</p><a class="button" href="#/catalog">Kembali ke katalog</a></section>';

        return;
    }

    root.innerHTML = '<p class="status">Memuat detail judul...</p>';

    try {
        const result = await apiRequest(`/media/${mediaId}`);

        if (sequence !== renderSequence) {
            return;
        }

        const media = result.data;
        const facts = [
            ['Kategori', media.category],
            ['Tahun', media.release_year],
            ['Rating', media.rating ?? 'Belum dinilai'],
            ['Episode', media.episode_count],
            ['Chapter', media.chapter_count],
            ['Volume', media.volume_count],
            ['Asal', media.origin_country],
            ['Kreator', media.creator_name],
        ].filter(([, value]) => value);
        const saveAction = session.user?.member?.id
            ? `<button class="button button-primary" type="button" data-add-shelf="${media.id}">Simpan ke Rak Saya</button>`
            : session.user
                ? ''
                : '<a class="button button-primary" href="#/login">Masuk untuk menyimpan</a>';

        document.title = `${media.title} · FlipPlay`;
        root.innerHTML = `<a class="eyebrow" href="#/catalog">← Kembali ke katalog</a>
            <article class="detail-layout">
                <div class="detail-cover">${coverMarkup(media.cover_url, media.title)}</div>
                <div class="detail-copy"><p class="eyebrow">${escapeHtml(media.category)} · ${escapeHtml(media.release_year)}</p>
                    <h1>${escapeHtml(media.title)}</h1>
                    <div class="detail-genres">${(media.genres || []).map((genre) => `<span>${escapeHtml(genre)}</span>`).join('')}</div>
                    ${media.description ? `<p class="detail-description">${escapeHtml(media.description)}</p>` : ''}
                    <dl class="facts">${facts.map(([label, value]) => `<div><dt>${escapeHtml(label)}</dt><dd>${escapeHtml(value)}</dd></div>`).join('')}</dl>
                    ${saveAction}
                </div>
            </article>`;
        root.querySelector('[data-add-shelf]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;

            try {
                await apiRequest(`/members/${session.user.member.id}/shelf`, {
                    method: 'POST',
                    body: JSON.stringify({ media_id: Number(media.id) }),
                });
                button.textContent = 'Tersimpan di Rak Saya';
            } catch (error) {
                button.disabled = false;
                button.textContent = error.status === 409 ? 'Sudah ada di rak' : error.message;
            }
        });
    } catch (error) {
        if (sequence === renderSequence) {
            root.innerHTML = `<section class="section"><p class="status status-error">${escapeHtml(error.message)}</p><a class="button" href="#/catalog">Kembali ke katalog</a></section>`;
        }
    }
}

async function renderShelf(route, sequence) {
    if (!session.user?.member?.id) {
        root.innerHTML = '<section class="section"><h1 class="page-title">Rak Saya</h1><p class="status">Masuk untuk melihat judul yang kamu simpan.</p><a class="button button-primary" href="#/login">Masuk</a></section>';

        return;
    }

    root.innerHTML = `<section class="section"><p class="eyebrow">Koleksi pribadimu</p><h1 class="page-title">Rak Saya<span class="accent">.</span></h1>
        <p id="shelf-status" class="status">Memuat rak...</p><div id="shelf-list" class="media-grid">${loadingCards(4)}</div>
        <nav id="shelf-pagination" class="pagination" aria-label="Halaman rak"></nav></section>`;
    root.querySelector('#shelf-list').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-remove-shelf]');

        if (!button) {
            return;
        }

        button.disabled = true;

        try {
            await apiRequest(`/members/${session.user.member.id}/shelf/${button.dataset.removeShelf}`, { method: 'DELETE' });
            await renderShelf(currentRoute(), ++renderSequence);
        } catch (error) {
            button.disabled = false;
            setStatus(root.querySelector('#shelf-status'), `Gagal menghapus judul: ${error.message}`, 'error');
        }
    });

    try {
        const result = await apiRequest(`/members/${session.user.member.id}/shelf?page=${route.params.get('page') || '1'}`);

        if (sequence !== renderSequence) {
            return;
        }

        setStatus(root.querySelector('#shelf-status'), result.data.length ? `${result.meta.total} judul di rak kamu` : 'Rak masih kosong.');
        root.querySelector('#shelf-list').innerHTML = result.data.length
            ? result.data.map((media) => `<article class="media-card">
                <div class="media-card-top"><span class="label">${escapeHtml(media.category)}</span><span class="rating">${media.rating ? `★ ${escapeHtml(media.rating)}` : ''}</span></div>
                <a class="media-card-cover" href="${routeUrl('/media', { id: media.id })}">${coverMarkup(media.cover_url, media.title)}</a>
                <h3><a href="${routeUrl('/media', { id: media.id })}">${escapeHtml(media.title)}</a></h3>
                <p class="media-card-meta">${escapeHtml(media.release_year)}</p>
                <p class="media-card-genres">${escapeHtml((media.genres || []).join(' · '))}</p>
                <div class="media-card-bottom"><button class="button button-small button-danger" type="button" data-remove-shelf="${media.id}">Hapus dari rak</button></div>
            </article>`).join('')
            : '<div class="empty-state">Simpan judul dari katalog untuk melihatnya di sini.</div>';
        renderPagination(root.querySelector('#shelf-pagination'), result.meta, (page) => {
            window.location.hash = routeUrl('/shelf', { page }).slice(1);
        });
    } catch (error) {
        if (sequence === renderSequence) {
            setStatus(root.querySelector('#shelf-status'), `Rak gagal dimuat: ${error.message}`, 'error');
        }
    }
}

function creatorFormMarkup() {
    const categoryOptions = CATEGORIES.map((category) => `<option>${escapeHtml(category)}</option>`).join('');

    return `<form id="creator-form" class="form-grid form-grid-two" enctype="multipart/form-data" novalidate>
        <div class="field-wrap"><label class="label" for="title">Judul</label><input class="field" id="title" name="title" required><p class="field-error" id="err-title"></p></div>
        <div class="field-wrap"><label class="label" for="category">Kategori</label><select class="field" id="category" name="category" required><option value="">Pilih kategori</option>${categoryOptions}</select><p class="field-error" id="err-category"></p></div>
        <div class="field-wrap"><label class="label" for="release-year">Tahun terbit</label><input class="field" id="release-year" name="release_year" type="number" min="1900" max="2100" required><p class="field-error" id="err-release_year"></p></div>
        <div class="field-wrap"><label class="label" for="genres">Genre (pisahkan koma)</label><input class="field" id="genres" name="genres" placeholder="Action, Drama" required><p class="field-error" id="err-genres"></p></div>
        <div class="field-wrap"><label class="label" for="rating">Rating (opsional)</label><input class="field" id="rating" name="rating" type="number" min="0" max="10" step="0.1"><p class="field-error" id="err-rating"></p></div>
        <div class="field-wrap"><label class="label" for="creator-name">Nama kreator (opsional)</label><input class="field" id="creator-name" name="creator_name"><p class="field-error" id="err-creator_name"></p></div>
        <div class="field-wrap"><label class="label" for="episode-count">Jumlah episode</label><input class="field" id="episode-count" name="episode_count" type="number" min="1"><p class="field-error" id="err-episode_count"></p></div>
        <div class="field-wrap"><label class="label" for="chapter-count">Jumlah chapter</label><input class="field" id="chapter-count" name="chapter_count" type="number" min="1"><p class="field-error" id="err-chapter_count"></p></div>
        <div class="field-wrap"><label class="label" for="volume-count">Jumlah volume</label><input class="field" id="volume-count" name="volume_count" type="number" min="1"><p class="field-error" id="err-volume_count"></p></div>
        <div class="field-wrap"><label class="label" for="origin-country">Negara asal</label><input class="field" id="origin-country" name="origin_country"><p class="field-error" id="err-origin_country"></p></div>
        <div class="field-wrap"><label class="label" for="cover">Sampul (JPG, PNG, WEBP; maks. 5 MB)</label><input class="field" id="cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><p class="field-error" id="err-cover"></p></div>
        <div class="field-wrap"><label class="label" for="description">Deskripsi</label><textarea class="field" id="description" name="description" maxlength="4000"></textarea><p class="field-error" id="err-description"></p></div>
        <div class="form-footer"><button class="button button-primary" type="submit" id="creator-submit">Tambah judul</button><button class="button" type="button" id="creator-cancel" hidden>Batal</button></div>
    </form>`;
}

async function renderCreator(route, sequence) {
    if (!session.token) {
        root.innerHTML = '<section class="section"><h1 class="page-title">Creator Studio</h1><p class="status">Masuk dengan akun Creator untuk mengelola katalog.</p><a class="button button-primary" href="#/login">Masuk</a></section>';

        return;
    }

    if (session.user?.role !== 'creator') {
        root.innerHTML = '<section class="section"><h1 class="page-title">Creator Studio</h1><p class="status status-error">Akun ini belum memiliki akses Creator.</p></section>';

        return;
    }

    root.innerHTML = `<section class="section"><p class="eyebrow">Khusus Creator</p><h1 class="page-title">Creator <span class="accent">Studio.</span></h1>
        <section class="section"><h2 id="creator-form-title">Tambah judul</h2><p id="creator-form-status" class="status" role="status"></p>${creatorFormMarkup()}</section>
        <section class="section"><h2>Kelola katalog</h2><p id="creator-list-status" class="status">Memuat katalog...</p><div id="creator-list" class="creator-list"></div>
        <nav id="creator-pagination" class="pagination" aria-label="Halaman katalog"></nav></section></section>`;

    const form = root.querySelector('#creator-form');
    form.addEventListener('submit', submitCreatorForm);
    root.querySelector('#creator-cancel').addEventListener('click', resetCreatorForm);
    root.querySelector('#creator-list').addEventListener('click', handleCreatorListClick);

    try {
        const result = await apiRequest(`/creator/media?page=${route.params.get('page') || '1'}`);

        if (sequence !== renderSequence) {
            return;
        }

        creatorItems = new Map(result.data.map((media) => [String(media.id), media]));
        setStatus(root.querySelector('#creator-list-status'), result.data.length ? `${result.meta.total} judul di katalog` : 'Belum ada judul.');
        root.querySelector('#creator-list').innerHTML = result.data.map((media) => `<article class="creator-row">
            <div class="row-cover">${coverMarkup(media.cover_url, media.title)}</div>
            <div class="row-copy"><strong>${escapeHtml(media.title)}</strong><p>${escapeHtml(media.category)} / ${escapeHtml(media.release_year)}</p></div>
            <div class="row-actions"><button class="button button-small" type="button" data-edit-media="${media.id}">Ubah</button>
                <button class="button button-small button-danger" type="button" data-delete-media="${media.id}">Hapus</button></div>
        </article>`).join('');
        renderPagination(root.querySelector('#creator-pagination'), result.meta, (page) => {
            window.location.hash = routeUrl('/creator', { page }).slice(1);
        });
    } catch (error) {
        if (sequence === renderSequence) {
            setStatus(root.querySelector('#creator-list-status'), `Katalog gagal dimuat: ${error.message}`, 'error');
        }
    }
}

async function submitCreatorForm(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const button = root.querySelector('#creator-submit');
    const status = root.querySelector('#creator-form-status');
    const isEditing = editingMediaId !== null;
    const formData = new FormData(form);
    button.disabled = true;
    setStatus(status, 'Menyimpan judul...');
    showErrors(form, {});

    if (isEditing) {
        formData.append('_method', 'PATCH');
    }

    try {
        await apiRequest(isEditing ? `/creator/media/${editingMediaId}` : '/creator/media', {
            method: 'POST',
            body: formData,
        });
        resetCreatorForm();
        setStatus(status, isEditing ? 'Judul berhasil diperbarui.' : 'Judul berhasil ditambahkan.', 'success');
        await renderCreator(currentRoute(), ++renderSequence);
    } catch (error) {
        if (error.status === 422) {
            showErrors(form, error.errors);
            setStatus(status, 'Periksa kembali data yang dimasukkan.', 'error');
        } else {
            setStatus(status, error.message, 'error');
        }
    } finally {
        button.disabled = false;
    }
}

function resetCreatorForm() {
    const form = root.querySelector('#creator-form');

    if (!form) {
        return;
    }

    editingMediaId = null;
    form.reset();
    showErrors(form, {});
    root.querySelector('#creator-form-title').textContent = 'Tambah judul';
    root.querySelector('#creator-submit').textContent = 'Tambah judul';
    root.querySelector('#creator-cancel').hidden = true;
}

async function handleCreatorListClick(event) {
    const editButton = event.target.closest('[data-edit-media]');
    const deleteButton = event.target.closest('[data-delete-media]');

    if (editButton) {
        const media = creatorItems.get(editButton.dataset.editMedia);
        const form = root.querySelector('#creator-form');

        if (!media || !form) {
            return;
        }

        editingMediaId = media.id;
        form.elements.title.value = media.title || '';
        form.elements.category.value = media.category || '';
        form.elements.release_year.value = media.release_year || '';
        form.elements.genres.value = (media.genres || []).join(', ');
        form.elements.rating.value = media.rating || '';
        form.elements.creator_name.value = media.creator_name || '';
        form.elements.episode_count.value = media.episode_count || '';
        form.elements.chapter_count.value = media.chapter_count || '';
        form.elements.volume_count.value = media.volume_count || '';
        form.elements.origin_country.value = media.origin_country || '';
        form.elements.description.value = media.description || '';
        root.querySelector('#creator-form-title').textContent = 'Ubah judul';
        root.querySelector('#creator-submit').textContent = 'Simpan perubahan';
        root.querySelector('#creator-cancel').hidden = false;
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (deleteButton && window.confirm('Hapus judul ini dari katalog?')) {
        deleteButton.disabled = true;

        try {
            await apiRequest(`/creator/media/${deleteButton.dataset.deleteMedia}`, { method: 'DELETE' });
            await renderCreator(currentRoute(), ++renderSequence);
        } catch (error) {
            deleteButton.disabled = false;
            setStatus(root.querySelector('#creator-list-status'), `Gagal menghapus judul: ${error.message}`, 'error');
        }
    }
}

async function logout() {
    try {
        await apiRequest('/auth/logout', { method: 'POST' });
    } catch (error) {
        if (error.status !== 401) {
            console.error(error);
        }
    } finally {
        clearSession();
        window.location.hash = '/login?reason=logout';
    }
}

async function render() {
    const sequence = ++renderSequence;
    const route = currentRoute();
    document.title = 'FlipPlay';
    renderNavigation();
    header.querySelector('[data-logout]')?.addEventListener('click', logout);

    if (route.path === '/login') {
        renderLogin(route.params);
    } else if (route.path === '/register') {
        renderRegister();
    } else if (route.path === '/media') {
        await renderMediaDetail(route.params, sequence);
    } else if (route.path === '/shelf') {
        await renderShelf(route, sequence);
    } else if (route.path === '/creator') {
        await renderCreator(route, sequence);
    } else {
        await renderCatalog(route, sequence);
    }
}

async function boot() {
    if (session.token) {
        try {
            const response = await apiRequest('/auth/me');
            session.user = response.user;
            localStorage.setItem('flipplay_user', JSON.stringify(response.user));
        } catch {
            if (!window.location.hash.includes('/login')) {
                window.location.hash = '/login?reason=expired';
            }
        }
    } else {
        session.user = null;
        localStorage.removeItem('flipplay_user');
    }

    await render();
}

document.addEventListener('error', (event) => {
    const image = event.target.closest?.('[data-cover-image]');

    if (image) {
        const placeholder = document.createElement('span');
        placeholder.className = 'cover-placeholder';
        placeholder.setAttribute('aria-hidden', 'true');
        placeholder.textContent = (image.alt.replace(/^Sampul /, '').slice(0, 1) || '?').toUpperCase();
        image.replaceWith(placeholder);
    }
}, true);
window.addEventListener('hashchange', render);
boot();

window.addEventListener('scroll', () => header.classList.toggle('scrolled', window.scrollY > 40), { passive: true });
