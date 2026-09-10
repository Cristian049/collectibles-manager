<?php

/**
 * Demo data seeder for CollectHub — populates users, collections, collectibles,
 * trades and wishlists so the app looks alive during a presentation.
 *
 *   php database/seed.php           # insert demo data (skips if already seeded)
 *   php database/seed.php --fresh   # remove previous demo data, then re-insert
 *
 * All demo accounts use the password:  demo1234
 * Demo users are identified by the "@collecthub.demo" email domain; --fresh only
 * ever touches those rows, so real data you created by hand is left alone.
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

(Dotenv\Dotenv::createImmutable(__DIR__ . '/..'))->safeLoad();
date_default_timezone_set($_ENV['APP_TZ'] ?? 'Europe/Bucharest');

$pdo   = Database::getInstance();
$fresh = in_array('--fresh', $argv, true);

const DEMO_DOMAIN = '@collecthub.demo';
const DEMO_PASS   = 'demo1234';

/* ─────────────────────────── helpers ─────────────────────────── */

$hash = password_hash(DEMO_PASS, PASSWORD_BCRYPT, ['cost' => 12]);

/**
 * JSON image array of {url, public_id}. Uses loremflickr, which returns a real
 * Flickr photo matching the keywords for the item's category — so the pictures
 * actually depict the kind of item. `lock` makes each one deterministic.
 */
function images(string $seed, int $count): string
{
    static $keywords = [
        'sw'  => 'starwars,toy',
        'w'   => 'wristwatch',
        'co'  => 'coin,ancient',
        'st'  => 'postage,stamp',
        't'   => 'trading,card',
        'c'   => 'comic,book',
        'v'   => 'vinyl,record',
        'g'   => 'videogame,cartridge',
        'f'   => 'actionfigure,toy',
        'a'   => 'art,print',
    ];
    $prefix = explode('-', $seed)[0];
    $tags   = $keywords[$prefix] ?? 'collectible';
    $lock   = crc32($seed);

    $out = [];
    for ($i = 1; $i <= $count; $i++) {
        $out[] = [
            'url'       => "https://loremflickr.com/900/675/{$tags}?lock=" . ($lock + $i),
            'public_id' => "demo/{$seed}-{$i}",
        ];
    }
    return json_encode($out);
}

/** "N days ago" as a MySQL DATETIME string. */
function daysAgo(int $days): string
{
    return (new DateTime("-{$days} days"))->format('Y-m-d H:i:s');
}

/* ─────────────────────────── wipe (‑‑fresh) ─────────────────────────── */

if ($fresh) {
    $n = $pdo->prepare('DELETE FROM users WHERE email LIKE ?');
    $n->execute(['%' . DEMO_DOMAIN]);
    echo "Removed {$n->rowCount()} previous demo user(s) (cascaded to their data).\n";
}

/* Already seeded? */
$exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email LIKE ?');
$exists->execute(['%' . DEMO_DOMAIN]);
if ((int) $exists->fetchColumn() > 0) {
    echo "Demo data already present. Run with --fresh to rebuild it.\n";
    exit;
}

$pdo->beginTransaction();

/* ─────────────────────────── users ─────────────────────────── */

$users = [
    ['username' => 'james_carter',    'bio' => 'Sci-fi memorabilia and vintage timepieces. 15 years in the hobby.'],
    ['username' => 'emily_hughes',     'bio' => 'Trading cards & Bronze Age comics. Always looking for a fair trade.'],
    ['username' => 'daniel_brooks',  'bio' => 'Numismatist and philatelist. Roman coins are my weakness.'],
    ['username' => 'sophie_turner',    'bio' => 'First-pressing jazz vinyl and limited-run prints.'],
    ['username' => 'michael_reed',   'bio' => 'Retro gaming preservationist. Sealed carts and 80s figures.'],
];

$userId = [];
$insUser = $pdo->prepare(
    'INSERT INTO users (username, email, password, avatar, bio, role, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, "user", ?, ?)'
);
foreach ($users as $i => $u) {
    $created = daysAgo(120 - $i * 10);
    $insUser->execute([
        $u['username'],
        $u['username'] . DEMO_DOMAIN,
        $hash,
        "https://i.pravatar.cc/200?img=" . (($i * 7 + 3) % 70 + 1),
        $u['bio'],
        $created,
        $created,
    ]);
    $userId[$u['username']] = (int) $pdo->lastInsertId();
}
echo "Inserted " . count($userId) . " users.\n";

