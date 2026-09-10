<?php
$serverNow = date('Y-m-d\TH:i:s');
$images    = $auction['item_images'] ?: [];
$first     = $images[0]['url'] ?? '/assets/img/placeholder.png';
$isSeller  = $session && (int) $session['id'] === (int) $auction['seller_id'];
$isLive    = $auction['status'] === 'live';
$curBid    = $auction['current_bid'] !== null ? (float) $auction['current_bid'] : null;
?>

<nav class="text-sm text-gray-500 dark:text-gray-400 mb-5">
    <a href="/auctions" class="hover:text-amber-600">Auctions</a>
    <span class="mx-2">/</span>
    <span class="text-gray-800 dark:text-gray-200"><?= htmlspecialchars($auction['item_name']) ?></span>
</nav>

<div class="grid lg:grid-cols-2 gap-8">
    <!-- Image -->
    <div>
        <div class="rounded-2xl overflow-hidden shadow-lg bg-gray-100 dark:bg-gray-800 h-96">
            <img src="<?= htmlspecialchars($first) ?>" alt="<?= htmlspecialchars($auction['item_name']) ?>" class="w-full h-full object-contain">
        </div>
        <?php if (count($images) > 1): ?>
        <div class="flex gap-2 mt-3">
            <?php foreach ($images as $im): ?>
            <img src="<?= htmlspecialchars($im['url']) ?>" alt="" class="w-16 h-14 object-cover rounded-lg border-2 border-transparent">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bidding panel -->
    <div>
        <h1 class="text-3xl font-extrabold mb-1"><?= htmlspecialchars($auction['item_name']) ?></h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
            <i class="fa-solid fa-<?= htmlspecialchars($auction['category_icon'] ?? 'tag') ?> mr-1 text-amber-500"></i><?= htmlspecialchars($auction['category_name'] ?? '—') ?>
            · condition <strong><?= htmlspecialchars($auction['item_condition']) ?></strong>
            · sold by @<?= htmlspecialchars($auction['seller_username']) ?>
        </p>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-6">
            <div class="flex items-end justify-between mb-4">
                <div>
                    <p class="text-xs text-gray-400 uppercase tracking-wide"><?= $curBid !== null ? 'Current bid' : 'Starting price' ?></p>
                    <p class="text-4xl font-extrabold text-green-600 dark:text-green-400" id="a-current">
                        $<?= number_format($curBid ?? (float) $auction['start_price'], 2) ?><?= $curBid === null ? ' <span class="text-base text-gray-400 font-normal">(start)</span>' : '' ?>
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        <span id="a-bidcount"><?= (int) $auction['bid_count'] ?></span> bids ·
                        leader <span id="a-leader"><?= $auction['bidder_username'] ? '@' . htmlspecialchars($auction['bidder_username']) : '—' ?></span>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Time left</p>
                    <p class="text-2xl font-bold font-mono" id="auction-countdown"
                       data-ends-at="<?= str_replace(' ', 'T', $auction['ends_at']) ?>" data-server-now="<?= $serverNow ?>">…</p>
                    <?php if ($auction['reserve_price'] !== null): ?>
                    <p id="a-reserve" class="text-xs font-semibold <?= ($curBid !== null && $curBid >= (float) $auction['reserve_price']) ? 'text-green-600 dark:text-green-400' : 'text-amber-600 dark:text-amber-400' ?>">
                        <?= ($curBid !== null && $curBid >= (float) $auction['reserve_price']) ? 'Reserve met' : 'Reserve not met' ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <div id="a-yourstatus" hidden></div>

            <div id="bid-box">
                <?php if (!$session): ?>
                    <a href="/auth/login" class="block text-center py-2.5 bg-amber-400 text-gray-900 rounded-lg text-sm font-semibold hover:bg-amber-300">Log in to bid</a>
                <?php elseif ($isSeller): ?>
                    <p class="text-center text-sm text-gray-500 dark:text-gray-400 py-2">This is your auction.</p>
                <?php elseif (!$isLive): ?>
                    <p class="text-center text-sm font-semibold py-3">
                        <?= $auction['status'] === 'settled'
                            ? 'Auction won by @' . htmlspecialchars($auction['bidder_username'] ?? '—')
                            : 'Auction ended — no sale' ?>
                    </p>
                <?php else: ?>
                    <form id="bid-form" class="flex gap-2">
                        <div class="relative flex-1">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">$</span>
                            <input type="number" name="amount" step="0.01" min="<?= $auction['min_next_bid'] ?>" required
                                   placeholder="min $<?= number_format((float) $auction['min_next_bid'], 2) ?>"
                                   class="w-full pl-7 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        </div>
                        <button type="submit" class="px-6 py-2.5 bg-amber-400 text-gray-900 rounded-lg text-sm font-bold hover:bg-amber-300 whitespace-nowrap">
                            <i class="fa-solid fa-gavel mr-1"></i> Place bid
                        </button>
                    </form>
                    <p class="text-xs text-gray-400 mt-2">Next minimum bid: <span id="a-min">$<?= number_format((float) $auction['min_next_bid'], 2) ?></span>. A bid in the last <?= (int) $auction['anti_snipe_seconds'] ?>s extends the auction.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bid history -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-6 mt-4">
            <h3 class="font-bold text-sm mb-3">Bid history</h3>
            <table class="w-full text-sm">
                <tbody id="a-history">
                    <?php if (empty($auction['bids'])): ?>
                    <tr><td colspan="3" class="py-3 text-center text-gray-400 text-sm">No bids yet — be the first.</td></tr>
                    <?php else: foreach ($auction['bids'] as $b): ?>
                    <tr class="border-b border-gray-100 dark:border-gray-700 last:border-0">
                        <td class="py-1.5 pr-3">@<?= htmlspecialchars($b['bidder_username']) ?></td>
                        <td class="py-1.5 text-right font-semibold">$<?= number_format((float) $b['amount'], 2) ?></td>
                        <td class="py-1.5 pl-3 text-right text-gray-400 text-xs"><?= htmlspecialchars(date('M j, H:i', strtotime($b['created_at']))) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <a href="/collectibles/<?= $auction['collectible_id'] ?>" class="inline-block mt-4 text-sm text-amber-600 dark:text-amber-400 hover:underline">
            View full item details →
        </a>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        CollectHub.auction.init(<?= (int) $auction['id'] ?>, {
            userId:   <?= $session ? (int) $session['id'] : 'null' ?>,
            username: <?= json_encode($session['username'] ?? null) ?>,
        });
    });
</script>
