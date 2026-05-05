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
            container.innerHTML = `<div class="col-span-full text-center py-10 text-gray-400">
                <i class="fa-solid fa-inbox text-4xl mb-3 block opacity-40"></i><p>Nothing here yet.</p></div>`;
            return;
        }

        const tplId = compact ? 'tpl-collectible-card-compact' : 'tpl-collectible-card';
        let tpl = getTemplate(tplId);

        // Fallback: build inline template if none found in DOM
        if (!tpl) {
            tpl = Handlebars.compile(`
                {{#each items}}
                <div class="bg-white rounded-xl shadow hover:shadow-md transition overflow-hidden group">
                    <div class="relative">
                        <img src="{{firstImage images}}" alt="{{name}}"
                             class="w-full h-44 object-cover group-hover:scale-105 transition-transform duration-300">
                        <span class="absolute top-2 right-2 text-xs px-2 py-0.5 rounded-full font-semibold {{conditionClass condition}}">
                            {{condition}}
                        </span>
                        {{#if is_for_sale}}
                        <span class="absolute top-2 left-2 text-xs px-2 py-0.5 bg-green-500 text-white rounded-full font-semibold">For Sale</span>
                        {{/if}}
                    </div>
                    <div class="p-3">
                        <p class="font-semibold text-sm truncate">{{truncate name 50}}</p>
                        <p class="text-xs text-gray-500 mb-2">
                            <i class="fa-solid fa-tag mr-1"></i>{{category_name}}{{#if year}} · {{year}}{{/if}}
                        </p>
                        <div class="flex items-center justify-between">
                            <span class="text-green-600 font-bold text-sm">{{formatPrice estimated_value}}</span>
                            <a href="/collectibles/{{id}}"
                               class="text-xs px-2 py-1 border border-gray-300 rounded hover:border-amber-400 hover:text-amber-600 transition">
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
               class="flex items-center gap-2 justify-center px-3 py-2 border border-gray-300 rounded-lg text-sm hover:border-amber-400 hover:text-amber-600 bg-white transition">
                <i class="fa-solid fa-{{icon}}"></i> {{name}}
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

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: data.map(d => d.name),
                datasets: [{
                    data:            data.map(d => parseFloat(d.total)),
                    backgroundColor: palette.slice(0, data.length),
                    borderWidth: 2,
                    borderColor: '#fff',
                }],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'right' },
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
};