/* ─────────────────────────── collections ─────────────────────────── */

$collections = [
    'sw'      => ['owner' => 'james_carter',   'name' => 'Vintage Star Wars',            'desc' => 'Kenner-era figures and ships, 1977–1985.',            'public' => 1, 'cover' => 'col-starwars', 'days' => 95],
    'watch'   => ['owner' => 'james_carter',   'name' => 'Luxury & Tool Watches',        'desc' => 'Divers, chronographs and a few dress pieces.',        'public' => 1, 'cover' => 'col-watches',  'days' => 80],
    'poke'    => ['owner' => 'emily_hughes',    'name' => 'WOTC Pokémon — Base Set',       'desc' => 'Unlimited and 1st edition Base Set holos.',           'public' => 1, 'cover' => 'col-pokemon',  'days' => 88],
    'marvel'  => ['owner' => 'emily_hughes',    'name' => 'Bronze Age Marvel',            'desc' => 'Key issues and first appearances, 1970–1985.',        'public' => 1, 'cover' => 'col-marvel',   'days' => 70],
    'coins'   => ['owner' => 'daniel_brooks', 'name' => 'Roman & Byzantine Coins',      'desc' => 'Denarii, sestertii and solidi.',                     'public' => 1, 'cover' => 'col-coins',    'days' => 100],
    'stamps'  => ['owner' => 'daniel_brooks', 'name' => 'European Stamps 1900–1950',    'desc' => 'Mint and used, with a few error prints.',             'public' => 0, 'cover' => 'col-stamps',   'days' => 60],
    'jazz'    => ['owner' => 'sophie_turner',   'name' => 'First Pressings — Jazz',        'desc' => 'Blue Note and Impulse! originals.',                   'public' => 1, 'cover' => 'col-vinyl',    'days' => 65],
    'prints'  => ['owner' => 'sophie_turner',   'name' => 'Limited Edition Prints',       'desc' => 'Signed and numbered screen prints.',                  'public' => 1, 'cover' => 'col-art',      'days' => 40],
    'nes'     => ['owner' => 'michael_reed',  'name' => 'Sealed NES Library',           'desc' => 'Factory-sealed and complete-in-box NES titles.',      'public' => 1, 'cover' => 'col-nes',      'days' => 50],
    'figures' => ['owner' => 'michael_reed',  'name' => '80s Action Figures',           'desc' => 'MOTU, G.I. Joe and Transformers.',                    'public' => 1, 'cover' => 'col-figures',  'days' => 30],
];

$collId = [];
$insColl = $pdo->prepare(
    'INSERT INTO collections (user_id, name, description, is_public, cover_image, cover_image_public_id, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($collections as $key => $c) {
    $created  = daysAgo($c['days']);
    $coverKw  = str_replace('col-', '', $c['cover']);   // e.g. "starwars", "watches"
    $insColl->execute([
        $userId[$c['owner']],
        $c['name'],
        $c['desc'],
        $c['public'],
        "https://loremflickr.com/1200/500/{$coverKw}?lock=" . crc32($c['cover']),
        "demo/{$c['cover']}",
        $created,
        $created,
    ]);
    $collId[$key] = (int) $pdo->lastInsertId();
}
echo "Inserted " . count($collId) . " collections.\n";

/* ─────────────────────────── collectibles ─────────────────────────── */
/* category ids: 1 Action Figures, 2 Trading Cards, 3 Comics, 4 Stamps, 5 Coins,
   6 Vinyl Records, 7 Video Games, 8 Sports, 9 Toys & Models, 10 Art, 11 Watches, 12 Other */

