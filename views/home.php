<!-- Hero -->
<div class="rounded-2xl mb-10 py-16 px-8 text-center text-white" style="background: linear-gradient(135deg,#1a1a2e,#16213e,#0f3460)">
    <h1 class="text-5xl font-extrabold mb-4 text-amber-400">
        <i class="fa-solid fa-box-archive mr-3"></i>CollectHub
    </h1>
    <p class="text-xl text-gray-300 mb-8 max-w-xl mx-auto">Manage, showcase, and trade your collectibles with collectors worldwide.</p>
    <div class="flex justify-center">
    <?php if ($session): ?>
        <a href="/dashboard" class="inline-flex items-center gap-2 px-6 py-3 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 mr-3">
            <i class="fa-solid fa-gauge-high"></i> My Dashboard
        </a>
        <a href="/collectibles/new" class="inline-flex items-center gap-2 px-6 py-3 border border-white text-white rounded-lg hover:bg-white hover:text-gray-900 transition">
            <i class="fa-solid fa-plus"></i> Add Collectible
        </a>
    <?php else: ?>
        <a href="/auth/register" class="inline-flex items-center gap-2 px-6 py-3 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 mr-3">
            <i class="fa-solid fa-user-plus"></i> Get Started Free
        </a>
        <a href="/collectibles" class="inline-flex items-center gap-2 px-6 py-3 border border-white text-white rounded-lg hover:bg-white hover:text-gray-900 transition">
            <i class="fa-solid fa-grid-2"></i> Browse Collectibles
        </a>
    <?php endif; ?>
    </div>
</div>

<!-- Categories -->
<section class="mb-10">
    <h2 class="text-2xl font-bold mb-4">Browse by Category</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3" id="category-grid">
    </div>
</section>

<!-- HBS template for category buttons -->
<script id="tpl-category" type="text/x-handlebars-template">
    {{#each categories}}
    <a href="/collectibles?category={{id}}"
       class="flex items-center gap-2 justify-center px-3 py-2 border border-gray-300 dark:border-gray-700 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:border-amber-400 hover:text-amber-600 bg-white dark:bg-gray-800 transition">
        <i class="fa-solid fa-{{icon}} text-gray-400 dark:text-gray-500"></i> {{name}}
    </a>
    {{/each}}
</script>

<!-- Recent Collectibles -->
<section class="mb-10">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-2xl font-bold">Recently Added</h2>
        <a href="/collectibles" class="text-amber-600 hover:underline text-sm">View all &rarr;</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4" id="recent-grid"></div>
</section>

<!-- For Sale -->
<section class="mb-10">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-2xl font-bold"><i class="fa-solid fa-store text-green-600 dark:text-green-400 mr-2"></i>For Sale</h2>
        <a href="/marketplace" class="text-green-600 dark:text-green-400 hover:underline text-sm">Marketplace &rarr;</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4" id="sale-grid"></div>
</section>

<!-- HBS template for collectible card -->
<script id="tpl-collectible-card" type="text/x-handlebars-template">
    {{#each items}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm ring-1 ring-black/5 dark:ring-white/10 hover:-translate-y-1 hover:shadow-lg hover:ring-amber-400/60 transition duration-200 overflow-hidden group">
        <div class="relative overflow-hidden">
            <img src="{{firstImage images}}" alt="{{name}}"
                 class="w-full h-44 object-cover group-hover:scale-105 transition-transform duration-300 ease-out">
            <span class="absolute top-2 right-2 text-xs px-2 py-0.5 rounded-full font-semibold {{conditionClass condition}}">{{condition}}</span>
            {{#if is_for_sale}}<span class="absolute top-2 left-2 text-xs px-2 py-0.5 bg-green-500 text-white rounded-full font-semibold">For Sale</span>{{/if}}
        </div>
        <div class="p-3">
            <p class="font-semibold text-sm truncate">{{name}}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2"><i class="fa-solid fa-tag mr-1"></i>{{category_name}}{{#if year}} · {{year}}{{/if}}</p>
            <div class="flex items-center justify-between">
                <span class="text-green-600 dark:text-green-400 font-bold text-sm">{{formatPrice estimated_value}}</span>
                <a href="/collectibles/{{id}}" class="text-xs px-2 py-1 border border-gray-300 dark:border-gray-600 rounded hover:border-amber-400 hover:text-amber-600">View</a>
            </div>
        </div>
    </div>
    {{/each}}
</script>

<!-- PHP data injected as JSON for Handlebars -->
<script>
    const categoriesData   = <?= json_encode($categories) ?>;
    const recentData       = <?= json_encode($recent) ?>;
    const forSaleData      = <?= json_encode($forSale) ?>;

    document.addEventListener('DOMContentLoaded', () => {
        CollectHub.showSkeleton('recent-grid', 4);
        CollectHub.showSkeleton('sale-grid', 4);
        CollectHub.renderCategories('category-grid', categoriesData);
        // Brief delay so the skeleton is perceptible on fast local loads
        setTimeout(() => {
            CollectHub.renderCards('recent-grid', recentData);
            CollectHub.renderCards('sale-grid', forSaleData);
        }, 150);
    });
</script>
