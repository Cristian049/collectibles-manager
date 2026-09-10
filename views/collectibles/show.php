<?php
$firstImage = !empty($item['images']) ? $item['images'][0]['url'] : '/assets/img/placeholder.png';
$conditionColors = ['Mint'=>'green','Excellent'=>'blue','Very Good'=>'cyan','Good'=>'gray','Fair'=>'yellow','Poor'=>'red'];
$conditionColor = $conditionColors[$item['condition']] ?? 'gray';
?>

<nav class="text-sm text-gray-500 dark:text-gray-400 mb-5">
    <a href="/collectibles" class="hover:text-amber-600">Explore</a>
    <span class="mx-2">/</span>
    <a href="/collectibles?category=<?= $item['category_id'] ?>" class="hover:text-amber-600"><?= htmlspecialchars($item['category_name']) ?></a>
    <span class="mx-2">/</span>
    <span class="text-gray-800 dark:text-gray-200"><?= htmlspecialchars($item['name']) ?></span>
</nav>

<div class="grid lg:grid-cols-2 gap-8">
    <!-- Images -->
    <div>
        <?php if (count($item['images']) > 1): ?>
        <div class="relative rounded-2xl overflow-hidden shadow-lg bg-gray-100 dark:bg-gray-800 h-96" id="image-carousel">
            <?php foreach ($item['images'] as $i => $img): ?>
            <img src="<?= htmlspecialchars($img['url']) ?>" alt="Image <?= $i+1 ?>"
                 class="absolute inset-0 w-full h-full object-contain transition-opacity duration-300 <?= $i === 0 ? 'opacity-100' : 'opacity-0' ?>"
                 data-slide="<?= $i ?>">
            <?php endforeach; ?>
            <button onclick="CollectHub.prevSlide()" class="absolute left-3 top-1/2 -translate-y-1/2 bg-black/40 text-white rounded-full w-9 h-9 flex items-center justify-center hover:bg-black/60">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button onclick="CollectHub.nextSlide()" class="absolute right-3 top-1/2 -translate-y-1/2 bg-black/40 text-white rounded-full w-9 h-9 flex items-center justify-center hover:bg-black/60">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
        <div class="flex gap-2 mt-3">
            <?php foreach ($item['images'] as $i => $img): ?>
            <img src="<?= htmlspecialchars($img['url']) ?>" alt="Thumb"
                 onclick="CollectHub.goSlide(<?= $i ?>)"
                 class="w-16 h-14 object-cover rounded-lg cursor-pointer border-2 <?= $i === 0 ? 'border-amber-400' : 'border-transparent' ?> hover:border-amber-400 transition"
                 data-thumb="<?= $i ?>">
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="rounded-2xl overflow-hidden shadow-lg bg-gray-100 dark:bg-gray-800 h-96">
            <img src="<?= htmlspecialchars($firstImage) ?>" alt="<?= htmlspecialchars($item['name']) ?>"
                 class="w-full h-full object-contain">
        </div>
        <?php endif; ?>
    </div>

    <!-- Details -->
    <div>
        <h1 class="text-3xl font-extrabold mb-3"><?= htmlspecialchars($item['name']) ?></h1>
        <div class="flex flex-wrap gap-2 mb-5">
            <span class="px-3 py-1 rounded-full text-sm font-semibold bg-<?= $conditionColor ?>-100 text-<?= $conditionColor ?>-800">
                <?= $item['condition'] ?>
            </span>
            <?php if ($item['is_for_sale']): ?>
            <span class="px-3 py-1 rounded-full text-sm font-semibold bg-green-100 text-green-800">For Sale</span>
            <?php endif; ?>
            <?php if ($item['is_for_trade']): ?>
            <span class="px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">For Trade</span>
            <?php endif; ?>
        </div>

        <table class="w-full text-sm mb-5">
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                <tr><td class="py-2 text-gray-500 dark:text-gray-400 w-40">Category</td><td class="py-2 font-medium"><i class="fa-solid fa-<?= htmlspecialchars($item['category_icon']) ?> mr-1 text-amber-500"></i><?= htmlspecialchars($item['category_name']) ?></td></tr>
                <?php if ($item['manufacturer']): ?><tr><td class="py-2 text-gray-500 dark:text-gray-400">Manufacturer</td><td class="py-2 font-medium"><?= htmlspecialchars($item['manufacturer']) ?></td></tr><?php endif; ?>
                <?php if ($item['year']): ?><tr><td class="py-2 text-gray-500 dark:text-gray-400">Year</td><td class="py-2 font-medium"><?= $item['year'] ?></td></tr><?php endif; ?>
                <?php if ($item['collection_name']): ?><tr><td class="py-2 text-gray-500 dark:text-gray-400">Collection</td><td class="py-2 font-medium"><?= htmlspecialchars($item['collection_name']) ?></td></tr><?php endif; ?>
                <tr><td class="py-2 text-gray-500 dark:text-gray-400">Purchase Price</td><td class="py-2"><?= $item['purchase_price'] ? '$'.number_format($item['purchase_price'],2) : '<span class="text-gray-400">N/A</span>' ?></td></tr>
                <tr><td class="py-2 text-gray-500 dark:text-gray-400">Est. Value</td><td class="py-2 font-bold text-green-600 dark:text-green-400 text-lg"><?= $item['estimated_value'] ? '$'.number_format($item['estimated_value'],2) : 'N/A' ?></td></tr>
                <?php if ($item['is_for_sale'] && $item['asking_price']): ?><tr><td class="py-2 text-gray-500 dark:text-gray-400">Asking Price</td><td class="py-2 font-bold text-blue-600 dark:text-blue-400 text-lg">$<?= number_format($item['asking_price'],2) ?></td></tr><?php endif; ?>
                <tr><td class="py-2 text-gray-500 dark:text-gray-400">Owner</td><td class="py-2">@<?= htmlspecialchars($item['owner_username']) ?></td></tr>
                <tr><td class="py-2 text-gray-500 dark:text-gray-400">Views</td><td class="py-2"><i class="fa-solid fa-eye mr-1 text-gray-400"></i><?= $item['views'] ?></td></tr>
            </tbody>
        </table>

        <?php if ($item['tags']): ?>
        <div class="flex flex-wrap gap-2 mb-5">
            <?php foreach ($item['tags'] as $tag): ?>
            <a href="/collectibles?q=<?= urlencode($tag) ?>" class="px-3 py-1 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 rounded-full text-xs hover:bg-amber-100 hover:text-amber-800 transition">
                #<?= htmlspecialchars($tag) ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="flex flex-wrap gap-3">
            <?php if ($session): ?>
                <?php if ($session['id'] == $item['user_id']): ?>
                <a href="/collectibles/<?= $item['id'] ?>/edit" class="px-5 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:border-amber-400 hover:text-amber-600 transition">
                    <i class="fa-solid fa-pen mr-2"></i>Edit
                </a>
                <form action="/collectibles/<?= $item['id'] ?>/delete" method="POST" onsubmit="return confirm('Delete this collectible?')">
                    <button type="submit" class="px-5 py-2.5 border border-red-300 dark:border-red-700 text-red-600 dark:text-red-400 rounded-lg text-sm font-semibold hover:bg-red-50 dark:hover:bg-red-500/10 transition">
                        <i class="fa-solid fa-trash mr-2"></i>Delete
                    </button>
                </form>
                <button type="button" onclick="aiEstimateValue()"
                    id="aiValBtn"
                    class="px-5 py-2.5 border border-violet-300 dark:border-violet-700 text-violet-700 dark:text-violet-300 rounded-lg text-sm font-semibold hover:bg-violet-50 dark:hover:bg-violet-500/10 transition">
                    <i class="fa-solid fa-wand-magic-sparkles mr-2"></i><span id="aiValBtnText">AI Estimate Value</span>
                </button>
                <?php if (empty($liveAuction)): ?>
                <a href="/auctions/new?item=<?= $item['id'] ?>" class="px-5 py-2.5 border border-amber-400 text-amber-700 dark:text-amber-400 rounded-lg text-sm font-semibold hover:bg-amber-50 dark:hover:bg-amber-500/10 transition">
                    <i class="fa-solid fa-gavel mr-2"></i>Auction this item
                </a>
                <?php else: ?>
                <a href="/auctions/<?= $liveAuction['id'] ?>" class="px-5 py-2.5 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300 transition">
                    <i class="fa-solid fa-gavel mr-2"></i>View live auction
                </a>
                <?php endif; ?>
                <?php else: ?>
                    <?php if (!empty($liveAuction)): ?>
                    <a href="/auctions/<?= $liveAuction['id'] ?>" class="px-5 py-2.5 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300 transition">
                        <i class="fa-solid fa-gavel mr-2"></i>Bid in auction
                    </a>
                    <?php endif; ?>
                    <?php if ($item['is_for_sale'] || $item['is_for_trade']): ?>
                    <a href="/marketplace/<?= $item['id'] ?>/offer" class="px-5 py-2.5 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700 transition">
                        <i class="fa-solid fa-handshake mr-2"></i>Make Offer
                    </a>
                    <?php endif; ?>
                    <form action="/collectibles/<?= $item['id'] ?>/wishlist" method="POST">
                        <button type="submit" class="px-5 py-2.5 border <?= $inWishlist ? 'bg-amber-400 border-amber-400 text-gray-900' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-amber-400 hover:text-amber-600' ?> rounded-lg text-sm font-semibold transition">
                            <i class="fa-<?= $inWishlist ? 'solid' : 'regular' ?> fa-heart mr-2"></i>
                            <?= $inWishlist ? 'Wishlisted' : 'Add to Wishlist' ?>
                        </button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
            <a href="/auth/login" class="px-5 py-2.5 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300">Login to Interact</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($item['description']): ?>
