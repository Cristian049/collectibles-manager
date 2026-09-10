<h1 class="text-2xl font-bold mb-6"><i class="fa-solid fa-right-left text-amber-500 mr-2"></i>My Trades</h1>

<?php if (empty($trades)): ?>
<div class="text-center py-16 text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-800 rounded-xl shadow">
    <i class="fa-solid fa-right-left text-5xl mb-4 block opacity-30"></i>
    <p>No trades yet. <a href="/marketplace" class="text-amber-600 hover:underline">Browse the marketplace!</a></p>
</div>
<?php else: ?>
<div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
            <tr>
                <th class="text-left px-4 py-3 font-semibold">Item</th>
                <th class="text-left px-4 py-3 font-semibold">Type</th>
                <th class="text-left px-4 py-3 font-semibold">With</th>
                <th class="text-left px-4 py-3 font-semibold">Price</th>
                <th class="text-left px-4 py-3 font-semibold">Status</th>
                <th class="text-left px-4 py-3 font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($trades as $trade):
                $isSeller = $trade['seller_id'] == $session['id'];
                $statusColors = ['pending'=>'yellow','accepted'=>'green','declined'=>'red','completed'=>'blue','cancelled'=>'gray'];
                $color = $statusColors[$trade['status']] ?? 'gray';
                $img = $trade['collectible_images'][0]['url'] ?? '/assets/img/placeholder.png';
            ?>
            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        <img src="<?= htmlspecialchars($img) ?>" class="w-10 h-10 object-cover rounded-lg border dark:border-gray-600">
                        <span class="font-medium truncate max-w-[150px]"><?= htmlspecialchars($trade['collectible_name']) ?></span>
                    </div>
                </td>
                <td class="px-4 py-3"><span class="capitalize"><?= $trade['type'] ?></span></td>
                <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                    <?= $isSeller ? '@' . htmlspecialchars($trade['buyer_username']) : '@' . htmlspecialchars($trade['seller_username']) ?>
                    <span class="text-xs text-gray-400 dark:text-gray-500 block"><?= $isSeller ? 'buyer' : 'seller' ?></span>
                </td>
                <td class="px-4 py-3 font-semibold"><?= $trade['price'] ? '$' . number_format($trade['price'], 2) : '—' ?></td>
                <td class="px-4 py-3">
                    <span class="px-2 py-1 rounded-full text-xs font-semibold bg-<?= $color ?>-100 text-<?= $color ?>-800">
                        <?= ucfirst($trade['status']) ?>
                    </span>
                </td>
                <td class="px-4 py-3">
                    <?php if ($isSeller && $trade['status'] === 'pending'): ?>
                    <div class="flex gap-2">
                        <form action="/marketplace/trades/<?= $trade['id'] ?>/respond" method="POST">
                            <input type="hidden" name="action" value="accept">
                            <button class="px-3 py-1 bg-green-600 text-white text-xs rounded-lg hover:bg-green-700">Accept</button>
                        </form>
                        <form action="/marketplace/trades/<?= $trade['id'] ?>/respond" method="POST">
                            <input type="hidden" name="action" value="decline">
                            <button class="px-3 py-1 bg-red-500 text-white text-xs rounded-lg hover:bg-red-600">Decline</button>
                        </form>
                    </div>
                    <?php elseif ($isSeller && $trade['status'] === 'accepted'): ?>
                    <form action="/marketplace/trades/<?= $trade['id'] ?>/respond" method="POST">
                        <input type="hidden" name="action" value="complete">
                        <button class="px-3 py-1 bg-blue-600 text-white text-xs rounded-lg hover:bg-blue-700">Mark Complete</button>
                    </form>
                    <?php else: ?>
                    <span class="text-gray-400 text-xs">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
            $legs = $itemsByTrade[$trade['id']] ?? [];
            if ($trade['message'] || !empty($legs['offered'])): ?>
            <tr class="bg-gray-50 dark:bg-gray-700/40">
                <td colspan="6" class="px-4 pb-3 space-y-1">
                    <?php if (!empty($legs['offered'])): ?>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        <i class="fa-solid fa-right-left mr-1"></i><?= $isSeller ? '@' . htmlspecialchars($trade['buyer_username']) . ' offers:' : 'You offered:' ?>
                        <?php foreach ($legs['offered'] as $oi): ?>
                        <span class="inline-flex items-center gap-1 ml-1 px-2 py-0.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded">
                            <?= htmlspecialchars($oi['name']) ?>
                        </span>
                        <?php endforeach; ?>
                        <span class="mx-1">for</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded font-medium"><?= htmlspecialchars($trade['collectible_name']) ?></span>
                    </p>
                    <?php endif; ?>
                    <?php if ($trade['message']): ?>
                    <p class="text-xs text-gray-500 dark:text-gray-400 italic"><i class="fa-solid fa-comment mr-1"></i>"<?= htmlspecialchars($trade['message']) ?>"</p>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
