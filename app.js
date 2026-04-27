document.addEventListener('DOMContentLoaded', () => {

    // ─── State ───────────────────────────────────────────────────────────
    const state = {
        currentStep: 1,
        totalSteps: 7,
        sessionUser: null,
        userType: 'customer',
        booking: {
            category_id: null,
            event_category: '',
            booking_date: '',
            event_end_date: '',
            booking_shift: '',
            booking_time: '',
            guest_count: 50,
            venue_id: null,
            venue_name: '',
            venue_price: 0,
            addons: [],          // [{id, name, price}]
            total_price: 0
        },
        venues: [],
        addonCategories: [],   // [{id, name, add_ons: [...]}]
        allAddons: [],         // flat lookup
        categories: [],
        activeAddonCategoryId: null
    };

    // ─── DOM ─────────────────────────────────────────────────────────────
    const progressBar    = document.getElementById('progress-bar');
    const stepBadge      = document.getElementById('step-badge');
    const stepTitle      = document.getElementById('step-title');
    const stepSubtitle   = document.getElementById('step-subtitle');
    const stepDots       = document.getElementById('step-dots');
    const nextBtn        = document.getElementById('next-btn');
    const prevBtn        = document.getElementById('prev-btn');
    const addonModal       = document.getElementById('addon-modal');
    const modalContent     = document.getElementById('modal-content');
    const closeModal       = document.getElementById('close-modal');
    const venueModal       = document.getElementById('venue-modal');
    const venueModalContent= document.getElementById('venue-modal-content');
    const closeVenueModal  = document.getElementById('close-venue-modal');
    const navBtns          = document.getElementById('nav-btns');

    // ─── Config ──────────────────────────────────────────────────────────
    // Categories will be fetched dynamically

    const stepMeta = [
        { title: 'What are you celebrating?',   subtitle: 'Pick a category so we can tailor hall options.' },
        { title: 'When is your event?',          subtitle: 'Choose your event date and preferred shift.' },
        { title: 'How many guests?',             subtitle: 'We use headcount to match capacity and layout.' },
        { title: 'Choose your hall',             subtitle: 'Spaces curated for your event type and dates.' },
        { title: 'Enhance your experience',      subtitle: 'Optional add-ons — your estimate updates instantly.' },
        { title: 'Review your summary',          subtitle: 'Confirm details — we use your account for follow-up.' },
        { title: 'Request submitted',            subtitle: 'Thank you — our team will follow up shortly.' },
    ];

    const shiftSlots = [
        { key: 'morning', label: 'Morning', value: '09:00:00' },
        { key: 'evening', label: 'Evening', value: '17:00:00' },
    ];

    async function fetchUserSession() {
        try {
            const res = await fetch('api/user_session.php', { credentials: 'same-origin' });
            const data = await res.json();
            return data && data.authenticated ? data : { authenticated: false };
        } catch (_) {
            return { authenticated: false };
        }
    }

    function renderAuthRequired() {
        const shell = document.getElementById('booking-main');
        if (!shell) return;
        shell.classList.remove('hidden');
        const next = encodeURIComponent(window.location.pathname + window.location.search);
        shell.innerHTML = `
            <section class="mx-auto max-w-3xl">
                <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-glow-lg">
                    <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-7 sm:px-8">
                        <div class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-light text-primary">
                            <i class="fa-solid fa-lock text-lg" aria-hidden="true"></i>
                        </div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Login Required</h1>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">Please sign in first to start or continue a booking request. Booking steps are hidden until your account is authenticated.</p>
                    </div>
                    <div class="px-6 py-7 sm:px-8">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <a href="user/login.php?next=${next}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-white transition hover:bg-primary-dark">
                                <i class="fa-solid fa-arrow-right-to-bracket text-xs" aria-hidden="true"></i>
                                Login
                            </a>
                            <a href="user/register.php?next=${next}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:border-primary/35 hover:text-primary">
                                <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                                Create account
                            </a>
                        </div>
                        <p class="mt-4 text-center text-xs text-slate-500">Admin or hall partner? <a href="admin/login.php?next=${next}" class="font-semibold text-primary hover:underline">Staff login</a></p>
                    </div>
                </div>
            </section>`;
    }

    // ─── Init ─────────────────────────────────────────────────────────────
    async function init() {
        const shell = document.getElementById('booking-main');
        const session = await fetchUserSession();
        if (!session.authenticated) {
            renderAuthRequired();
            return;
        }
        state.sessionUser = session.user || null;
        state.userType = session.user_type || 'customer';
        shell?.classList.remove('hidden');
        buildStepDots();
        await fetchCategories();
        renderCategories();
        renderShiftSlots();
        setupListeners();
        syncGuestPresets();
        updateUI();
    }

    function syncGuestPresets() {
        const input = document.getElementById('guest-count');
        if (!input) return;
        const val = parseInt(input.value, 10) || 0;
        document.querySelectorAll('.guest-preset').forEach(btn => {
            btn.classList.toggle('active', parseInt(btn.dataset.val, 10) === val);
        });
    }

    // ─── Data fetching ───────────────────────────────────────────────────
    async function fetchCategories() {
        try {
            const res = await fetch('api/get_categories.php');
            state.categories = await res.json();
        } catch(e) { console.error('Category fetch failed:', e); }
    }

    function normalizeVenueMediaPaths(value) {
        if (Array.isArray(value)) {
            return value.map(x => (x != null ? String(x).trim() : '')).filter(Boolean);
        }
        if (typeof value === 'string') {
            const t = value.trim();
            if (!t) return [];
            try {
                const parsed = JSON.parse(t);
                if (Array.isArray(parsed)) return normalizeVenueMediaPaths(parsed);
            } catch (_) { /* plain path string */ }
            return [t];
        }
        return [];
    }

    function normalizeVenueRecord(v) {
        if (!v || typeof v !== 'object') return v;
        const images = normalizeVenueMediaPaths(v.images);
        let gallery = normalizeVenueMediaPaths(v.gallery);
        if (!gallery.length) gallery = images.slice();
        const featured = v.featured_image != null && String(v.featured_image).trim() !== ''
            ? String(v.featured_image).trim()
            : '';
        if (featured && !gallery.includes(featured)) {
            gallery = [featured, ...gallery];
        }
        const imageUrl = (v.image_url != null && String(v.image_url).trim() !== '')
            ? String(v.image_url).trim()
            : (featured || images[0] || '');
        return {
            ...v,
            images,
            gallery,
            image_url: imageUrl || null,
            featured_image: featured || v.featured_image || null
        };
    }

    async function fetchVenues() {
        try {
            const cid = state.booking.category_id || '';
            const start = state.booking.booking_date || '';
            const endRaw = state.booking.event_end_date || state.booking.booking_date || '';
            let url = `api/get_venues.php?category_id=${cid}`;
            const guests = Number(state.booking.guest_count) || 0;
            if (guests > 0) {
                url += `&guest_count=${encodeURIComponent(String(guests))}`;
            }
            if (start) {
                url += `&start_date=${encodeURIComponent(start)}&end_date=${encodeURIComponent(endRaw || start)}`;
                if (state.booking.booking_shift) {
                    url += `&booking_shift=${encodeURIComponent(state.booking.booking_shift)}`;
                }
            }
            const res = await fetch(url);
            const data = await res.json();
            if (!Array.isArray(data)) {
                console.error('get_venues: expected JSON array', data);
                state.venues = [];
                return;
            }
            state.venues = data.map(normalizeVenueRecord);
        } catch (e) { console.error('Venue fetch failed:', e); }
    }

    async function fetchAddons() {
        if (!state.booking.venue_id) return;
        try {
            const res = await fetch(`api/get_venue_addons.php?venue_id=${state.booking.venue_id}`);
            const data = await res.json();
            state.addonCategories = data.categories || [];
            state.allAddons = [];
            state.addonCategories.forEach(c => {
                (c.add_ons || []).forEach(a => {
                    state.allAddons.push({
                        ...a,
                        category_id: c.id,
                        category_name: c.name
                    });
                });
            });
            if (!state.addonCategories.some(c => c.id === state.activeAddonCategoryId)) {
                state.activeAddonCategoryId = state.addonCategories[0]?.id ?? null;
            }
        } catch (e) { console.error('Addon fetch failed:', e); }
    }

    // ─── Step Dots ───────────────────────────────────────────────────────
    function buildStepDots() {
        stepDots.innerHTML = '';
        for (let i = 1; i <= state.totalSteps; i++) {
            const dot = document.createElement('div');
            dot.className = 'step-dot';
            dot.id = `dot-${i}`;
            dot.setAttribute('role', 'presentation');
            dot.title = `Step ${i}`;
            stepDots.appendChild(dot);
        }
    }

    function updateStepDots() {
        stepDots.querySelectorAll('.step-dot').forEach((dot, idx) => {
            dot.classList.remove('active', 'done');
            if (idx + 1 === state.currentStep) dot.classList.add('active');
            else if (idx + 1 < state.currentStep) dot.classList.add('done');
        });
    }

    // ─── Lightbox (fullscreen gallery) ───────────────────────────────────
    let lightboxUrls = [];
    let lightboxIndex = 0;
    let lightboxOpen = false;

    function renderLightboxSlide() {
        const img = document.getElementById('lightbox-image');
        const counter = document.getElementById('lightbox-counter');
        const prev = document.getElementById('lightbox-prev');
        const next = document.getElementById('lightbox-next');
        if (!img || !lightboxUrls.length) return;
        lightboxIndex = ((lightboxIndex % lightboxUrls.length) + lightboxUrls.length) % lightboxUrls.length;
        const url = lightboxUrls[lightboxIndex];
        img.src = url;
        img.alt = `Photo ${lightboxIndex + 1} of ${lightboxUrls.length}`;
        if (counter) counter.textContent = `${lightboxIndex + 1} / ${lightboxUrls.length}`;
        const multi = lightboxUrls.length > 1;
        if (prev) prev.style.display = multi ? 'flex' : 'none';
        if (next) next.style.display = multi ? 'flex' : 'none';
    }

    window.openLightboxGallery = (urls, startIndex = 0) => {
        if (!Array.isArray(urls) || !urls.length) return;
        lightboxUrls = urls.filter(Boolean);
        if (!lightboxUrls.length) return;
        lightboxIndex = Math.max(0, Math.min(Number(startIndex) || 0, lightboxUrls.length - 1));
        const lb = document.getElementById('lightbox-overlay');
        if (!lb) return;
        renderLightboxSlide();
        lb.classList.remove('hidden');
        lb.classList.add('flex');
        document.body.style.overflow = 'hidden';
        lightboxOpen = true;
    };

    window.openLightbox = (src) => {
        if (!src) return;
        window.openLightboxGallery([src], 0);
    };

    window.closeLightbox = () => {
        const lb = document.getElementById('lightbox-overlay');
        const img = document.getElementById('lightbox-image');
        if (lb) {
            lb.classList.remove('flex');
            lb.classList.add('hidden');
        }
        if (img) img.removeAttribute('src');
        document.body.style.overflow = '';
        lightboxOpen = false;
        lightboxUrls = [];
    };

    window.lightboxPrev = () => {
        if (!lightboxOpen || lightboxUrls.length <= 1) return;
        lightboxIndex -= 1;
        if (lightboxIndex < 0) lightboxIndex = lightboxUrls.length - 1;
        renderLightboxSlide();
    };

    window.lightboxNext = () => {
        if (!lightboxOpen || lightboxUrls.length <= 1) return;
        lightboxIndex = (lightboxIndex + 1) % lightboxUrls.length;
        renderLightboxSlide();
    };

    // ─── Rendering ───────────────────────────────────────────────────────
    function renderCategories() {
        const grid = document.getElementById('category-grid');
        const selectedId = Number(state.booking.category_id || 0);
        grid.innerHTML = state.categories.map(cat => {
            const id = Number(cat.id || 0);
            const initial = (cat.name || '?').trim().charAt(0).toUpperCase();
            const safeName = escapeHtml(cat.name || '');
            const desc = (cat.description || '').trim();
            const safeDesc = escapeHtml(desc);
            const descHtml = safeDesc !== ''
                ? `<span class="cat-desc">${safeDesc}</span>`
                : `<span class="cat-desc cat-desc-empty">Description will be added soon.</span>`;
            const imagePath = (cat.image_url != null && String(cat.image_url).trim() !== '')
                ? String(cat.image_url).trim()
                : (cat.image_path != null && String(cat.image_path).trim() !== '' ? String(cat.image_path).trim() : '');
            const resolvedImage = imagePath ? publicAssetUrl(imagePath) : '';
            const selectedClass = selectedId === id ? 'selected' : '';
            return `
            <div class="category-card ${selectedClass}" role="button" tabindex="0" data-id="${cat.id}" data-name="${escapeAttr(cat.name || '')}">
                <div class="cat-media">
                    ${resolvedImage
                        ? `<img src="${escapeAttr(resolvedImage)}" alt="${escapeAttr(cat.name || 'Category image')}" class="cat-image" loading="lazy" decoding="async"
                            onerror="this.outerHTML='<span class=&quot;cat-image-fallback&quot;>${initial}</span>'">`
                        : `<span class="cat-image-fallback">${initial}</span>`
                    }
                    <div class="cat-media-overlay"></div>
                    <span class="cat-select-pill">${selectedId === id ? 'Selected' : 'Select'}</span>
                </div>
                <div class="cat-content">
                    <div class="cat-heading-row">
                        <span class="cat-name">${safeName}</span>
                        <span class="cat-action"><i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                    ${descHtml}
                </div>
            </div>`;
        }).join('');

        grid.querySelectorAll('.category-card').forEach(card => {
            const activate = () => {
                grid.querySelectorAll('.category-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                state.booking.category_id = parseInt(card.dataset.id, 10);
                state.booking.event_category = card.dataset.name;
                setTimeout(() => goToStep(2), 220);
            };
            card.addEventListener('click', activate);
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    activate();
                }
            });
        });
    }

    function renderShiftSlots() {
        const grid = document.getElementById('shift-grid');
        if (!grid) return;
        grid.innerHTML = shiftSlots.map(slot => `
            <button class="time-slot" data-value="${slot.value}" data-shift="${slot.key}">${slot.label}</button>
        `).join('');

        grid.querySelectorAll('.time-slot').forEach(btn => {
            btn.addEventListener('click', () => {
                grid.querySelectorAll('.time-slot').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                state.booking.booking_shift = btn.dataset.shift || '';
                state.booking.booking_time = btn.dataset.value;
            });
        });
    }

    function renderVenues() {
        const grid = document.getElementById('venue-grid');
        if (!state.venues.length) {
            grid.innerHTML = `<div class="col-span-2 rounded-2xl border border-slate-200 bg-slate-50/90 px-6 py-14 text-center text-slate-500">
                <i class="fa-solid fa-calendar-xmark mb-4 block text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No halls available</p>
                <p class="mx-auto mt-2 max-w-md text-xs leading-relaxed">Every hall matching this category is already confirmed for part of your selected dates, or there are no active listings. Try different dates or another event type.</p>
            </div>`;
            return;
        }
        grid.innerHTML = state.venues.map(v => {
            const selected = state.booking.venue_id == v.id;
            return `
            <div class="venue-card ${selected ? 'selected' : ''}" data-id="${v.id}">
                <div class="venue-img-wrapper">
                    <img src="${escapeAttr(publicAssetUrl(v.image_url || ''))}" alt="${escapeAttr(v.name)}"
                         onerror="this.src='https://placehold.co/800x450/fff4d6/a67508?text=${encodeURIComponent(v.name)}'">
                    <div class="venue-selected-badge">
                        <i class="fa-solid fa-check text-[10px]"></i> Selected
                    </div>
                </div>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <h4 class="font-bold text-gray-900 leading-snug">${v.name}</h4>
                        <span class="shrink-0 text-[#a67508] font-bold text-lg">RS ${Number(v.price).toLocaleString()}</span>
                    </div>
                    <p class="text-gray-400 text-xs leading-relaxed mb-3 line-clamp-2">${v.description}</p>
                    <div class="flex items-center gap-3 text-xs font-medium text-gray-400 mb-4">
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-users text-[#a67508]"></i> Up to ${v.capacity}</span>
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-star text-amber-400"></i> 4.9 · Premium</span>
                    </div>
                    <div class="flex gap-2">
                        <button class="btn-add flex-1 ${selected ? 'added' : ''}" data-select="${v.id}">
                            ${selected ? '<i class="fa-solid fa-check text-xs"></i> Selected' : 'Select Hall'}
                        </button>
                        <button class="btn-outline" data-details="${v.id}">
                            <i class="fa-solid fa-circle-info text-xs"></i> Details
                        </button>
                    </div>
                </div>
            </div>`;
        }).join('');

        // Select button listeners
        grid.querySelectorAll('[data-select]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const v = state.venues.find(x => x.id == btn.dataset.select);
                state.booking.venue_id    = v.id;
                state.booking.venue_name  = v.name;
                state.booking.venue_price = v.price;
                state.booking.addons = [];
                state.activeAddonCategoryId = null;
                renderVenues();
            });
        });

        // Details button listeners
        grid.querySelectorAll('[data-details]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                window.showVenueDetails(btn.dataset.details);
            });
        });
    }

    function renderAddons() {
        const catGrid = document.getElementById('addon-cat-grid');
        const accordion = document.getElementById('addon-accordion');
        const selectedCount = state.booking.addons.length;
        if (!state.addonCategories.length) {
            catGrid.innerHTML = `<div class="col-span-full text-center text-gray-400 py-12">
                <i class="fa-solid fa-puzzle-piece text-3xl mb-3 block opacity-40"></i>
                No add-ons are configured for this hall yet.
            </div>`;
            accordion.style.display = 'none';
            return;
        }
        accordion.style.display = '';

        catGrid.innerHTML = state.addonCategories.map(c => {
            const n = (c.add_ons || []).length;
            const anyOn = (c.add_ons || []).some(a => state.booking.addons.some(x => x.id === a.id));
            const active = state.activeAddonCategoryId === c.id;
            const ini = (c.name || '?').trim().charAt(0).toUpperCase();
            const selectedInCategory = (c.add_ons || []).filter(a => state.booking.addons.some(x => x.id === a.id)).length;
            return `
            <button type="button" class="addon-category-card relative text-left ${active ? 'active' : ''}" data-cat-id="${c.id}">
                <div class="addon-cat-top">
                    <span class="addon-cat-initial">${ini}</span>
                    ${anyOn ? `<span class="addon-cat-badge">${selectedInCategory}</span>` : ''}
                </div>
                <h4 class="mb-1">${c.name}</h4>
                <div class="addon-cat-meta">${n} option${n !== 1 ? 's' : ''}</div>
            </button>`;
        }).join('');

        catGrid.querySelectorAll('[data-cat-id]').forEach(btn => {
            btn.addEventListener('click', () => {
                state.activeAddonCategoryId = parseInt(btn.dataset.catId, 10);
                renderAddons();
                renderAddonOptionsList();
            });
        });

        if (state.activeAddonCategoryId == null && state.addonCategories.length) {
            state.activeAddonCategoryId = state.addonCategories[0].id;
            renderAddons();
        }
        renderAddonOptionsList();
    }

    function renderAddonOptionsList() {
        const cat = state.addonCategories.find(c => c.id === state.activeAddonCategoryId);
        const activeName = document.getElementById('active-cat-name');
        const list = document.getElementById('addon-options-list');
        if (!cat || !activeName || !list) return;
        const selectedCount = state.booking.addons.length;
        activeName.innerHTML = `${escapeHtml(cat.name)} <span class="addon-live-count">${selectedCount} selected</span>`;
        const opts = cat.add_ons || [];
        if (!opts.length) {
            list.innerHTML = `<p class="text-sm text-gray-400 px-2 py-4">No add-ons in this category.</p>`;
            return;
        }
        list.innerHTML = opts.map(a => {
            const isAdded = state.booking.addons.some(x => x.id === a.id);
            return `
            <div class="addon-option-row ${isAdded ? 'is-added' : ''}">
                <div class="addon-option-info">
                    <h5>${a.name}</h5>
                    <p>${a.description || ''}</p>
                </div>
                <div class="addon-option-price">RS ${Number(a.price).toLocaleString()}</div>
                <label class="addon-toggle">
                    <input type="checkbox" data-id="${a.id}" ${isAdded ? 'checked' : ''} onchange="window.toggleSubOption(${a.id}, this.checked)">
                    <span class="toggle-slider"></span>
                </label>
            </div>`;
        }).join('');
    }

    window.toggleSubOption = (id, isChecked) => {
        const addon = state.allAddons.find(a => a.id == id);
        if (!addon) return;
        if (isChecked) {
            if (!state.booking.addons.some(a => a.id == id)) {
                state.booking.addons.push({ id: addon.id, name: addon.name, price: addon.price });
            }
        } else {
            const idx = state.booking.addons.findIndex(a => a.id == id);
            if (idx > -1) state.booking.addons.splice(idx, 1);
        }
        renderAddons();
        refreshLiveTotal();
    };

    function refreshLiveTotal() {
        const navTotal = document.getElementById('nav-live-total');
        const total = getComputedBookingTotal();
        
        state.booking.total_price = total;
        
        if (navTotal) {
            const formatted = `RS ${total.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
            // Pulse animation
            navTotal.classList.add('scale-110');
            setTimeout(() => navTotal.classList.remove('scale-110'), 200);
            navTotal.textContent = formatted;
        }
    }

    function renderSummary() {
        const tbody = document.getElementById('summary-table');
        const meta = state.booking;
        let total = getComputedBookingTotal();
        const venueBase = parseFloat(meta.venue_price) || 0;
        const venueTotal = venueBase;
        const dateRow = formatDate(meta.booking_date);
        const su = state.sessionUser;
        const contactLine = su && su.name
            ? `${escapeHtml(su.name)}${su.email ? ` · ${escapeHtml(su.email)}` : ''}`
            : '—';
        let rows = `
            <tr><td class="font-medium text-gray-500">Event category</td><td>${meta.event_category}</td></tr>
            <tr><td class="font-medium text-gray-500">Dates</td><td>${dateRow}</td></tr>
            <tr><td class="font-medium text-gray-500">Shift</td><td>${formatShift(meta.booking_shift, meta.booking_time)}</td></tr>
            <tr><td class="font-medium text-gray-500">Guests</td><td>${meta.guest_count}</td></tr>
            <tr><td class="font-medium text-gray-500">Contact (from account)</td><td>${contactLine}</td></tr>
            <tr><td class="font-medium text-gray-500">Hall — ${meta.venue_name}</td><td>RS ${Number(venueBase).toLocaleString()} x 1 day</td></tr>
            <tr><td class="font-medium text-gray-500">Hall subtotal</td><td>RS ${Number(venueTotal).toLocaleString()}</td></tr>
        `;
        meta.addons.forEach(a => {
            rows += `<tr><td class="font-medium text-gray-500">${a.name}</td><td class="text-[#a67508]">+RS ${Number(a.price).toLocaleString()}</td></tr>`;
        });
        state.booking.total_price = total;
        tbody.innerHTML = rows;
        document.getElementById('final-total').textContent =
            `RS ${total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }

    function getComputedBookingTotal() {
        const venueBase = parseFloat(state.booking.venue_price) || 0;
        const venueTotal = venueBase;
        const addonsTotal = state.booking.addons.reduce((sum, a) => sum + (parseFloat(a.price) || 0), 0);
        return venueTotal + addonsTotal;
    }

    // ─── Helpers ─────────────────────────────────────────────────────────
    function formatDate(d) {
        if (!d) return '—';
        const dt = new Date(d + 'T00:00:00');
        return dt.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    }
    function formatTime(t) {
        if (!t) return '—';
        const [h, m] = t.split(':');
        const hour = parseInt(h);
        return `${hour > 12 ? hour - 12 : hour}:${m} ${hour >= 12 ? 'PM' : 'AM'}`;
    }

    function formatShift(shift, bookingTime = '') {
        const raw = String(shift || '').toLowerCase().trim();
        if (raw === 'morning') return 'Morning';
        if (raw === 'evening') return 'Evening';
        const hour = parseInt(String(bookingTime || '').split(':')[0] || '', 10);
        if (!Number.isFinite(hour)) return '—';
        return hour < 12 ? 'Morning' : 'Evening';
    }

    function escapeHtml(str) {
        if (str == null || str === '') return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function escapeAttr(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    /**
     * Resolve venue image paths (e.g. uploads/venues/x.webp) for the browser.
     * Uses the directory containing app.js as the base for relative paths so URLs stay correct when
     * the page is opened as /folder or /folder/index.html (not only with a trailing slash).
     */
    function publicAssetUrl(path) {
        if (path == null || path === '') return '';
        let p = String(path).trim();
        if (/^https?:\/\//i.test(p) || p.startsWith('data:') || p.startsWith('//')) return p;
        p = p.replace(/^\.\//, '');
        let appBase = '';
        const scripts = document.querySelectorAll('script[src]');
        for (let i = 0; i < scripts.length; i++) {
            const attr = scripts[i].getAttribute('src') || '';
            if (/\bapp\.js([?#]|$)/i.test(attr)) {
                try {
                    appBase = new URL('.', scripts[i].src).href;
                } catch (_) { /* ignore */ }
                break;
            }
        }
        if (p.startsWith('/')) {
            p = p.replace(/^\/+/, '');
            if (appBase) {
                try {
                    return new URL(p, appBase).href;
                } catch (_) { /* fall through */ }
            }
        }
        const base = appBase || window.location.href;
        try {
            return new URL(p, base).href;
        } catch {
            return p;
        }
    }

    function videoEmbedSrc(url) {
        if (!url || typeof url !== 'string') return '';
        const u = url.trim();
        if (u.includes('youtube.com/embed/')) return u.split('?')[0] || u;
        const m = u.match(/[?&]v=([^&]+)/);
        if (u.includes('youtube.com') && m) return `https://www.youtube.com/embed/${m[1]}`;
        if (u.includes('youtu.be/')) {
            const id = u.split('youtu.be/')[1].split(/[?#]/)[0];
            return id ? `https://www.youtube.com/embed/${id}` : '';
        }
        if (u.includes('vimeo.com')) {
            const tail = u.split('vimeo.com/')[1];
            const id = tail ? tail.split(/[/?#]/)[0] : '';
            return id ? `https://player.vimeo.com/video/${id}` : '';
        }
        return '';
    }

    // ─── Global functions (called from inline HTML) ───────────────────────
    window.showVenueDetails = (id) => {
        const v = state.venues.find(x => x.id == id);
        if (!v) return;
        const isSelected = state.booking.venue_id == v.id;

        const highlights = Array.isArray(v.highlights) ? v.highlights : [];
        const highlightHTML = highlights.length
            ? `<div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                ${highlights.map(h => `
                    <div class="flex items-start gap-2.5 text-sm text-gray-600">
                        <i class="fa-solid fa-circle-check text-[#a67508] mt-0.5 shrink-0"></i>
                        <span>${escapeHtml(h)}</span>
                    </div>`).join('')}
               </div>`
            : '';

        const primaryPath = (v.image_url != null && String(v.image_url).trim() !== '')
            ? String(v.image_url).trim()
            : (v.featured_image != null && String(v.featured_image).trim() !== ''
                ? String(v.featured_image).trim()
                : '');
        const heroUrl = publicAssetUrl(primaryPath);
        const gPaths = normalizeVenueMediaPaths(v.gallery);
        const rawGallery = gPaths.length ? gPaths : normalizeVenueMediaPaths(v.images);
        const galleryUrls = [];
        const seen = new Set();
        for (const raw of rawGallery) {
            const u = publicAssetUrl(raw);
            if (u && !seen.has(u)) {
                seen.add(u);
                galleryUrls.push(u);
            }
        }
        if (!galleryUrls.length && heroUrl) {
            galleryUrls.push(heroUrl);
            seen.add(heroUrl);
        }
        window._venueGalleryUrls = galleryUrls.slice();

        const showGalleryGrid = galleryUrls.length > 1
            || (galleryUrls.length === 1 && galleryUrls[0] !== heroUrl);
        const galleryHTML = showGalleryGrid
            ? `<div class="venue-gallery-section mb-8">
                <div class="flex items-center justify-between gap-3 mb-4 px-0.5">
                    <h4 class="text-sm font-extrabold text-slate-900 uppercase tracking-widest">Media gallery</h4>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-slate-500">${galleryUrls.length} photo${galleryUrls.length !== 1 ? 's' : ''}</span>
                </div>
                <div class="venue-gallery-grid">
                    ${galleryUrls.map((src, i) => `
                        <button type="button" class="gallery-thumb text-left w-full p-0 border-0 bg-transparent cursor-pointer" data-gallery-index="${i}">
                            <img src="${escapeAttr(src)}" alt="Hall photo ${i + 1}" class="pointer-events-none h-full w-full object-cover" loading="lazy" decoding="async" onerror="this.src='https://placehold.co/400x300/fff4d6/a67508?text=Photo'">
                        </button>`).join('')}
                </div>
               </div>`
            : '';

        const vidSrc = videoEmbedSrc(v.video_url || '');
        const videoSection = vidSrc
            ? `<div class="mx-6 mt-5 rounded-2xl overflow-hidden border border-gray-100 aspect-video bg-black">
                <iframe class="w-full h-full min-h-[220px]" src="${vidSrc}" title="Hall video" allowfullscreen loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
            </div>`
            : '';

        const mapSection = v.map_embed
            ? `<div class="mx-6 mt-5">
                <h4 class="text-sm font-bold text-gray-900 uppercase tracking-widest mb-3">Location map</h4>
                <div class="rounded-2xl overflow-hidden border border-gray-100 bg-gray-50 venue-embed-map">${v.map_embed}</div>
            </div>`
            : '';

        const addrBlock = v.address
            ? `<p class="text-sm text-gray-600 mb-4 flex items-start gap-2"><i class="fa-solid fa-location-dot text-[#a67508] mt-0.5 shrink-0"></i><span>${escapeHtml(v.address)}</span></p>`
            : '';

        venueModalContent.innerHTML = `
            <div class="relative">
                <div class="venue-modal-gallery relative">
                    <img src="${escapeAttr(heroUrl)}" alt="${escapeHtml(v.name)}"
                        class="w-full h-72 object-cover"
                        onerror="this.src='https://placehold.co/1200x540/fff4d6/a67508?text=${encodeURIComponent(v.name)}'">
                    ${galleryUrls.length ? `
                    <button type="button" class="lightbox-hero-btn absolute bottom-14 right-4 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-black/50 text-white shadow-lg backdrop-blur-sm transition hover:bg-black/65 sm:bottom-16 sm:right-5" onclick="window.openLightboxGallery(window._venueGalleryUrls||[],0)" aria-label="Open photos full screen">
                        <i class="fa-solid fa-expand text-sm" aria-hidden="true"></i>
                    </button>` : ''}
                </div>
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent pointer-events-none rounded-t-3xl"></div>
                <div class="absolute bottom-5 left-6 right-6 pointer-events-none">
                    <span class="inline-block bg-[#a67508] text-white text-xs font-bold px-3 py-1 rounded-full mb-2">Featured hall</span>
                    <h2 class="text-2xl font-bold text-white leading-tight">${escapeHtml(v.name)}</h2>
                </div>
            </div>

            ${videoSection}

            <div class="p-6 pb-4">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-6">
                    <div class="bg-gray-50 rounded-xl p-3 text-center">
                        <i class="fa-solid fa-users text-[#a67508] text-lg mb-1 block"></i>
                        <div class="font-bold text-gray-900 text-sm">${v.capacity}</div>
                        <div class="text-xs text-gray-400">Hall capacity</div>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3 text-center">
                        <i class="fa-solid fa-tag text-[#a67508] text-lg mb-1 block"></i>
                        <div class="font-bold text-gray-900 text-sm">RS ${Number(v.price).toLocaleString()}</div>
                        <div class="text-xs text-gray-400">Base price</div>
                    </div>
                </div>

                ${addrBlock}
                ${galleryHTML}

                <h4 class="text-sm font-bold text-gray-900 uppercase tracking-widest mb-3">Full description</h4>
                <p class="text-gray-500 text-sm leading-relaxed mb-6 whitespace-pre-wrap">${escapeHtml(v.description || '')}</p>

                ${highlights.length ? `
                <h4 class="text-sm font-bold text-gray-900 uppercase tracking-widest mb-3">Highlights</h4>
                <div class="mb-6">${highlightHTML}</div>` : ''}

                ${mapSection}

                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                    <button type="button" class="btn-ghost py-3 px-4 border border-gray-200 rounded-xl sm:flex-1"
                        onclick="document.getElementById('close-venue-modal').click()">Close</button>
                    <button type="button" class="btn-primary flex-1 py-3 ${isSelected ? 'opacity-60 cursor-default' : ''}"
                        onclick="if(!${isSelected}) { window._selectVenue(${v.id}); document.getElementById('close-venue-modal').click(); }">
                        ${isSelected
                            ? '<i class="fa-solid fa-check text-xs"></i> Currently selected'
                            : '<i class="fa-solid fa-location-pin text-xs"></i> Select this hall'}
                    </button>
                </div>
            </div>
        `;

        venueModal.classList.remove('hidden');
        venueModal.classList.add('flex');
    };

    // Used by the venue modal CTA
    window._selectVenue = (id) => {
        const v = state.venues.find(x => x.id == id);
        state.booking.venue_id    = v.id;
        state.booking.venue_name  = v.name;
        state.booking.venue_price = v.price;
        state.booking.addons = [];
        state.activeAddonCategoryId = null;
        renderVenues();
    };

    window.toggleAddon = (id) => {
        const addon = state.allAddons.find(a => a.id == id);
        const idx   = state.booking.addons.findIndex(a => a.id == id);
        if (idx > -1) state.booking.addons.splice(idx, 1);
        else          state.booking.addons.push({ id: addon.id, name: addon.name, price: addon.price });
        renderAddons();
    };

    window.showAddonDetails = (id) => {
        const a = state.allAddons.find(x => x.id == id);
        const added = state.booking.addons.some(x => x.id == id);
        const ini = (a.name || '?').trim().charAt(0).toUpperCase();
        modalContent.innerHTML = `
            <div class="p-8 pt-10">
                <div class="flex items-center gap-4 mb-6">
                    <div class="h-14 w-14 rounded-2xl bg-[#fff4d6] flex items-center justify-center text-[#a67508] text-xl font-extrabold flex-shrink-0">${ini}</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">${escapeHtml(a.name)}</h3>
                        <span class="text-[#a67508] font-bold text-lg">RS ${Number(a.price).toLocaleString()}</span>
                    </div>
                </div>
                <p class="text-gray-500 text-sm leading-relaxed mb-8">${escapeHtml(a.description || '')}</p>
                <div class="flex gap-3">
                    <button class="btn-primary flex-1 py-3" onclick="window.toggleAddon(${a.id}); document.getElementById('close-modal').click();">
                        ${added ? 'Remove Service' : '<i class="fa-solid fa-plus text-xs"></i> Add to Booking'}
                    </button>
                    <button class="btn-ghost py-3 px-4 border border-gray-200 rounded-xl" onclick="document.getElementById('close-modal').click();">Cancel</button>
                </div>
            </div>
        `;
        addonModal.classList.remove('hidden');
        addonModal.classList.add('flex');
    };

    // ─── Navigation ───────────────────────────────────────────────────────
    async function goToStep(step) {
        if (step < 1 || step > state.totalSteps) return;
        if (step > state.currentStep && !validateStep(state.currentStep)) return;
        
        if (step === 4) {
            await fetchVenues();
            if (state.booking.venue_id && !state.venues.some(v => Number(v.id) === Number(state.booking.venue_id))) {
                state.booking.venue_id = null;
                state.booking.venue_name = '';
                state.booking.venue_price = 0;
                state.booking.addons = [];
                state.activeAddonCategoryId = null;
                flashError('That hall is not available for your dates. Please select another.');
            }
        }
        if (step === 5 && state.currentStep === 4) await fetchAddons();

        state.currentStep = step;
        updateUI();
        if (step === 4) renderVenues();
        if (step === 5) renderAddons();
        if (step === 6) renderSummary();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateStep(step) {
        if (step === 1 && (!state.booking.category_id || !state.booking.event_category)) {
            flashError('Please select an event category to continue.'); return false;
        }
        if (step === 2) {
            const start = document.getElementById('event-start-date').value;
            if (!start) { flashError('Please select an event date.'); return false; }
            if (!state.booking.booking_shift || !state.booking.booking_time) { flashError('Please select a shift (Morning or Evening).'); return false; }
            state.booking.booking_date = start;
            state.booking.event_end_date = start;
        }
        if (step === 3) {
            const count = parseInt(document.getElementById('guest-count').value);
            if (!count || count < 1) { flashError('Please enter a valid guest count.'); return false; }
            state.booking.guest_count = count;
        }
        if (step === 4 && !state.booking.venue_id) {
            flashError('Please select a hall to continue.'); return false;
        }
        return true;
    }

    function flashError(msg) {
        const existing = document.getElementById('toast-err');
        if (existing) existing.remove();
        const toast = document.createElement('div');
        toast.id = 'toast-err';
        toast.className = 'toast-notify toast-error';
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> ${escapeHtml(msg)}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3800);
    }

    function updateUI() {
        // Activate correct step
        document.querySelectorAll('.step-content').forEach((el, idx) => {
            el.classList.remove('active');
            if (idx + 1 === state.currentStep) el.classList.add('active');
        });

        const stepHeader = document.getElementById('booking-step-header');
        if (stepHeader) {
            stepHeader.classList.toggle('hidden', state.currentStep === state.totalSteps);
        }

        const meta = stepMeta[state.currentStep - 1];

        const pct = Math.round((state.currentStep / state.totalSteps) * 100);
        progressBar.style.width = `${pct}%`;
        const progressTrack = document.getElementById('progress-track');
        if (progressTrack) {
            progressTrack.setAttribute('aria-valuenow', String(state.currentStep));
            progressTrack.setAttribute('aria-valuetext', `Step ${state.currentStep} of ${state.totalSteps}`);
        }
        const progressPct = document.getElementById('progress-pct');
        if (progressPct) progressPct.textContent = `${pct}%`;

        const liveRegion = document.getElementById('booking-live-region');
        if (liveRegion) {
            liveRegion.textContent = `Step ${state.currentStep} of ${state.totalSteps}. ${meta.title}. ${meta.subtitle}`;
        }

        // Live Total Indicator Visibility
        const liveIndicator = document.getElementById('live-price-indicator');
        if (state.currentStep >= 4 && state.currentStep < state.totalSteps) {
            liveIndicator.classList.remove('hidden');
            liveIndicator.classList.add('flex');
            refreshLiveTotal();
        } else {
            liveIndicator.classList.remove('flex');
            liveIndicator.classList.add('hidden');
        }

        // Badge / title / subtitle
        stepBadge.textContent = `Step ${state.currentStep} of ${state.totalSteps}`;
        stepTitle.textContent  = meta.title;
        stepSubtitle.textContent = meta.subtitle;

        // Dots
        updateStepDots();

        // Prev button
        if (state.currentStep === 1 || state.currentStep === state.totalSteps) {
            prevBtn.classList.add('opacity-0', 'pointer-events-none');
        } else {
            prevBtn.classList.remove('opacity-0', 'pointer-events-none');
        }

        // Next button & nav bar visibility
        if (state.currentStep === state.totalSteps) {
            navBtns.style.display = 'none';
        } else {
            navBtns.style.display = '';
            if (state.currentStep === 6) {
                nextBtn.innerHTML = '<i class="fa-solid fa-paper-plane text-xs"></i> Complete Booking';
            } else {
                nextBtn.innerHTML = 'Continue <i class="fa-solid fa-arrow-right text-xs"></i>';
            }
            nextBtn.disabled = false;
        }
    }

    async function submitBooking() {
        nextBtn.disabled = true;
        nextBtn.innerHTML = '<i class="fa-solid fa-spinner animate-spin text-xs"></i> Processing…';

        try {
            const payload = {
                category_id: state.booking.category_id,
                event_category: state.booking.event_category,
                booking_date: state.booking.booking_date,
                event_end_date: state.booking.event_end_date || null,
                booking_shift: state.booking.booking_shift,
                booking_time: state.booking.booking_time,
                guest_count: state.booking.guest_count,
                venue_id: state.booking.venue_id,
                venue_name: state.booking.venue_name,
                venue_price: state.booking.venue_price,
                total_price: state.booking.total_price,
                addons: state.booking.addons.map(a => a.id)
            };
            const res = await fetch('api/book.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const raw = await res.text();
            let data = null;
            try {
                data = raw ? JSON.parse(raw) : null;
            } catch (_) {
                // If the server returns an HTML/PHP fatal page, parsing JSON will fail.
                data = { message: raw ? raw.slice(0, 500) : 'Server returned empty response.' };
            }
            if (res.ok) {
                document.getElementById('confirmed-category').textContent = state.booking.event_category;
                goToStep(7);
            } else {
                if (res.status === 401) {
                    const next = encodeURIComponent(window.location.pathname + window.location.search);
                    const loginPath = state.userType === 'admin' ? 'admin/login.php' : 'user/login.php';
                    window.location.href = `${loginPath}?next=${next}`;
                    return;
                }
                flashError(data.message || 'Failed to create booking. Please try again.');
                nextBtn.disabled = false;
                nextBtn.innerHTML = '<i class="fa-solid fa-paper-plane text-xs"></i> Complete Booking';
            }
        } catch(e) {
            const detail = e && e.message ? ` (${e.message})` : '';
            console.error('submitBooking fetch failed:', e);
            flashError(`Network error. Please check your connection and try again.${detail}`);
            nextBtn.disabled = false;
            nextBtn.innerHTML = '<i class="fa-solid fa-paper-plane text-xs"></i> Complete Booking';
        }
    }

    // ─── Event Listeners ─────────────────────────────────────────────────
    function setupListeners() {
        nextBtn.addEventListener('click', async () => {
            if (state.currentStep === 6) submitBooking();
            else {
                const originalHtml = nextBtn.innerHTML;
                nextBtn.innerHTML = '<i class="fa-solid fa-spinner animate-spin text-xs"></i> Loading...';
                await goToStep(state.currentStep + 1);
                // If it fails to advance and step doesn't change, we should restore html
                // But updateUI is called which resets it if it succeeds. Let's just update UI.
                updateUI();
            }
        });
        prevBtn.addEventListener('click', () => goToStep(state.currentStep - 1));

        // Guest +/- buttons
        document.getElementById('guest-inc')?.addEventListener('click', () => {
            const input = document.getElementById('guest-count');
            input.value = Math.max(1, parseInt(input.value || 0, 10) + 10);
            syncGuestPresets();
        });
        document.getElementById('guest-dec')?.addEventListener('click', () => {
            const input = document.getElementById('guest-count');
            input.value = Math.max(1, parseInt(input.value || 10, 10) - 10);
            syncGuestPresets();
        });
        document.getElementById('guest-count')?.addEventListener('input', syncGuestPresets);
        document.getElementById('guest-count')?.addEventListener('change', syncGuestPresets);

        document.querySelectorAll('.guest-preset').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById('guest-count');
                if (input) input.value = btn.dataset.val;
                document.querySelectorAll('.guest-preset').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });

        // Add-on modal close
        closeModal.addEventListener('click', () => {
            addonModal.classList.add('hidden');
            addonModal.classList.remove('flex');
        });
        addonModal.addEventListener('click', (e) => {
            if (e.target === addonModal || e.target.classList.contains('modal-overlay')) {
                addonModal.classList.add('hidden');
                addonModal.classList.remove('flex');
            }
        });

        // Venue modal close
        closeVenueModal.addEventListener('click', () => {
            venueModal.classList.add('hidden');
            venueModal.classList.remove('flex');
        });
        venueModal.addEventListener('click', (e) => {
            if (e.target === venueModal || e.target.classList.contains('modal-overlay')) {
                venueModal.classList.add('hidden');
                venueModal.classList.remove('flex');
            }
        });

        venueModalContent.addEventListener('click', (e) => {
            const btn = e.target.closest('.gallery-thumb[data-gallery-index]');
            if (!btn) return;
            e.preventDefault();
            const idx = parseInt(btn.getAttribute('data-gallery-index'), 10);
            const urls = window._venueGalleryUrls;
            if (urls && urls.length) window.openLightboxGallery(urls, idx);
        });

        const lb = document.getElementById('lightbox-overlay');
        const lbBackdrop = document.getElementById('lightbox-backdrop');
        const lbClose = document.getElementById('lightbox-close');
        const lbPrev = document.getElementById('lightbox-prev');
        const lbNext = document.getElementById('lightbox-next');
        lbBackdrop?.addEventListener('click', () => window.closeLightbox());
        lbClose?.addEventListener('click', () => window.closeLightbox());
        lbPrev?.addEventListener('click', (e) => { e.stopPropagation(); window.lightboxPrev(); });
        lbNext?.addEventListener('click', (e) => { e.stopPropagation(); window.lightboxNext(); });
        lb?.addEventListener('click', (e) => {
            if (e.target === lb) window.closeLightbox();
        });

        document.addEventListener('keydown', (e) => {
            if (!lightboxOpen) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                window.closeLightbox();
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                window.lightboxPrev();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                window.lightboxNext();
            }
        });
    }

    // ─── Boot ─────────────────────────────────────────────────────────────
    init();
});