$C = [
    // owner, collection key|null, category_id, name, year, manufacturer, condition,
    // purchase, estimate, for_sale, asking, for_trade, tags[], img_seed, img_count, days_ago
    ['james_carter', 'sw', 1, 'Kenner Boba Fett (Complete)', 1979, 'Kenner', 'Very Good', 90, 240, 0, null, 1, ['star wars','kenner','vintage'], 'sw-fett', 3, 84],
    ['james_carter', 'sw', 9, 'Millennium Falcon Playset', 1979, 'Kenner', 'Good', 180, 420, 1, 480, 0, ['star wars','ship','playset'], 'sw-falcon', 3, 78],
    ['james_carter', 'sw', 1, 'Darth Vader (First 12)', 1978, 'Kenner', 'Excellent', 60, 150, 0, null, 0, ['star wars','kenner'], 'sw-vader', 2, 63],
    ['james_carter', 'sw', 1, 'Luke Skywalker — Farmboy', 1978, 'Kenner', 'Good', 45, 95, 0, null, 1, ['star wars','kenner'], 'sw-luke', 2, 41],
    ['james_carter', 'watch', 11, 'Seiko SKX007 Diver', 2015, 'Seiko', 'Excellent', 180, 300, 1, 340, 0, ['diver','automatic','200m'], 'w-skx', 3, 55],
    ['james_carter', 'watch', 11, 'Casio F-91W', 2020, 'Casio', 'Mint', 12, 15, 0, null, 0, ['quartz','classic'], 'w-f91', 1, 52],
    ['james_carter', 'watch', 11, 'Vostok Amphibia 710', 2018, 'Vostok', 'Very Good', 55, 80, 0, null, 1, ['diver','russian','automatic'], 'w-vostok', 2, 33],
    ['james_carter', null, 3, 'The Amazing Spider-Man #300', 1988, 'Marvel', 'Very Good', 220, 650, 1, 720, 0, ['venom','key issue','copper age'], 'c-asm300', 3, 26],

    ['emily_hughes', 'poke', 2, 'Charizard — Base Set 4/102', 1999, 'Wizards of the Coast', 'Good', 150, 450, 1, 520, 0, ['pokemon','holo','base set'], 't-char', 3, 76],
    ['emily_hughes', 'poke', 2, 'Blastoise — Base Set 2/102', 1999, 'Wizards of the Coast', 'Very Good', 120, 260, 0, null, 1, ['pokemon','holo','base set'], 't-blast', 2, 70],
    ['emily_hughes', 'poke', 2, 'Venusaur — Base Set 15/102', 1999, 'Wizards of the Coast', 'Good', 80, 150, 0, null, 1, ['pokemon','holo'], 't-venu', 2, 58],
    ['emily_hughes', 'poke', 2, 'Pikachu — Base Set 58/102', 1999, 'Wizards of the Coast', 'Excellent', 15, 40, 1, 55, 0, ['pokemon','common'], 't-pika', 1, 44],
    ['emily_hughes', 'marvel', 3, 'Giant-Size X-Men #1', 1975, 'Marvel', 'Fair', 400, 1100, 0, null, 0, ['x-men','bronze age','key issue'], 'c-gsxm', 3, 66],
    ['emily_hughes', 'marvel', 3, 'The Incredible Hulk #181', 1974, 'Marvel', 'Poor', 350, 900, 0, null, 1, ['wolverine','first appearance'], 'c-hulk181', 2, 49],
    ['emily_hughes', 'marvel', 3, 'Iron Fist #14', 1977, 'Marvel', 'Good', 60, 180, 1, 210, 0, ['first appearance','sabretooth'], 'c-ironfist', 2, 22],
    ['emily_hughes', null, 2, 'Michael Jordan — Fleer #57 RC', 1986, 'Fleer', 'Good', 300, 800, 0, null, 1, ['basketball','rookie','vintage'], 't-jordan', 2, 18],

    ['daniel_brooks', 'coins', 5, 'Denarius of Marcus Aurelius', 170, 'Roman Empire', 'Very Good', 70, 140, 1, 165, 0, ['roman','silver','ancient'], 'co-aurelius', 3, 92],
    ['daniel_brooks', 'coins', 5, 'Sestertius of Trajan', 105, 'Roman Empire', 'Good', 110, 230, 0, null, 1, ['roman','bronze','ancient'], 'co-trajan', 2, 84],
    ['daniel_brooks', 'coins', 5, 'Solidus of Justinian I', 540, 'Byzantine Empire', 'Excellent', 320, 620, 0, null, 0, ['byzantine','gold','ancient'], 'co-justinian', 3, 61],
    ['daniel_brooks', 'coins', 5, 'Austro-Hungarian 1 Ducat', 1915, 'Austria-Hungary', 'Mint', 240, 300, 1, 330, 0, ['gold','restrike'], 'co-ducat', 2, 37],
    ['daniel_brooks', 'stamps', 4, 'Romania — 1913 Silistra Set', 1913, 'Romania', 'Very Good', 90, 200, 0, null, 1, ['romania','set','pre-war'], 'st-silistra', 2, 55],
    ['daniel_brooks', 'stamps', 4, 'Germany — 1923 Inflation Block', 1923, 'Deutsche Reichspost', 'Good', 25, 60, 0, null, 0, ['germany','inflation'], 'st-infl', 2, 43],
    ['daniel_brooks', 'stamps', 4, 'France — 1849 Ceres 20c', 1849, 'France', 'Fair', 140, 260, 1, 300, 0, ['france','classic','imperf'], 'st-ceres', 1, 20],

    ['sophie_turner', 'jazz', 6, 'John Coltrane — Blue Train', 1957, 'Blue Note', 'Very Good', 120, 300, 1, 350, 0, ['jazz','blue note','first pressing'], 'v-coltrane', 3, 62],
    ['sophie_turner', 'jazz', 6, 'Miles Davis — Kind of Blue', 1959, 'Columbia', 'Good', 60, 140, 0, null, 1, ['jazz','columbia','6-eye'], 'v-miles', 2, 54],
    ['sophie_turner', 'jazz', 6, 'Charles Mingus — Mingus Ah Um', 1959, 'Columbia', 'Excellent', 45, 110, 0, null, 0, ['jazz','columbia'], 'v-mingus', 2, 39],
    ['sophie_turner', 'jazz', 6, 'The Beatles — Abbey Road', 1969, 'Apple', 'Good', 35, 90, 1, 110, 0, ['rock','apple','misaligned'], 'v-abbey', 2, 25],
    ['sophie_turner', 'prints', 10, 'Shepard Fairey — "Hope" (Signed)', 2008, 'Obey Giant', 'Mint', 400, 950, 0, null, 0, ['screen print','signed','numbered'], 'a-hope', 2, 33],
    ['sophie_turner', 'prints', 10, 'Kaws — "Companion" Open Edition', 2016, 'Kaws', 'Excellent', 250, 500, 1, 560, 0, ['print','vinyl figure adjacent'], 'a-kaws', 2, 15],

    ['michael_reed', 'nes', 7, 'The Legend of Zelda (Sealed)', 1987, 'Nintendo', 'Mint', 500, 1500, 0, null, 0, ['nes','sealed','gold cart'], 'g-zelda', 3, 47],
    ['michael_reed', 'nes', 7, 'Super Mario Bros. 3 (CIB)', 1990, 'Nintendo', 'Very Good', 60, 160, 1, 190, 0, ['nes','complete in box'], 'g-smb3', 3, 41],
    ['michael_reed', 'nes', 7, 'Metroid (Cart Only)', 1987, 'Nintendo', 'Good', 20, 45, 0, null, 1, ['nes','loose'], 'g-metroid', 1, 29],
    ['michael_reed', 'nes', 7, 'Mega Man 2 (CIB)', 1989, 'Capcom', 'Very Good', 90, 220, 1, 250, 0, ['nes','capcom','complete'], 'g-mm2', 2, 12],
    ['michael_reed', 'figures', 1, 'He-Man — MOTU (Carded)', 1982, 'Mattel', 'Good', 70, 180, 0, null, 1, ['motu','moc','vintage'], 'f-heman', 2, 44],
    ['michael_reed', 'figures', 1, 'Optimus Prime — G1 (Complete)', 1984, 'Hasbro', 'Very Good', 120, 320, 1, 370, 0, ['transformers','g1','complete'], 'f-optimus', 3, 27],
    ['michael_reed', 'figures', 1, 'Snake Eyes — G.I. Joe v2', 1985, 'Hasbro', 'Excellent', 40, 130, 0, null, 0, ['gi joe','v2'], 'f-snake', 2, 9],
];

