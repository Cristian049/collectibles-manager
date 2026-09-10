/**
 * CollectHub — main JS module.
 *
 * Architecture (mirrors SugarCRM pattern):
 *  - PHP renders the page skeleton and injects data as JSON variables
 *  - Handlebars compiles client-side templates and renders them into the DOM
 *  - API module handles async fetches for live updates
 */

// ── Handlebars Helpers ────────────────────────────────────────────────────────

Handlebars.registerHelper('firstImage', (images) => {
    if (!images || !images.length) return '/assets/img/placeholder.png';
    return Array.isArray(images) ? images[0].url : '/assets/img/placeholder.png';
});

Handlebars.registerHelper('formatPrice', (val) =>
    val != null && val !== '' ? `$${parseFloat(val).toFixed(2)}` : 'N/A'
);

Handlebars.registerHelper('conditionClass', (condition) => {
    const map = {
        'Mint':      'bg-green-100 text-green-800',
        'Excellent': 'bg-blue-100 text-blue-800',
        'Very Good': 'bg-cyan-100 text-cyan-800',
        'Good':      'bg-gray-100 text-gray-700',
        'Fair':      'bg-yellow-100 text-yellow-800',
        'Poor':      'bg-red-100 text-red-700',
    };
    return map[condition] || 'bg-gray-100 text-gray-700';
});

Handlebars.registerHelper('truncate', (str, len) =>
    str && str.length > len ? str.substring(0, len) + '…' : (str || '')
);

Handlebars.registerHelper('eq', (a, b) => a == b);
Handlebars.registerHelper('or', (a, b) => a || b);

// ── UI helpers: theme, toasts, skeletons, menus ──────────────────────────────

const UI = {
    // Dark-mode toggle (persisted in localStorage; no-FOUC script lives in the layout <head>)
    toggleTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}
    },

    // Animated toast notification. type: 'success' | 'error' | 'info'
    toast(message, type = 'info', duration = 4000) {
        const host = document.getElementById('toast-container');
        if (!host) return;

        const palette = {
            success: { border: 'border-green-500', icon: 'fa-circle-check text-green-500' },
            error:   { border: 'border-red-500',   icon: 'fa-triangle-exclamation text-red-500' },
            info:    { border: 'border-amber-500', icon: 'fa-circle-info text-amber-500' },
        }[type] || { border: 'border-amber-500', icon: 'fa-circle-info text-amber-500' };

        const el = document.createElement('div');
        el.className = `toast-enter flex items-start gap-3 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 `
            + `shadow-lg rounded-lg border-l-4 ${palette.border} px-4 py-3 text-sm`;
        el.setAttribute('role', 'status');
        el.innerHTML =
            `<i class="fa-solid ${palette.icon} mt-0.5"></i>` +
            `<span class="flex-1"></span>` +
            `<button aria-label="Dismiss" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 leading-none">&times;</button>`;
        el.querySelector('span').textContent = message;

        const dismiss = () => {
            el.classList.remove('toast-enter');
            el.classList.add('toast-leave');
            el.addEventListener('animationend', () => el.remove(), { once: true });
        };
        el.querySelector('button').addEventListener('click', dismiss);
        host.appendChild(el);
        if (duration > 0) setTimeout(dismiss, duration);
    },

    // Fill a grid container with shimmering placeholder cards while data loads
    showSkeleton(containerId, count = 8) {
        const container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = Array.from({ length: count }).map(() => `
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
                <div class="skeleton w-full h-44"></div>
                <div class="p-3 space-y-2">
                    <div class="skeleton h-3.5 w-3/4 rounded"></div>
                    <div class="skeleton h-3 w-1/2 rounded"></div>
                    <div class="skeleton h-3 w-1/3 rounded mt-3"></div>
                </div>
            </div>
        `).join('');
    },

    // Wire up nav interactions — called once on DOMContentLoaded from the layout
    initUI() {
        // Theme toggle
        document.getElementById('theme-toggle')?.addEventListener('click', () => UI.toggleTheme());

        // Mobile menu
        const mToggle = document.getElementById('mobile-menu-toggle');
        const mMenu   = document.getElementById('mobile-menu');
        const mIcon   = document.getElementById('mobile-menu-icon');
        mToggle?.addEventListener('click', () => {
            const open = mMenu.classList.toggle('hidden') === false;
            mToggle.setAttribute('aria-expanded', String(open));
            mIcon?.classList.toggle('fa-bars', !open);
            mIcon?.classList.toggle('fa-xmark', open);
        });

        // Click-based dropdowns
        document.querySelectorAll('[data-dropdown]').forEach((root) => {
            const btn   = root.querySelector('[data-dropdown-toggle]');
            const menu  = root.querySelector('[data-dropdown-menu]');
            const caret = root.querySelector('[data-dropdown-caret]');
            if (!btn || !menu) return;

            const close = () => {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                caret?.classList.remove('rotate-180');
            };
            const open = () => {
                menu.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
                caret?.classList.add('rotate-180');
            };

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                menu.classList.contains('hidden') ? open() : close();
            });
            document.addEventListener('click', (e) => {
                if (!root.contains(e.target)) close();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') close();
            });
        });
    },
};

