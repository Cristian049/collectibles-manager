<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Welcome back, <?= htmlspecialchars($session['username']) ?>!</h1>
    <a href="/collectibles/new" class="flex items-center gap-2 px-4 py-2 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300">
        <i class="fa-solid fa-plus"></i> Add Collectible
    </a>
</div>

<!-- Stats -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-full bg-amber-100 dark:bg-amber-500/15 flex items-center justify-center text-amber-600 dark:text-amber-400 text-xl"><i class="fa-solid fa-box-archive"></i></div>
        <div><p class="text-2xl font-bold"><?= $stats['totalCollectibles'] ?></p><p class="text-sm text-gray-500 dark:text-gray-400">Collectibles</p></div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-full bg-green-100 dark:bg-green-500/15 flex items-center justify-center text-green-600 dark:text-green-400 text-xl"><i class="fa-solid fa-dollar-sign"></i></div>
        <div><p class="text-2xl font-bold">$<?= number_format($stats['totalValue'], 0) ?></p><p class="text-sm text-gray-500 dark:text-gray-400">Est. Total Value</p></div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-full bg-blue-100 dark:bg-blue-500/15 flex items-center justify-center text-blue-600 dark:text-blue-400 text-xl"><i class="fa-solid fa-store"></i></div>
        <div><p class="text-2xl font-bold"><?= $stats['forSaleCount'] ?></p><p class="text-sm text-gray-500 dark:text-gray-400">For Sale</p></div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-full bg-purple-100 dark:bg-purple-500/15 flex items-center justify-center text-purple-600 dark:text-purple-400 text-xl"><i class="fa-solid fa-right-left"></i></div>
        <div><p class="text-2xl font-bold"><?= $stats['pendingTrades'] ?></p><p class="text-sm text-gray-500 dark:text-gray-400">Pending Trades</p></div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <!-- Value by Category Chart -->
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow p-6">
        <h3 class="font-bold text-lg mb-4">Value by Category</h3>
        <?php if (!empty($valueByCategory)): ?>
        <canvas id="valueChart" height="200"></canvas>
        <?php else: ?>
        <p class="text-gray-400 dark:text-gray-500 text-center py-8">No data yet. Add some collectibles!</p>
        <?php endif; ?>
    </div>

    <!-- Collections -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-lg">My Collections</h3>
            <a href="/collections/new" class="text-amber-600 dark:text-amber-400 text-sm hover:underline">+ New</a>
        </div>
        <?php if (empty($myCollections)): ?>
        <p class="text-gray-400 dark:text-gray-500 text-sm text-center py-4">No collections yet.</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach (array_slice($myCollections, 0, 5) as $col): ?>
            <a href="/collections/<?= $col['id'] ?>" class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                <?php if ($col['cover_image']): ?>
                <img src="<?= htmlspecialchars($col['cover_image']) ?>" alt="" class="w-10 h-10 rounded-lg object-cover">
                <?php else: ?>
                <div class="w-10 h-10 rounded-lg bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-gray-400"><i class="fa-solid fa-folder-open"></i></div>
                <?php endif; ?>
                <div class="min-w-0">
                    <p class="text-sm font-semibold truncate"><?= htmlspecialchars($col['name']) ?></p>
                    <p class="text-xs text-gray-400 dark:text-gray-500"><?= $col['item_count'] ?> items</p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Collectibles -->
<div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6 mb-8">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-bold text-lg">My Collectibles</h3>
        <a href="/collectibles?user_id=<?= $session['id'] ?>" class="text-amber-600 dark:text-amber-400 text-sm hover:underline">View all</a>
    </div>
    <?php if (empty($recentItems)): ?>
    <div class="text-center py-8 text-gray-400 dark:text-gray-500">
        <i class="fa-solid fa-inbox text-4xl mb-3 block"></i>
        <p>You haven't added any collectibles yet.</p>
        <a href="/collectibles/new" class="mt-3 inline-block px-4 py-2 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300">Add Your First</a>
    </div>
    <?php else: ?>
    <div id="dashboard-items" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3"></div>
    <?php endif; ?>
</div>

<!-- Wishlist -->
<?php if (!empty($wishlist)): ?>
<div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
    <h3 class="font-bold text-lg mb-4"><i class="fa-solid fa-heart text-red-500 mr-2"></i>Wishlist</h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3" id="wishlist-grid"></div>
</div>
<?php endif; ?>

<script>
    const dashboardItems = <?= json_encode($recentItems) ?>;
    const wishlistItems  = <?= json_encode($wishlist ?? []) ?>;
    const chartData      = <?= json_encode($valueByCategory) ?>;

    document.addEventListener('DOMContentLoaded', () => {
        if (dashboardItems.length && document.getElementById('dashboard-items')) {
            CollectHub.showSkeleton('dashboard-items', 6);
        }
        if (wishlistItems.length && document.getElementById('wishlist-grid')) {
            CollectHub.showSkeleton('wishlist-grid', 6);
        }
        setTimeout(() => {
            if (dashboardItems.length && document.getElementById('dashboard-items')) {
                CollectHub.renderCards('dashboard-items', dashboardItems, true);
            }
            if (wishlistItems.length && document.getElementById('wishlist-grid')) {
                CollectHub.renderCards('wishlist-grid', wishlistItems, true);
            }
        }, 150);
        if (chartData.length && document.getElementById('valueChart')) {
            CollectHub.renderPieChart('valueChart', chartData);
        }
    });
</script>
