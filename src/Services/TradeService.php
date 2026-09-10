<?php

namespace App\Services;

use App\Repositories\CollectibleRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\TradeRepository;

/**
 * Orchestrates trade side effects that span several tables:
 * ownership transfer, cancelling competing offers, and notifications.
 */
class TradeService
{
    private TradeRepository        $trades;
    private CollectibleRepository  $items;
    private NotificationRepository $notify;

    public function __construct()
    {
        $this->trades = new TradeRepository();
        $this->items  = new CollectibleRepository();
        $this->notify = new NotificationRepository();
    }

    public function notifyNewOffer(int $tradeId): void
    {
        $t = $this->trades->findByIdWithDetails($tradeId);
        if (!$t) {
            return;
        }
        $verb = $t['type'] === 'trade' ? 'a trade offer' : 'a purchase offer';
        $this->notify->push(
            (int) $t['seller_id'],
            'trade_offer',
            "You received {$verb}",
            "@{$t['buyer_username']} wants \"{$t['collectible_name']}\""
                . ($t['price'] ? ' for $' . number_format((float) $t['price'], 2) : ''),
            '/marketplace/trades'
        );
    }

    public function accept(int $tradeId): void
    {
        $t = $this->trades->findByIdWithDetails($tradeId);
        if (!$t || $t['status'] !== 'pending') {
            return;
        }
        $this->trades->updateStatus($tradeId, 'accepted');
        $this->declineCompeting($tradeId, (int) $t['collectible_id']);

        $this->notify->push(
            (int) $t['buyer_id'],
            'trade_accepted',
            'Your offer was accepted',
            "@{$t['seller_username']} accepted your offer on \"{$t['collectible_name']}\"",
            '/marketplace/trades'
        );
    }

    public function decline(int $tradeId): void
    {
        $t = $this->trades->findByIdWithDetails($tradeId);
        if (!$t) {
            return;
        }
        $this->trades->updateStatus($tradeId, 'declined');
        $this->notify->push(
            (int) $t['buyer_id'],
            'trade_declined',
            'Your offer was declined',
            "@{$t['seller_username']} declined your offer on \"{$t['collectible_name']}\"",
            '/marketplace/trades'
        );
    }

    public function cancel(int $tradeId): void
    {
        $t = $this->trades->findByIdWithDetails($tradeId);
        if (!$t) {
            return;
        }
        $this->trades->updateStatus($tradeId, 'cancelled');
    }

    /**
     * Finalise an accepted trade: move the items to their new owners, clear
     * listings, kill competing offers and tell both parties.
     */
    public function complete(int $tradeId): void
    {
        $t = $this->trades->findByIdWithDetails($tradeId);
        if (!$t || !in_array($t['status'], ['accepted', 'pending'], true)) {
            return;
        }

        $buyerId  = (int) $t['buyer_id'];
        $sellerId = (int) $t['seller_id'];

        // primary item always goes to the buyer
        $this->items->transferOwnership((int) $t['collectible_id'], $buyerId);
        $this->declineCompeting($tradeId, (int) $t['collectible_id']);

        // item-for-item leg (if any): requested -> buyer, offered -> seller
        $legs = $this->trades->itemsForTrades([$tradeId])[$tradeId] ?? [];
        foreach (($legs['requested'] ?? []) as $it) {
            $this->items->transferOwnership((int) $it['id'], $buyerId);
            $this->declineCompeting($tradeId, (int) $it['id']);
        }
        foreach (($legs['offered'] ?? []) as $it) {
            $this->items->transferOwnership((int) $it['id'], $sellerId);
            $this->declineCompeting($tradeId, (int) $it['id']);
        }

        $this->trades->updateStatus($tradeId, 'completed');

        $this->notify->push($buyerId, 'trade_completed', 'Trade completed',
            "\"{$t['collectible_name']}\" is now in your collection", '/collectibles/' . $t['collectible_id']);
        $this->notify->push($sellerId, 'trade_completed', 'Trade completed',
            "You handed over \"{$t['collectible_name']}\" to @{$t['buyer_username']}", '/marketplace/trades');
    }

    /** Decline every other pending offer that touches the same item. */
    private function declineCompeting(int $keepTradeId, int $collectibleId): void
    {
        foreach ($this->trades->otherPendingForCollectible($collectibleId, $keepTradeId) as $other) {
            $this->trades->updateStatus((int) $other['id'], 'declined');
            $this->notify->push(
                (int) $other['buyer_id'],
                'trade_declined',
                'Your offer was declined',
                'The item is no longer available.',
                '/marketplace/trades'
            );
        }
    }
}