// ── Compiled Templates ────────────────────────────────────────────────────────

const TEMPLATES = {};

function getTemplate(id) {
    if (!TEMPLATES[id]) {
        const el = document.getElementById(id);
        if (!el) return null;
        TEMPLATES[id] = Handlebars.compile(el.innerHTML);
    }
    return TEMPLATES[id];
}

// ── CollectHub Namespace ──────────────────────────────────────────────────────

const CollectHub = {

    // Render a collectible card grid using the shared HBS template
    renderCards(containerId, items, compact = false) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (!items || !items.length) {
            container.innerHTML = `<div class="col-span-full text-center py-10 text-gray-400 dark:text-gray-500">
                <i class="fa-solid fa-inbox text-4xl mb-3 block opacity-40"></i><p>Nothing here yet.</p></div>`;
            return;
        }

        const tplId = compact ? 'tpl-collectible-card-compact' : 'tpl-collectible-card';
        let tpl = getTemplate(tplId);

        // Fallback: build inline template if none found in DOM
        if (!tpl) {
            tpl = Handlebars.compile(`
                {{#each items}}
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm ring-1 ring-black/5 dark:ring-white/10 hover:-translate-y-1 hover:shadow-lg hover:ring-amber-400/60 transition duration-200 overflow-hidden group">
                    <div class="relative overflow-hidden">
                        <img src="{{firstImage images}}" alt="{{name}}"
                             class="w-full h-44 object-cover group-hover:scale-105 transition-transform duration-300 ease-out">
                        <span class="absolute top-2 right-2 text-xs px-2 py-0.5 rounded-full font-semibold {{conditionClass condition}}">
                            {{condition}}
                        </span>
                        {{#if is_for_sale}}
                        <span class="absolute top-2 left-2 text-xs px-2 py-0.5 bg-green-500 text-white rounded-full font-semibold">For Sale</span>
                        {{/if}}
                    </div>
                    <div class="p-3">
                        <p class="font-semibold text-sm truncate">{{truncate name 50}}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                            <i class="fa-solid fa-tag mr-1"></i>{{category_name}}{{#if year}} · {{year}}{{/if}}
                        </p>
                        <div class="flex items-center justify-between">
                            <span class="text-green-600 dark:text-green-400 font-bold text-sm">{{formatPrice estimated_value}}</span>
                            <a href="/collectibles/{{id}}"
                               class="text-xs px-2 py-1 border border-gray-300 dark:border-gray-600 rounded hover:border-amber-400 hover:text-amber-600 transition">
                                View
                            </a>
                        </div>
                    </div>
                </div>
                {{/each}}
            `);
        }

        container.innerHTML = tpl({ items });
    },

    // Render category buttons on homepage
    renderCategories(containerId, categories) {
        const container = document.getElementById(containerId);
        if (!container || !categories) return;

        const tpl = getTemplate('tpl-category') || Handlebars.compile(`
            {{#each categories}}
            <a href="/collectibles?category={{id}}"
               class="flex items-center gap-2 justify-center px-3 py-2 border border-gray-300 dark:border-gray-700 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:border-amber-400 hover:text-amber-600 bg-white dark:bg-gray-800 transition">
                <i class="fa-solid fa-{{icon}} text-gray-400 dark:text-gray-500"></i> {{name}}
            </a>
            {{/each}}
        `);

        container.innerHTML = tpl({ categories });
    },

    // Pie/doughnut chart for value by category
    renderPieChart(canvasId, data) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !data.length) return;

        const palette = ['#f59e0b','#3b82f6','#10b981','#8b5cf6','#ef4444','#06b6d4','#f97316','#84cc16'];
        const isDark  = document.documentElement.classList.contains('dark');

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: data.map(d => d.name),
                datasets: [{
                    data:            data.map(d => parseFloat(d.total)),
                    backgroundColor: palette.slice(0, data.length),
                    borderWidth: 2,
                    borderColor: isDark ? '#1f2937' : '#fff',
                }],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'right', labels: { color: isDark ? '#d1d5db' : '#374151' } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ` $${ctx.parsed.toFixed(2)}`,
                        },
                    },
                },
            },
        });
    },

    // ── Image Carousel ────────────────────────────────────────────────────────

    _slide: 0,
    _totalSlides: 0,

    initCarousel(total) {
        this._totalSlides = total;
        this._slide = 0;
    },

    goSlide(index) {
        const slides = document.querySelectorAll('[data-slide]');
        const thumbs = document.querySelectorAll('[data-thumb]');
        slides.forEach(s => s.classList.replace('opacity-100', 'opacity-0'));
        thumbs.forEach(t => t.classList.replace('border-amber-400', 'border-transparent'));

        const target = document.querySelector(`[data-slide="${index}"]`);
        if (target) target.classList.replace('opacity-0', 'opacity-100');

        const thumb = document.querySelector(`[data-thumb="${index}"]`);
        if (thumb) thumb.classList.replace('border-transparent', 'border-amber-400');

        this._slide = index;
    },

    nextSlide() {
        this.goSlide((this._slide + 1) % this._totalSlides);
    },

    prevSlide() {
        this.goSlide((this._slide - 1 + this._totalSlides) % this._totalSlides);
    },

    // ── Countdown timers ─────────────────────────────────────────────────────

    /**
     * Tick a countdown into `el`. `endsAt` / `serverNow` are "YYYY-MM-DDTHH:MM:SS"
     * on the same server clock; we use the delta so the viewer's timezone is
     * irrelevant. Returns a handle with .setEndsAt() (anti-snipe) and .stop().
     */
    startCountdown(el, endsAt, serverNow, onExpire) {
        const parse = (s) => Date.parse(s.replace(' ', 'T'));
        let skew    = Date.now() - parse(serverNow);   // localNow - serverNow
        let target  = parse(endsAt);
        let done    = false;
        let timer   = null;

        const fmt = (ms) => {
            if (ms <= 0) return 'ended';
            const s = Math.floor(ms / 1000);
            const d = Math.floor(s / 86400);
            const h = Math.floor((s % 86400) / 3600);
            const m = Math.floor((s % 3600) / 60);
            const ss = s % 60;
            if (d > 0) return `${d}d ${h}h ${m}m`;
            if (h > 0) return `${h}h ${m}m ${String(ss).padStart(2, '0')}s`;
            return `${m}:${String(ss).padStart(2, '0')}`;
        };

        const tick = () => {
            const remaining = target - (Date.now() - skew);
            el.textContent = fmt(remaining);
            el.classList.toggle('text-red-500', remaining > 0 && remaining < 60000);
            if (remaining <= 0 && !done) {
                done = true;
                clearInterval(timer);
                if (onExpire) onExpire();
            }
        };

        tick();
        timer = setInterval(tick, 1000);

        return {
            setEndsAt(newEndsAt) { target = parse(newEndsAt); done = false; },
            stop() { clearInterval(timer); },
        };
    },
};

