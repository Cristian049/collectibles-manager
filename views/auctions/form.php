<?php
$img = $item['images'][0]['url'] ?? '/assets/img/placeholder.png';
?>
<div class="max-w-xl mx-auto">
    <h1 class="text-2xl font-bold mb-6"><i class="fa-solid fa-gavel text-amber-500 mr-2"></i>Start an auction</h1>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8">
        <div class="flex items-center gap-4 mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
            <img src="<?= htmlspecialchars($img) ?>" alt="" class="w-20 h-20 object-cover rounded-xl border dark:border-gray-600">
            <div>
                <p class="font-bold text-lg"><?= htmlspecialchars($item['name']) ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    <?= htmlspecialchars($item['category_name']) ?> · <?= htmlspecialchars($item['condition']) ?>
                    <?= $item['estimated_value'] ? ' · est. $' . number_format((float) $item['estimated_value'], 2) : '' ?>
                </p>
            </div>
        </div>

        <form action="/auctions" method="POST" class="space-y-5">
            <input type="hidden" name="collectible_id" value="<?= (int) $item['id'] ?>">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Starting price ($) <span class="text-red-500">*</span></label>
                    <input type="number" name="start_price" step="0.01" min="0.01" required
                        value="<?= $item['estimated_value'] ? round((float) $item['estimated_value'] * 0.6, 2) : '' ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Reserve price ($) <span class="text-gray-400 dark:text-gray-500 font-normal">optional</span></label>
                    <input type="number" name="reserve_price" step="0.01" min="0"
                        placeholder="no reserve"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Duration</label>
                <select name="duration" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <?php foreach ($durations as $d): ?>
                    <option value="<?= htmlspecialchars($d) ?>" <?= $d === '3 days' ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-400 mt-1">Late bids extend the clock (anti-snipe). Pick “5 minutes” to demo a full cycle.</p>
            </div>

            <div class="bg-amber-50 dark:bg-amber-500/10 text-amber-800 dark:text-amber-300 text-xs rounded-lg px-4 py-3">
                While the auction is live this item is removed from fixed-price / trade listings. If it sells, ownership transfers automatically to the winner.
            </div>

            <div class="flex gap-3">
                <button type="submit" class="px-8 py-2.5 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 transition">
                    <i class="fa-solid fa-gavel mr-1"></i> Launch auction
                </button>
                <a href="/collectibles/<?= (int) $item['id'] ?>" class="px-6 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 transition">Cancel</a>
            </div>
        </form>
    </div>
</div>
