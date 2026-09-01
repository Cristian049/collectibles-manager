<?php $isOwner = $session && $session['id'] == $collection['user_id']; ?>
<div class="flex items-start justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold"><?= htmlspecialchars($collection['name']) ?></h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            by @<?= htmlspecialchars($collection['owner_username']) ?> &bull;
            <?= $collection['item_count'] ?> items &bull;
            <?= $collection['is_public'] ? '<span class="text-green-600 dark:text-green-400">Public</span>' : '<span class="text-gray-500 dark:text-gray-400">Private</span>' ?>
        </p>
        <?php if ($collection['description']): ?>
        <p class="text-gray-600 dark:text-gray-300 mt-2 max-w-2xl"><?= htmlspecialchars($collection['description']) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($isOwner): ?>
    <div class="flex gap-2">
        <a href="/collections/<?= $collection['id'] ?>/edit" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:border-amber-400 hover:text-amber-600 transition">
            <i class="fa-solid fa-pen mr-1"></i>Edit
        </a>
        <form action="/collections/<?= $collection['id'] ?>/delete" method="POST" onsubmit="return confirm('Delete this collection?')">
            <button class="px-4 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-semibold hover:bg-red-50 transition">
                <i class="fa-solid fa-trash mr-1"></i>Delete
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if (empty($collection['items'])): ?>
<div class="text-center py-16 text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-800 rounded-xl shadow">
    <i class="fa-solid fa-inbox text-5xl mb-4 block opacity-30"></i>
    <p>No items in this collection yet.</p>
    <?php if ($isOwner): ?><a href="/collectibles/new" class="mt-3 inline-block px-4 py-2 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold">Add Collectible</a><?php endif; ?>
</div>
<?php else: ?>
<div id="collection-items" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4"></div>
<script>
    const collectionItems = <?= json_encode($collection['items']) ?>;
    document.addEventListener('DOMContentLoaded', () => {
        CollectHub.showSkeleton('collection-items', Math.min(collectionItems.length || 4, 8));
        setTimeout(() => CollectHub.renderCards('collection-items', collectionItems), 150);
    });
</script>
<?php endif; ?>
