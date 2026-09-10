<?php
$serverNow = date('Y-m-d\TH:i:s');
$img = function (array $a): string {
    return $a['item_images'][0]['url'] ?? '/assets/img/placeholder.png';
};
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold"><i class="fa-solid fa-gavel text-amber-500 mr-2"></i>Auction House</h1>
        <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Live bidding with anti-snipe protection — a late bid extends the clock.</p>
    </div>
    <?php if ($session): ?>
    <a href="/collectibles?user_id=<?= $session['id'] ?>" class="flex items-center gap-2 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:border-amber-400 hover:text-amber-600 transition">
        <i class="fa-solid fa-plus"></i> Auction an item
    </a>
    <?php endif; ?>
</div>

<?php if (empty($live)): ?>
<div class="text-center py-16 text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-800 rounded-xl shadow">
    <i class="fa-solid fa-gavel text-5xl mb-4 block opacity-30"></i>
    <p>No live auctions right now.</p>
    <?php if ($session): ?><p class="text-sm mt-1">List one of your items and get the bidding started.</p><?php endif; ?>
</div>
<?php else: ?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
    <?php foreach ($live as $a): ?>
    <a href="/auctions/<?= $a['id'] ?>" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm ring-1 ring-black/5 dark:ring-white/10 hover:-translate-y-1 hover:shadow-lg hover:ring-amber-400/60 transition duration-200 overflow-hidden group">
        <div class="relative overflow-hidden">
            <img src="<?= htmlspecialchars($img($a)) ?>" alt="<?= htmlspecialchars($a['item_name']) ?>"
                 class="w-full h-44 object-cover group-hover:scale-105 transition-transform duration-300">
            <span class="absolute top-2 left-2 text-xs px-2 py-0.5 bg-amber-500 text-white rounded-full font-semibold">
                <i class="fa-solid fa-bolt"></i> LIVE
            </span>
            <span class="absolute bottom-2 right-2 text-xs px-2 py-1 bg-black/70 text-white rounded-md font-mono"
                  data-countdown data-ends-at="<?= str_replace(' ', 'T', $a['ends_at']) ?>" data-server-now="<?= $serverNow ?>">…</span>
        </div>
        <div class="p-3">
            <p class="font-semibold text-sm truncate"><?= htmlspecialchars($a['item_name']) ?></p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                <i class="fa-solid fa-<?= htmlspecialchars($a['category_icon'] ?? 'tag') ?> mr-1"></i><?= htmlspecialchars($a['category_name'] ?? '—') ?>
            </p>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] text-gray-400 uppercase tracking-wide"><?= $a['current_bid'] !== null ? 'Current bid' : 'Starting at' ?></p>
                    <p class="text-green-600 dark:text-green-400 font-bold">$<?= number_format((float) ($a['current_bid'] ?? $a['start_price']), 2) ?></p>
                </div>
                <span class="text-xs text-gray-400"><?= (int) $a['bid_count'] ?> bid<?= (int) $a['bid_count'] === 1 ? '' : 's' ?></span>
            </div>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($ended)): ?>
<h2 class="text-lg font-bold mt-10 mb-4">Recently ended</h2>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <?php foreach ($ended as $a): ?>
    <a href="/auctions/<?= $a['id'] ?>" class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden opacity-90 hover:opacity-100 transition">
        <div class="relative">
            <img src="<?= htmlspecialchars($img($a)) ?>" alt="" class="w-full h-32 object-cover grayscale-[35%]">
            <span class="absolute top-2 left-2 text-xs px-2 py-0.5 rounded-full font-semibold <?= $a['status'] === 'settled' ? 'bg-green-600 text-white' : 'bg-gray-500 text-white' ?>">
                <?= $a['status'] === 'settled' ? 'SOLD' : 'UNSOLD' ?>
            </span>
        </div>
        <div class="p-3">
            <p class="font-semibold text-sm truncate"><?= htmlspecialchars($a['item_name']) ?></p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                <?= $a['status'] === 'settled'
                    ? 'Sold for $' . number_format((float) $a['current_bid'], 2) . ' to @' . htmlspecialchars($a['bidder_username'])
                    : 'No sale' ?>
            </p>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-countdown]').forEach((el) => {
            CollectHub.startCountdown(el, el.dataset.endsAt, el.dataset.serverNow);
        });
    });
</script>