// Expose UI helpers through the CollectHub namespace (used by the layout & views)
CollectHub.toast        = UI.toast;
CollectHub.showSkeleton = UI.showSkeleton;
CollectHub.initUI       = UI.initUI;
CollectHub.toggleTheme  = UI.toggleTheme;

// ── Notifications centre ─────────────────────────────────────────────────────

CollectHub.notifications = {
    // Poll the notifications endpoint every 20s and refresh the bell badge + list.
    init() {
        if (!document.getElementById('notif-bell')) return;

        document.getElementById('notif-markall')?.addEventListener('click', async (e) => {
            e.preventDefault();
            await fetch('/notifications/read', { method: 'POST' });
            this.refresh();
        });

        this.refresh();
        setInterval(() => this.refresh(), 20000);
    },

    async refresh() {
        let data;
        try {
            data = await (await fetch('/api/notifications', { headers: { Accept: 'application/json' } })).json();
        } catch (e) { return; }

        const badge = document.getElementById('notif-badge');
        if (badge) {
            badge.textContent = data.unread > 9 ? '9+' : data.unread;
            badge.hidden = data.unread === 0;
        }

        const list = document.getElementById('notif-list');
        if (!list) return;
        if (!data.items.length) {
            list.innerHTML = `<p class="px-4 py-6 text-center text-sm text-gray-400 dark:text-gray-500">No notifications yet.</p>`;
            return;
        }
        const esc = (s) => { const d = document.createElement('div'); d.textContent = String(s ?? ''); return d.innerHTML; };
        list.innerHTML = data.items.map((n) => `
            <a href="${esc(n.link || '#')}" data-id="${n.id}"
               class="notif-item flex gap-3 px-4 py-3 border-b border-gray-100 dark:border-gray-700 last:border-0
                      hover:bg-gray-50 dark:hover:bg-gray-700/50 ${n.is_read ? 'opacity-60' : ''}">
                <span class="mt-0.5 w-2 h-2 rounded-full shrink-0 ${n.is_read ? 'bg-transparent' : 'bg-amber-400'}"></span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold truncate">${esc(n.title)}</span>
                    ${n.body ? `<span class="block text-xs text-gray-500 dark:text-gray-400">${esc(n.body)}</span>` : ''}
                    <span class="block text-[11px] text-gray-400 mt-0.5">${timeAgo(n.created_at)}</span>
                </span>
            </a>`).join('');

        list.querySelectorAll('.notif-item').forEach((a) => {
            a.addEventListener('click', () => {
                fetch(`/notifications/${a.dataset.id}/read`, { method: 'POST' });
            });
        });
    },
};

