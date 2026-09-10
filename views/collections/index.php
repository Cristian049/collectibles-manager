<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold"><i class="fa-solid fa-folder-open text-amber-500 mr-2"></i>Public Collections</h1>
    <?php if ($session): ?>
    <a href="/collections/new" class="flex items-center gap-2 px-4 py-2 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300">
        <i class="fa-solid fa-plus"></i> New Collection
    </a>
    <?php endif; ?>
</div>

<?php if (empty($collections)): ?>
<div class="text-center py-16 text-gray-400 dark:text-gray-500"><i class="fa-solid fa-folder-open text-5xl mb-4 block opacity-30"></i><p>No public collections yet.</p></div>
<?php else: ?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
    <?php foreach ($collections as $col): ?>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm ring-1 ring-black/5 dark:ring-white/10 hover:-translate-y-1 hover:shadow-lg hover:ring-amber-400/60 transition duration-200 overflow-hidden group">
        <?php if ($col['cover_image']): ?>
        <div class="overflow-hidden">
        <img src="<?= htmlspecialchars($col['cover_image']) ?>" class="w-full h-40 object-cover group-hover:scale-105 transition-transform duration-300 ease-out">
        </div>
        <?php else: ?>
        <div class="w-full h-40 bg-gradient-to-br from-amber-100 to-amber-200 flex items-center justify-center">
            <i class="fa-solid fa-folder-open text-amber-400 text-4xl"></i>
        </div>
        <?php endif; ?>
        <div class="p-4">
            <p class="font-bold truncate"><?= htmlspecialchars($col['name']) ?></p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                <i class="fa-solid fa-user mr-1"></i>@<?= htmlspecialchars($col['owner_username']) ?> &bull;
                <i class="fa-solid fa-box-archive ml-1 mr-1"></i><?= $col['item_count'] ?> items
            </p>
            <a href="/collections/<?= $col['id'] ?>" class="mt-3 block text-center py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:border-amber-400 hover:text-amber-600 transition">
                View Collection
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
