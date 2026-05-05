<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\CollectibleRepository;
use App\Repositories\TradeRepository;

class MarketplaceController extends Controller
{
    private CollectibleRepository $collectibles;
    private TradeRepository       $trades;

    public function __construct()
    {
        $this->collectibles = new CollectibleRepository();
        $this->trades       = new TradeRepository();
    }

    public function index(array $params): void
    {
        $forSale = $this->collectibles->forSale(24);
        $this->render('marketplace/index', compact('forSale'));
    }

    public function apiIndex(array $params): void
    {
        $this->json($this->collectibles->forSale(24));
    }

    public function getOffer(array $params): void
    {
        $this->requireAuth();
        $item = $this->collectibles->findByIdWithDetails((int) $params['id']);
        if (!$item || (!$item['is_for_sale'] && !$item['is_for_trade'])) {
            Session::flash('error', 'This item is not listed.'); $this->redirect('/marketplace');
        }
        if ($item['user_id'] === Session::user()['id']) {
            Session::flash('error', 'You cannot offer on your own item.'); $this->redirect('/marketplace');
        }
        $this->render('marketplace/offer', compact('item'));
    }

    public function postOffer(array $params): void
    {
        $this->requireAuth();
        $item = $this->collectibles->findByIdWithDetails((int) $params['id']);
        if (!$item) { Session::flash('error', 'Item not found.'); $this->redirect('/marketplace'); }

        $this->trades->create([
            'buyer_id'       => Session::user()['id'],
            'seller_id'      => $item['user_id'],
            'collectible_id' => $item['id'],
            'type'           => $_POST['type'],
            'price'          => $_POST['price'] ?? null,
            'message'        => $_POST['message'] ?? null,
        ]);

        Session::flash('success', 'Offer sent! The seller will review it.');
        $this->redirect('/marketplace');
    }

    public function myTrades(array $params): void
    {
        $this->requireAuth();
        $trades = $this->trades->findForUser(Session::user()['id']);
        $this->render('marketplace/trades', compact('trades'));
    }

    public function respond(array $params): void
    {
        $this->requireAuth();
        $trade = $this->trades->findById((int) $params['id']);
        if (!$trade || $trade['seller_id'] !== Session::user()['id']) {
            Session::flash('error', 'Not allowed.'); $this->redirect('/marketplace/trades');
        }

        $map = ['accept' => 'accepted', 'decline' => 'declined', 'complete' => 'completed', 'cancel' => 'cancelled'];
        $action = $_POST['action'] ?? '';
        if (!isset($map[$action])) { Session::flash('error', 'Invalid action.'); $this->redirect('/marketplace/trades'); }

        $this->trades->updateStatus($trade['id'], $map[$action]);
        Session::flash('success', 'Trade ' . $map[$action] . '.');
        $this->redirect('/marketplace/trades');
    }
}