$insItem = $pdo->prepare(
    'INSERT INTO collectibles
       (user_id, category_id, collection_id, name, description, `condition`, year, manufacturer,
        purchase_price, estimated_value, is_for_sale, asking_price, is_for_trade, images, tags, views, created_at, updated_at)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
);

$itemIds     = [];
$itemIdByName = [];
$forSaleIds  = [];   // [ownerUsername => [id, ...]] — used to build trades / wishlists
foreach ($C as $row) {
    [$owner, $collKey, $catId, $name, $year, $maker, $cond, $buy, $est,
     $forSale, $asking, $forTrade, $tags, $seed, $imgN, $days] = $row;

    $created = daysAgo($days);
    $desc = "{$name} — {$cond} condition"
          . ($year ? ", {$year}" : '')
          . ($maker ? ", produced by {$maker}." : '.')
          . " A solid piece for any serious " . strtolower($name) . " collector; stored carefully and photographed as received.";

    $insItem->execute([
        $userId[$owner],
        $catId,
        $collKey ? $collId[$collKey] : null,
        $name,
        $desc,
        $cond,
        $year ?: null,
        $maker ?: null,
        $buy ?: null,
        $est ?: null,
        $forSale,
        $asking ?: null,
        $forTrade,
        images($seed, $imgN),
        json_encode($tags),
        random_int(4, 260),
        $created,
        $created,
    ]);
    $id = (int) $pdo->lastInsertId();
    $itemIds[] = $id;
    $itemIdByName[$name] = ['id' => $id, 'owner' => $owner];
    if ($forSale) {
        $forSaleIds[$owner][] = $id;
    }
}
echo "Inserted " . count($itemIds) . " collectibles.\n";