// ── Auction room (detail page) ──────────────────────────────────────────────

CollectHub.auction = {
    init(id, opts = {}) {
        this.id      = id;
        this.opts    = opts;
        this.form    = document.getElementById('bid-form');
        this.cd      = null;

        const cdEl = document.getElementById('auction-countdown');
        if (cdEl) {
            this.cd = CollectHub.startCountdown(
                cdEl, cdEl.dataset.endsAt, cdEl.dataset.serverNow,
                () => this.refresh()
            );
        }

        this.form?.addEventListener('submit', (e) => this.submitBid(e));

        this._timer = setInterval(() => this.refresh(), 4000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) this.refresh();
        });
    },

    async submitBid(e) {
        e.preventDefault();
        const input = this.form.querySelector('[name="amount"]');
        const btn   = this.form.querySelector('button[type="submit"]');
        btn.disabled = true;

        try {
            const res  = await fetch(`/auctions/${this.id}/bid`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ amount: input.value }),
            });
            const data = await res.json();
            if (data.error) { UI.toast(data.error, 'error'); return; }

            UI.toast(data.extended ? "Bid placed — timer extended!" : "You're the highest bidder!", 'success');
            this.apply(data.auction);
            input.value = '';
        } catch (err) {
            UI.toast('Network error, try again.', 'error');
        } finally {
            btn.disabled = false;
        }
    },

    async refresh() {
        let a;
        try {
            a = await (await fetch(`/api/auctions/${this.id}`, { headers: { Accept: 'application/json' } })).json();
        } catch (e) { return; }
        if (a && !a.error) this.apply(a);
    },

    apply(a) {
        const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        const money = (n) => '$' + Number(n).toFixed(2);

        set('a-current', a.current_bid != null ? money(a.current_bid) : money(a.start_price) + ' (start)');
        set('a-bidcount', a.bid_count);
        set('a-leader', a.bidder_username ? '@' + a.bidder_username : '—');

        const minEl = document.getElementById('a-min');
        if (minEl) minEl.textContent = money(a.min_next_bid);
        const input = this.form?.querySelector('[name="amount"]');
        if (input) { input.min = a.min_next_bid; input.placeholder = 'min ' + money(a.min_next_bid); }

        const reserveEl = document.getElementById('a-reserve');
        if (reserveEl && a.has_reserve) {
            reserveEl.textContent = a.reserve_met ? 'Reserve met' : 'Reserve not met';
            reserveEl.className = 'text-xs font-semibold ' + (a.reserve_met ? 'text-green-600 dark:text-green-400' : 'text-amber-600 dark:text-amber-400');
        }

        // anti-snipe extension
        if (this.cd && document.getElementById('auction-countdown')?.dataset.endsAt !== a.ends_at) {
            document.getElementById('auction-countdown').dataset.endsAt = a.ends_at;
            this.cd.setEndsAt(a.ends_at);
        }

        // you-are-winning / outbid banner
        const banner = document.getElementById('a-yourstatus');
        if (banner && this.opts.userId) {
            if (a.status !== 'live') {
                banner.hidden = true;
            } else if (a.current_bidder_id === this.opts.userId) {
                banner.hidden = false;
                banner.textContent = "You're winning this auction";
                banner.className = 'mb-3 text-sm font-semibold text-green-700 bg-green-100 dark:bg-green-900/40 dark:text-green-300 rounded-lg px-3 py-2';
            } else if (a.bids.some(b => b.bidder === this.opts.username)) {
                banner.hidden = false;
                banner.textContent = "You've been outbid";
                banner.className = 'mb-3 text-sm font-semibold text-red-700 bg-red-100 dark:bg-red-900/40 dark:text-red-300 rounded-lg px-3 py-2';
            } else {
                banner.hidden = true;
            }
        }

        // bid history
        const hist = document.getElementById('a-history');
        if (hist) {
            hist.innerHTML = a.bids.length
                ? a.bids.map(b => `<tr class="border-b border-gray-100 dark:border-gray-700 last:border-0">
                        <td class="py-1.5 pr-3">@${b.bidder}</td>
                        <td class="py-1.5 text-right font-semibold">${money(b.amount)}</td>
                        <td class="py-1.5 pl-3 text-right text-gray-400 text-xs">${timeAgo(b.created_at)}</td></tr>`).join('')
                : `<tr><td colspan="3" class="py-3 text-center text-gray-400 text-sm">No bids yet — be the first.</td></tr>`;
        }

        if (a.status !== 'live') {
            this.cd?.stop();
            clearInterval(this._timer);
            const box = document.getElementById('bid-box');
            if (box && !box.dataset.ended) {
                box.dataset.ended = '1';
                box.innerHTML = `<p class="text-center text-sm font-semibold py-3">
                    ${a.status === 'settled' ? 'Auction won by @' + (a.bidder_username || '—') : 'Auction ended — no sale'}</p>`;
            }
        }
    },
};

function timeAgo(dt) {
    const then = Date.parse(String(dt).replace(' ', 'T'));
    if (isNaN(then)) return '';
    const s = Math.floor((Date.now() - then) / 1000);
    if (s < 60) return 'just now';
    if (s < 3600) return Math.floor(s / 60) + 'm ago';
    if (s < 86400) return Math.floor(s / 3600) + 'h ago';
    return Math.floor(s / 86400) + 'd ago';
}
