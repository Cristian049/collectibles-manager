<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold"><i class="fa-solid fa-store text-green-600 dark:text-green-400 mr-2"></i>Marketplace</h1>
        <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Buy, sell, and trade collectibles with other collectors.</p>
    </div>
    <?php if ($session): ?>
    <a href="/marketplace/trades" class="flex items-center gap-2 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:border-amber-400 hover:text-amber-600 transition">
        <i class="fa-solid fa-right-left"></i> My Trades
    </a>
    <?php endif; ?>
</div>

<div id="marketplace-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4"></div>

<script>
    const marketplaceData = <?= json_encode($forSale) ?>;
    document.addEventListener('DOMContentLoaded', () => {
        CollectHub.showSkeleton('marketplace-grid', Math.min(marketplaceData.length || 12, 12));
        setTimeout(() => CollectHub.renderCards('marketplace-grid', marketplaceData), 150);
    });
</script>
