<div class="max-w-xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Make an Offer</h1>
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8">
        <div class="flex items-center gap-4 mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
            <?php $img = $item['images'][0]['url'] ?? '/assets/img/placeholder.png'; ?>
            <img src="<?= htmlspecialchars($img) ?>" class="w-20 h-20 object-cover rounded-xl border dark:border-gray-600">
            <div>
                <p class="font-bold text-lg"><?= htmlspecialchars($item['name']) ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400">Sold by @<?= htmlspecialchars($item['owner_username']) ?></p>
                <?php if ($item['asking_price']): ?>
                <p class="text-green-600 dark:text-green-400 font-bold">Asking: $<?= number_format($item['asking_price'], 2) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <form action="/marketplace/<?= $item['id'] ?>/offer" method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold mb-1.5">Offer Type</label>
                <div class="grid grid-cols-2 gap-3">
                    <?php if ($item['is_for_sale']): ?>
                    <label class="flex items-center gap-2 p-3 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:border-amber-400 has-[:checked]:border-amber-400 has-[:checked]:bg-amber-50 dark:has-[:checked]:bg-amber-500/10">
                        <input type="radio" name="type" value="sale" required class="accent-amber-500"> Purchase
                    </label>
                    <?php endif; ?>
                    <?php if ($item['is_for_trade']): ?>
                    <label class="flex items-center gap-2 p-3 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:border-blue-400 has-[:checked]:border-blue-400 has-[:checked]:bg-blue-50 dark:has-[:checked]:bg-blue-500/10">
                        <input type="radio" name="type" value="trade" required class="accent-blue-500"> Trade
                    </label>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Your Offer Price ($) <span class="text-gray-400 dark:text-gray-500 font-normal">optional</span></label>
                <input type="number" name="price" min="0" step="0.01"
                    class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400"
                    placeholder="Leave blank to negotiate">
            </div>

            <?php if ($item['is_for_trade'] && !empty($myItems)): ?>
            <div id="trade-items-block" class="hidden">
                <label class="block text-sm font-semibold mb-1.5">Items you're offering in the trade</label>
                <div class="max-h-56 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($myItems as $mine): $mi = $mine['images'][0]['url'] ?? '/assets/img/placeholder.png'; ?>
                    <label class="flex items-center gap-3 px-3 py-2 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50 has-[:checked]:bg-blue-50 dark:has-[:checked]:bg-blue-500/10">
                        <input type="checkbox" name="offered_items[]" value="<?= (int) $mine['id'] ?>" class="accent-blue-500">
                        <img src="<?= htmlspecialchars($mi) ?>" alt="" class="w-9 h-9 object-cover rounded border dark:border-gray-600">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium truncate"><?= htmlspecialchars($mine['name']) ?></span>
                            <span class="block text-xs text-gray-400"><?= htmlspecialchars($mine['category_name'] ?? '') ?><?= $mine['estimated_value'] ? ' · est. $' . number_format((float) $mine['estimated_value'], 0) : '' ?></span>
                        </span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <p class="text-xs text-gray-400 mt-1">Tick one or more of your own items to put on the table.</p>
            </div>
            <?php endif; ?>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Message <span class="text-gray-400 dark:text-gray-500 font-normal">optional</span></label>
                <textarea name="message" rows="4"
                    class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 resize-none"
                    placeholder="Introduce yourself, describe a trade item, or make your case…"></textarea>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="flex-1 py-2.5 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition">
                    <i class="fa-solid fa-paper-plane mr-2"></i>Send Offer
                </button>
                <a href="/collectibles/<?= $item['id'] ?>" class="flex-1 py-2.5 border border-gray-300 dark:border-gray-600 text-center rounded-lg text-sm font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 transition">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
    // Reveal the "items you're offering" picker only for trade-type offers
    (function () {
        const block = document.getElementById('trade-items-block');
        if (!block) return;
        document.querySelectorAll('input[name="type"]').forEach((r) => {
            r.addEventListener('change', () => {
                block.classList.toggle('hidden', r.value !== 'trade' || !r.checked);
            });
        });
    })();
</script>
