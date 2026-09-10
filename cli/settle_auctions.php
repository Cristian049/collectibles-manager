<?php

/**
 * Close any auctions whose time is up. Safe to run repeatedly.
 * Wire to cron / Task Scheduler for exact-time closing:
 *
 *   * * * * *  php /path/to/collectibles-manager/cli/settle_auctions.php
 *
 * (The web app also settles opportunistically on every auction page view, so
 *  this is only needed if you want auctions to close without anyone visiting.)
 */

require __DIR__ . '/../vendor/autoload.php';

(Dotenv\Dotenv::createImmutable(__DIR__ . '/..'))->safeLoad();
date_default_timezone_set($_ENV['APP_TZ'] ?? 'Europe/Bucharest');

$closed = (new App\Services\AuctionService())->settleDue();
echo date('c') . "  settled {$closed} auction(s)\n";
