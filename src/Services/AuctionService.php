<?php

namespace App\Services;

use App\Repositories\AuctionRepository;
use App\Repositories\CollectibleRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\TradeRepository;
use App\Repositories\UserRepository;

/**
 * Closes auctions whose time is up. Called opportunistically on every auction
 * page view and also runnable from cron (php cli/settle_auctions.php).
 */
class AuctionService
{
    private AuctionRepository      $auctions;
    private CollectibleRepository  $items;
    private TradeRepository        $trades;
    private NotificationRepository $notify;
    private UserRepository         $users;

    public function __construct()
    {
        $this->auctions = new AuctionRepository();
        $this->items    = new CollectibleRepository();
        $this->trades   = new TradeRepository();
        $this->notify   = new NotificationRepository();
        $this->users    = new UserRepository();
    }

    /** @return int number of auctions closed this pass */
    public function settleDue(): int
    {
        $due = $this->auctions->dueForSettlement();
        $n   = 0;

        foreach ($due as $a) {
            $id       = (int) $a['id'];
            $sellerId = (int) $a['seller_id'];
            $itemId   = (int) $a['collectible_id'];
            $item     = $this->items->findById($itemId);
            $itemName = $item['name'] ?? 'your item';

            $hasBidder   = $a['current_bidder_id'] !== null;
            $reserveMet  = $a['reserve_price'] === null
                || (float) $a['current_bid'] >= (float) $a['reserve_price'];

            if ($hasBidder && $reserveMet) {
                $winnerId = (int) $a['current_bidder_id'];
                $price    = (float) $a['current_bid'];

                $this->auctions->markSettled($id, $winnerId);
                $this->items->transferOwnership($itemId, $winnerId);
                $this->trades->createCompleted([
                    'buyer_id'       => $winnerId,
                    'seller_id'      => $sellerId,
                    'collectible_id' => $itemId,
                    'type'           => 'sale',
                    'price'          => $price,
                    'message'        => 'Won at auction #' . $id,
                ]);

                $this->notify->push($winnerId, 'auction_won', 'You won an auction! 🎉',
                    "\"{$itemName}\" is yours for $" . number_format($price, 2),
                    '/collectibles/' . $itemId);
                $this->notify->push($sellerId, 'auction_sold', 'Your auction sold',
                    "\"{$itemName}\" sold to @" . $this->username($winnerId) . ' for $' . number_format($price, 2),
                    '/marketplace/trades');
            } else {
                $this->auctions->markEnded($id);
                $reason = $hasBidder ? 'the reserve price was not met' : 'there were no bids';
                $this->notify->push($sellerId, 'auction_ended', 'Your auction ended',
                    "\"{$itemName}\" did not sell — {$reason}.", '/auctions/' . $id);
            }
            $n++;
        }

        return $n;
    }

    private function username(int $userId): string
    {
        return $this->users->findById($userId)['username'] ?? 'someone';
    }
}