/* ─────────────────────────── trades ─────────────────────────── */

$flatForSale = [];
foreach ($forSaleIds as $owner => $ids) {
    foreach ($ids as $id) {
        $flatForSale[] = ['owner' => $owner, 'id' => $id];
    }
}

$tradePlans = [
    ['buyer' => 'emily_hughes',    'seller' => 'james_carter',   'type' => 'sale',  'price' => 455, 'status' => 'pending',   'msg' => 'Would you take 455 shipped? Long-time collector, can send references.', 'days' => 4],
    ['buyer' => 'daniel_brooks', 'seller' => 'michael_reed',  'type' => 'sale',  'price' => 175, 'status' => 'accepted',  'msg' => 'Deal. Sending payment tonight.',                                        'days' => 9],
    ['buyer' => 'sophie_turner',   'seller' => 'emily_hughes',    'type' => 'trade', 'price' => null,'status' => 'pending',   'msg' => 'Open to trading a first-pressing Blue Train for the Iron Fist #14?',      'days' => 2],
    ['buyer' => 'michael_reed',  'seller' => 'sophie_turner',   'type' => 'sale',  'price' => 520, 'status' => 'declined',  'msg' => 'Can do 520 for the Hope print?',                                         'days' => 14],
    ['buyer' => 'james_carter',   'seller' => 'daniel_brooks', 'type' => 'sale',  'price' => 160, 'status' => 'completed', 'msg' => 'Great coin, thanks! Smooth transaction.',                                'days' => 21],
    ['buyer' => 'emily_hughes',    'seller' => 'michael_reed',  'type' => 'sale',  'price' => 240, 'status' => 'pending',   'msg' => 'Is the G1 Optimus complete with all accessories?',                        'days' => 1],
];

$insTrade = $pdo->prepare(
    'INSERT INTO trades (buyer_id, seller_id, collectible_id, type, price, message, status, created_at, updated_at)
     VALUES (?,?,?,?,?,?,?,?,?)'
);

$tradeCount = 0;
foreach ($tradePlans as $t) {
    // find a for-sale item that belongs to the seller
    $match = null;
    foreach ($flatForSale as $fs) {
        if ($fs['owner'] === $t['seller']) {
            $match = $fs['id'];
            break;
        }
    }
    if ($match === null) {
        continue;
    }
    // don't reuse the same item twice
    $flatForSale = array_values(array_filter($flatForSale, fn ($fs) => $fs['id'] !== $match));

    $created = daysAgo($t['days']);
    $insTrade->execute([
        $userId[$t['buyer']],
        $userId[$t['seller']],
        $match,
        $t['type'],
        $t['price'],
        $t['msg'],
        $t['status'],
        $created,
        $created,
    ]);
    $tradeCount++;
}
echo "Inserted {$tradeCount} trades.\n";

/* ─────────────────────────── wishlists ─────────────────────────── */

$insWish = $pdo->prepare(
    'INSERT IGNORE INTO wishlists (user_id, collectible_id, created_at) VALUES (?, ?, ?)'
);

// full list of every for-sale item, with its owner
$allForSale = [];
foreach ($forSaleIds as $ownerName => $ids) {
    foreach ($ids as $id) {
        $allForSale[] = ['owner' => $ownerName, 'id' => $id];
    }
}

$wishCount = 0;
foreach ($userId as $uname => $uid) {
    // each user wishlists up to 3 for-sale items owned by *other* users
    $picks = [];
    foreach ($allForSale as $fs) {
        if ($fs['owner'] !== $uname) {
            $picks[] = $fs['id'];
        }
    }
    shuffle($picks);
    foreach (array_slice($picks, 0, 3) as $cid) {
        $insWish->execute([$uid, $cid, daysAgo(random_int(1, 30))]);
        $wishCount += $insWish->rowCount();
    }
}
echo "Inserted {$wishCount} wishlist entries.\n";

