<div class="flex gap-6">
    <!-- Sidebar filters -->
    <aside class="w-64 shrink-0 hidden lg:block">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 sticky top-20">
            <h3 class="font-bold text-lg mb-4"><i class="fa-solid fa-sliders mr-2 text-amber-500"></i>Filters</h3>
            <form action="/collectibles" method="GET" id="filter-form">
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-1">Search</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($filters['query']) ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400"
                        placeholder="Name, brand…">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-1">Category</label>
                    <select name="category" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $filters['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-1">Condition</label>
                    <select name="condition" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="">Any</option>
                        <?php foreach (['Poor','Fair','Good','Very Good','Excellent','Mint'] as $c): ?>
                        <option value="<?= $c ?>" <?= $filters['condition'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-1">Value ($)</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_price" value="<?= htmlspecialchars($filters['min_price']) ?>"
                            placeholder="Min" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-2 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <input type="number" name="max_price" value="<?= htmlspecialchars($filters['max_price']) ?>"
                            placeholder="Max" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-2 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>
                </div>
                <div class="mb-5 flex flex-col gap-2">
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input type="checkbox" name="for_sale" value="1" <?= $filters['for_sale'] ? 'checked' : '' ?> class="rounded accent-amber-500"> For Sale
                    </label>
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input type="checkbox" name="for_trade" value="1" <?= $filters['for_trade'] ? 'checked' : '' ?> class="rounded accent-amber-500"> For Trade
                    </label>
                </div>
                <button type="submit" class="w-full py-2 bg-gray-900 dark:bg-amber-400 dark:text-gray-900 text-white rounded-lg text-sm font-semibold hover:bg-gray-700 dark:hover:bg-amber-300">Apply Filters</button>
                <a href="/collectibles" class="block text-center mt-2 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">Clear All</a>
            </form>
        </div>
    </aside>

    <!-- Results -->
    <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between mb-5">
            <h1 class="text-xl font-bold"><?= $result['total'] ?> Collectibles</h1>
            <?php if ($session): ?>
            <a href="/collectibles/new" class="flex items-center gap-2 px-4 py-2 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300">
                <i class="fa-solid fa-plus"></i> Add Item
            </a>
            <?php endif; ?>
        </div>

        <?php if (empty($result['rows'])): ?>
        <div class="text-center py-16 text-gray-400 dark:text-gray-500">
            <i class="fa-solid fa-inbox text-6xl mb-4 block"></i>
            <p>No collectibles found. <a href="/collectibles" class="text-amber-600 hover:underline">Clear filters</a>
            <?php if ($session): ?> or <a href="/collectibles/new" class="text-amber-600 hover:underline">add one!</a><?php endif; ?></p>
        </div>
        <?php else: ?>
        <!-- HBS renders the grid client-side -->
        <div id="collectibles-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4"></div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="flex justify-center gap-2 mt-8">
            <?php if ($page > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>"
               class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:border-amber-400 hover:text-amber-600">Prev</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
               class="px-4 py-2 border rounded-lg text-sm <?= $i === $page ? 'bg-amber-400 text-gray-900 font-bold border-amber-400' : 'border-gray-300 dark:border-gray-600 hover:border-amber-400 hover:text-amber-600' ?>">
                <?= $i ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>"
               class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:border-amber-400 hover:text-amber-600">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    const collectiblesData = <?= json_encode($result['rows']) ?>;
    document.addEventListener('DOMContentLoaded', () => {
        const grid = document.getElementById('collectibles-grid');
        if (grid) {
            CollectHub.showSkeleton('collectibles-grid', Math.min(collectiblesData.length || 8, 12));
            setTimeout(() => CollectHub.renderCards('collectibles-grid', collectiblesData), 150);
        }
    });
</script>
