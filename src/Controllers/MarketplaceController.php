<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\CollectibleRepository;
use App\Repositories\TradeRepository;
use App\Services\TradeService;

class MarketplaceController extends Controller
{
    private CollectibleRepository $collectibles;
    private TradeRepository       $trades;
    private TradeService          $tradeService;

    public function __construct()
    {
        $this->collectibles = new CollectibleRepository();
        $this->trades       = new TradeRepository();
        $this->tradeService = new TradeService();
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
            Session::flash('error', 'This item is not listed.');
            $this->redirect('/marketplace');
        }
        if ($item['user_id'] === Session::user()['id']) {
            Session::flash('error', 'You cannot offer on your own item.');
            $this->redirect('/marketplace');
        }

        // the offerer's own items — offered as part of a trade
        $myItems = $this->collectibles->search(['user_id' => Session::user()['id']], 1, 100)['rows'];

        $this->render('marketplace/offer', compact('item', 'myItems'));
    }

    public function postOffer(array $params): void
    {
        $this->requireAuth();
        $buyerId = Session::user()['id'];
        $item    = $this->collectibles->findByIdWithDetails((int) $params['id']);

        if (!$item) {
            Session::flash('error', 'Item not found.');
            $this->redirect('/marketplace');
        }
        if ($item['user_id'] === $buyerId) {
            Session::flash('error', 'You cannot offer on your own item.');
            $this->redirect('/marketplace');
        }

        $type = $_POST['type'] === 'trade' ? 'trade' : 'sale';

        $tradeId = $this->trades->create([
            'buyer_id'       => $buyerId,
            'seller_id'      => $item['user_id'],
            'collectible_id' => $item['id'],
            'type'           => $type,
            'price'          => $_POST['price'] ?? null,
            'message'        => $_POST['message'] ?? null,
        ]);

        if ($type === 'trade') {
            // items the offerer puts on the table, validated as theirs
            $offered = array_filter(array_map('intval', (array) ($_POST['offered_items'] ?? [])));
            $offered = array_values(array_filter(
                $offered,
                fn ($id) => $this->collectibles->ownedBy($buyerId, $id)
            ));
            $this->trades->addItems($tradeId, $offered, [$item['id']]);
        }

        $this->tradeService->notifyNewOffer($tradeId);

        Session::flash('success', 'Offer sent! The seller will review it.');
        $this->redirect('/marketplace/trades');
    }

    public function myTrades(array $params): void
    {
        $this->requireAuth();
        $trades = $this->trades->findForUser(Session::user()['id']);

        $ids       = array_map(fn ($t) => (int) $t['id'], $trades);
        $itemsByTrade = $this->trades->itemsForTrades($ids);

        $this->render('marketplace/trades', compact('trades', 'itemsByTrade'));
    }

    public function respond(array $params): void
    {
        $this->requireAuth();
        $trade = $this->trades->findById((int) $params['id']);
        if (!$trade || $trade['seller_id'] !== Session::user()['id']) {
            Session::flash('error', 'Not allowed.');
            $this->redirect('/marketplace/trades');
        }

        switch ($_POST['action'] ?? '') {
            case 'accept':
                $this->tradeService->accept($trade['id']);
                Session::flash('success', 'Offer accepted — mark it complete once the swap is done.');
                break;
            case 'decline':
                $this->tradeService->decline($trade['id']);
                Session::flash('success', 'Offer declined.');
                break;
            case 'complete':
                $this->tradeService->complete($trade['id']);
                Session::flash('success', 'Trade completed — ownership transferred.');
                break;
            case 'cancel':
                $this->tradeService->cancel($trade['id']);
                Session::flash('success', 'Trade cancelled.');
                break;
            default:
                Session::flash('error', 'Invalid action.');
        }
        $this->redirect('/marketplace/trades');
    }
}