/* ─────────────────────────── auctions ─────────────────────────── */

$now = new DateTime();
$in  = fn (string $mod) => (clone $now)->modify($mod)->format('Y-m-d H:i:s');
$ago = fn (string $mod) => (clone $now)->modify($mod)->format('Y-m-d H:i:s');

// item name, start, reserve|null, ends_at, [ [bidder, amount], ... ] (chronological)
$auctionPlans = [
    ['The Amazing Spider-Man #300',   400, 650, $in('+2 days'),   [['daniel_brooks', 430], ['sophie_turner', 470], ['michael_reed', 520]]],
    ['Seiko SKX007 Diver',            120, null, $in('+6 hours'),  [['emily_hughes', 140], ['daniel_brooks', 165]]],
    ['Charizard — Base Set 4/102',    250, 500, $in('+3 days'),    [['james_carter', 275], ['michael_reed', 330], ['sophie_turner', 400]]],
    ['Austro-Hungarian 1 Ducat',      200, null, $in('+30 minutes'), [['sophie_turner', 210]]],
    ['Iron Fist #14',                 60,  null, $in('+5 days'),    []],
    // one already finished — shows in "Recently ended"
    ['France — 1849 Ceres 20c',       120, 200, $ago('-2 days'),   [['emily_hughes', 150], ['james_carter', 240]]],
];

$insAuction = $pdo->prepare(
    "INSERT INTO auctions
        (collectible_id, seller_id, start_price, reserve_price, current_bid, current_bidder_id,
         bid_count, anti_snipe_seconds, ends_at, status, winner_id, created_at, updated_at)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())"
);
$insBid = $pdo->prepare(
    "INSERT INTO bids (auction_id, bidder_id, amount, created_at) VALUES (?,?,?,?)"
);

$auctionCount = 0;
foreach ($auctionPlans as [$itemName, $start, $reserve, $endsAt, $bidLadder]) {
    if (!isset($itemIdByName[$itemName])) {
        continue;
    }
    $item     = $itemIdByName[$itemName];
    $sellerId = $userId[$item['owner']];
    $ended    = strtotime($endsAt) <= time();

    $top       = end($bidLadder) ?: null;
    $curBid    = $top ? $top[1] : null;
    $curBidder = $top ? $userId[$top[0]] : null;

    $status   = 'live';
    $winnerId = null;
    if ($ended) {
        $reserveMet = $reserve === null || ($curBid !== null && $curBid >= $reserve);
        $status     = ($curBidder && $reserveMet) ? 'settled' : 'ended';
        $winnerId   = $status === 'settled' ? $curBidder : null;
    }

    $createdAt = (clone $now)->modify('-' . random_int(1, 6) . ' days')->format('Y-m-d H:i:s');
    $insAuction->execute([
        $item['id'], $sellerId, $start, $reserve, $curBid, $curBidder,
        count($bidLadder), 60, $endsAt, $status, $winnerId, $createdAt,
    ]);
    $auctionId = (int) $pdo->lastInsertId();

    $step = max(1, count($bidLadder));
    foreach ($bidLadder as $i => [$bidderName, $amount]) {
        $bidTime = (clone $now)->modify('-' . (($step - $i) * 3) . ' hours')->format('Y-m-d H:i:s');
        $insBid->execute([$auctionId, $userId[$bidderName], $amount, $bidTime]);
    }

    // a live-auction item isn't also a fixed-price / trade listing
    if ($status === 'live') {
        $pdo->prepare("UPDATE collectibles SET is_for_sale = 0, is_for_trade = 0, asking_price = NULL WHERE id = ?")
            ->execute([$item['id']]);
    }
    // a sold auction transfers ownership + leaves a completed trade
    if ($status === 'settled') {
        $pdo->prepare("UPDATE collectibles SET user_id = ?, is_for_sale = 0, is_for_trade = 0, asking_price = NULL WHERE id = ?")
            ->execute([$winnerId, $item['id']]);
        $insTrade->execute([
            $winnerId, $sellerId, $item['id'], 'sale', $curBid,
            'Won at auction #' . $auctionId, 'completed', $endsAt, $endsAt,
        ]);
    }
    $auctionCount++;
}
echo "Inserted {$auctionCount} auctions.\n";

$pdo->commit();

echo "\nDone. Log in with any of these accounts (password: " . DEMO_PASS . "):\n";
foreach ($users as $u) {
    echo "  " . $u['username'] . DEMO_DOMAIN . "\n";
}
