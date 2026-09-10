<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\AuctionRepository;
use App\Repositories\CollectibleRepository;
use App\Repositories\NotificationRepository;
use App\Services\AuctionService;

class AuctionController extends Controller
{
    private AuctionRepository      $auctions;
    private CollectibleRepository  $items;
    private NotificationRepository $notify;
    private AuctionService         $settler;

    /** duration label => seconds */
    private const DURATIONS = [
        '5 minutes' => 300,
        '1 hour'    => 3600,
        '12 hours'  => 43200,
        '1 day'     => 86400,
        '3 days'    => 259200,
        '7 days'    => 604800,
    ];

    public function __construct()
    {
        $this->auctions = new AuctionRepository();
        $this->items    = new CollectibleRepository();
        $this->notify   = new NotificationRepository();
        $this->settler  = new AuctionService();
    }

    public function index(array $params): void
    {
        $this->settler->settleDue();

        $live  = $this->auctions->findLive();
        $ended = $this->auctions->findRecentlyEnded(8);
        $this->render('auctions/index', compact('live', 'ended'));
    }

    public function show(array $params): void
    {
        $this->settler->settleDue();

        $auction = $this->auctions->findByIdWithDetails((int) $params['id']);
        if (!$auction) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $this->render('auctions/show', compact('auction'));
    }

    public function getNew(array $params): void
    {
        $this->requireAuth();
        $itemId = (int) ($_GET['item'] ?? 0);
        $item   = $itemId ? $this->items->findByIdWithDetails($itemId) : null;

        if (!$item || (int) $item['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Pick one of your own items to auction.');
            $this->redirect('/collectibles?user_id=' . Session::user()['id']);
        }
        if ($this->auctions->liveForCollectible($itemId)) {
            Session::flash('error', 'That item is already in a live auction.');
            $this->redirect('/auctions');
        }

        $durations = array_keys(self::DURATIONS);
        $this->render('auctions/form', compact('item', 'durations'));
    }

    public function store(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];
        $itemId = (int) ($_POST['collectible_id'] ?? 0);
        $item   = $this->items->findById($itemId);

        if (!$item || (int) $item['user_id'] !== $userId) {
            Session::flash('error', 'That is not your item.');
            $this->redirect('/auctions');
        }
        if ($this->auctions->liveForCollectible($itemId)) {
            Session::flash('error', 'That item is already in a live auction.');
            $this->redirect('/auctions');
        }

        $start   = max(0.01, (float) ($_POST['start_price'] ?? 0));
        $reserve = ($_POST['reserve_price'] ?? '') !== '' ? (float) $_POST['reserve_price'] : null;
        if ($reserve !== null && $reserve < $start) {
            $reserve = $start;
        }

        $label   = $_POST['duration'] ?? '3 days';
        $seconds = self::DURATIONS[$label] ?? 259200;
        $endsAt  = date('Y-m-d H:i:s', time() + $seconds);
        $snipe   = $seconds <= 3600 ? 30 : 60;

        $id = $this->auctions->create($itemId, $userId, $start, $reserve, $endsAt, $snipe);

        // an item in auction is not also a fixed-price / trade listing
        $this->items->update($itemId, [
            'category_id'    => $item['category_id'],
            'collection_id'  => $item['collection_id'],
            'name'           => $item['name'],
            'description'    => $item['description'],
            'condition'      => $item['condition'],
            'year'           => $item['year'],
            'manufacturer'   => $item['manufacturer'],
            'purchase_price' => $item['purchase_price'],
            'estimated_value' => $item['estimated_value'],
            'asking_price'   => $item['asking_price'],
            'images'         => json_decode($item['images'] ?? '[]', true),
            'tags'           => json_decode($item['tags'] ?? '[]', true),
        ]);

        Session::flash('success', 'Auction is live!');
        $this->redirect('/auctions/' . $id);
    }

    public function bid(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];
        $amount = round((float) ($_POST['amount'] ?? 0), 2);

        if ($amount <= 0) {
            $this->json(['error' => 'Enter a bid amount.'], 422);
        }

        $result = $this->auctions->placeBid((int) $params['id'], $userId, $amount);
        if (isset($result['error'])) {
            $this->json(['error' => $result['error']], 422);
        }

        $a    = $result['auction'];
        $name = $a['item_name'];

        if ($result['previous_bidder_id'] && $result['previous_bidder_id'] !== $userId) {
            $this->notify->push(
                (int) $result['previous_bidder_id'],
                'auction_outbid',
                'You have been outbid',
                "Someone bid $" . number_format((float) $a['current_bid'], 2) . " on \"{$name}\"",
                '/auctions/' . $a['id']
            );
        }
        $this->notify->push(
            (int) $a['seller_id'],
            'auction_bid',
            'New bid on your auction',
            "\"{$name}\" is now at $" . number_format((float) $a['current_bid'], 2),
            '/auctions/' . $a['id']
        );

        $this->json([
            'ok'       => true,
            'extended' => $result['extended'],
            'auction'  => $this->publicView($a),
        ]);
    }

    public function apiShow(array $params): void
    {
        $this->settler->settleDue();
        $auction = $this->auctions->findByIdWithDetails((int) $params['id']);
        if (!$auction) {
            $this->json(['error' => 'Not found'], 404);
        }
        $this->json($this->publicView($auction));
    }

    private function publicView(array $a): array
    {
        return [
            'id'              => (int) $a['id'],
            'status'          => $a['status'],
            'current_bid'     => $a['current_bid'] !== null ? (float) $a['current_bid'] : null,
            'start_price'     => (float) $a['start_price'],
            'min_next_bid'    => (float) $a['min_next_bid'],
            'bid_count'       => (int) $a['bid_count'],
            'bidder_username' => $a['bidder_username'],
            'current_bidder_id' => $a['current_bidder_id'] !== null ? (int) $a['current_bidder_id'] : null,
            // both on the same server clock — JS uses the delta, so the timezone cancels out
            'ends_at'         => str_replace(' ', 'T', $a['ends_at']),
            'server_now'      => date('Y-m-d\TH:i:s'),
            'reserve_met'     => $a['reserve_price'] === null || ($a['current_bid'] !== null && (float) $a['current_bid'] >= (float) $a['reserve_price']),
            'has_reserve'     => $a['reserve_price'] !== null,
            'bids'            => array_map(fn ($b) => [
                'bidder'    => $b['bidder_username'],
                'amount'    => (float) $b['amount'],
                'created_at' => $b['created_at'],
            ], $a['bids'] ?? []),
        ];
    }
}