<div class="mt-8 bg-white dark:bg-gray-800 rounded-xl shadow p-6">
    <h3 class="font-bold text-lg mb-3">Description</h3>
    <p class="text-gray-700 dark:text-gray-300 leading-relaxed"><?= nl2br(htmlspecialchars($item['description'])) ?></p>
</div>
<?php endif; ?>

<script>
    CollectHub.initCarousel(<?= count($item['images']) ?>);
</script>

<!-- AI Value Estimate Modal -->
<div id="aiValModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-lg flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles text-violet-600 dark:text-violet-400"></i>
                AI Value Estimate
            </h3>
            <button onclick="document.getElementById('aiValModal').classList.add('hidden')"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xl leading-none">&times;</button>
        </div>
        <div id="aiValContent" class="text-center py-4">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-violet-500 mb-2 block"></i>
            <p class="text-sm text-gray-500 dark:text-gray-400">Asking Gemini AI…</p>
        </div>
    </div>
</div>

<script>
async function aiEstimateValue() {
    const modal  = document.getElementById('aiValModal');
    const content = document.getElementById('aiValContent');
    const btn    = document.getElementById('aiValBtn');
    const btnText = document.getElementById('aiValBtnText');

    modal.classList.remove('hidden');
    content.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-2xl text-violet-500 mb-2 block"></i><p class="text-sm text-gray-500">Asking Gemini AI…</p>';
    btn.disabled = true;
    btnText.textContent = 'Estimating…';

    const payload = new URLSearchParams({
        name:           <?= json_encode($item['name']) ?>,
        category:       <?= json_encode($item['category_name']) ?>,
        condition:      <?= json_encode($item['condition']) ?>,
        year:           <?= json_encode((string)($item['year'] ?? '')) ?>,
        manufacturer:   <?= json_encode($item['manufacturer'] ?? '') ?>,
        tags:           <?= json_encode(implode(', ', $item['tags'] ?? [])) ?>,
        purchase_price: <?= json_encode((string)($item['purchase_price'] ?? '')) ?>,
        currency:       'USD',
    });

    const esc = (s) => { const d = document.createElement('div'); d.textContent = String(s ?? ''); return d.innerHTML; };

    try {
        const res  = await fetch('/api/ai/estimate-value', { method: 'POST', body: payload });
        const data = await res.json();
        if (data.error) throw new Error(data.error);

        const symbols = { USD: '$', EUR: '€', RON: 'lei ' };
        const sym = symbols[data.currency] || '$';
        const money = (n) => sym + parseFloat(n).toFixed(2);

        const confMap = {
            low:    ['Low confidence',    'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'],
            medium: ['Medium confidence', 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'],
            high:   ['High confidence',   'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'],
        };
        const [confLabel, confClass] = confMap[data.confidence] || confMap.low;

        const comps = (data.comparables || []).length ? `
            <div class="mt-4 text-left">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Comparables found</p>
                <ul class="text-xs text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-4">
                    ${data.comparables.map(c => `<li>${esc(c)}</li>`).join('')}
                </ul>
            </div>` : '';

        const sources = (data.sources || []).length ? `
            <div class="mt-3 text-left">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Sources</p>
                <div class="flex flex-wrap gap-1">
                    ${data.sources.slice(0, 6).map(s => `<a href="${esc(s.uri)}" target="_blank" rel="noopener noreferrer"
                        class="text-[11px] px-2 py-0.5 bg-gray-100 dark:bg-gray-700 rounded hover:text-amber-600 truncate max-w-[150px]">${esc(s.title)}</a>`).join('')}
                </div>
            </div>` : '';

        content.innerHTML = `
            <div class="text-center mb-3">
                <p class="text-4xl font-extrabold text-violet-700 dark:text-violet-400">${money(data.estimate)}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Estimated market value</p>
                <span class="inline-block mt-2 text-[11px] font-semibold px-2 py-0.5 rounded-full ${confClass}">${confLabel}</span>
            </div>
            <div class="flex justify-center text-sm text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-700/50 rounded-lg px-4 py-3 mb-3">
                <span>Range: <strong>${money(data.min)}</strong> – <strong>${money(data.max)}</strong></span>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 italic">${esc(data.reasoning || '')}</p>
            ${comps}
            ${sources}
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-3">AI estimates are for reference only and may not reflect actual market prices.</p>
        `;
    } catch (e) {
        content.innerHTML = `<p class="text-red-600 text-sm"><i class="fa-solid fa-triangle-exclamation mr-1"></i>${e.message || 'Request failed. Try again.'}</p>`;
    } finally {
        btn.disabled = false;
        btnText.textContent = 'AI Estimate Value';
    }
}

// Close modal on backdrop click
document.getElementById('aiValModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.add('hidden');
});
</script>
