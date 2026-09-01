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
