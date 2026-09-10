<?php

namespace App\Core;

class App
{
    private Router $router;

    public function __construct()
    {
        $this->router = new Router();
        Session::start();
        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        $r = $this->router;

        // Home
        $r->get('/', 'HomeController@index');

        // Auth
        $r->get('/auth/login', 'AuthController@getLogin');
        $r->post('/auth/login', 'AuthController@postLogin');
        $r->get('/auth/register', 'AuthController@getRegister');
        $r->post('/auth/register', 'AuthController@postRegister');
        $r->post('/auth/logout', 'AuthController@logout');

        // Collectibles (pages)
        $r->get('/collectibles', 'CollectibleController@index');
        $r->get('/collectibles/new', 'CollectibleController@getNew');
        $r->post('/collectibles', 'CollectibleController@store');
        $r->get('/collectibles/{id}', 'CollectibleController@show');
        $r->get('/collectibles/{id}/edit', 'CollectibleController@getEdit');
        $r->post('/collectibles/{id}/update', 'CollectibleController@update');
        $r->post('/collectibles/{id}/delete', 'CollectibleController@delete');
        $r->post('/collectibles/{id}/wishlist', 'CollectibleController@toggleWishlist');

        // Collectibles (JSON API — consumed by Handlebars JS)
        $r->get('/api/collectibles', 'CollectibleController@apiIndex');
        $r->get('/api/collectibles/{id}', 'CollectibleController@apiShow');

        // Collections (pages)
        $r->get('/collections', 'CollectionController@index');
        $r->get('/collections/new', 'CollectionController@getNew');
        $r->post('/collections', 'CollectionController@store');
        $r->get('/collections/{id}', 'CollectionController@show');
        $r->get('/collections/{id}/edit', 'CollectionController@getEdit');
        $r->post('/collections/{id}/update', 'CollectionController@update');
        $r->post('/collections/{id}/delete', 'CollectionController@delete');

        // Collections (JSON API)
        $r->get('/api/collections', 'CollectionController@apiIndex');

        // Marketplace
        $r->get('/marketplace', 'MarketplaceController@index');
        $r->get('/marketplace/{id}/offer', 'MarketplaceController@getOffer');
        $r->post('/marketplace/{id}/offer', 'MarketplaceController@postOffer');
        $r->get('/marketplace/trades', 'MarketplaceController@myTrades');
        $r->post('/marketplace/trades/{id}/respond', 'MarketplaceController@respond');
        $r->get('/api/marketplace', 'MarketplaceController@apiIndex');

        // Auctions
        $r->get('/auctions', 'AuctionController@index');
        $r->get('/auctions/new', 'AuctionController@getNew');
        $r->post('/auctions', 'AuctionController@store');
        $r->get('/auctions/{id}', 'AuctionController@show');
        $r->post('/auctions/{id}/bid', 'AuctionController@bid');
        $r->get('/api/auctions/{id}', 'AuctionController@apiShow');

        // Notifications
        $r->get('/api/notifications', 'NotificationController@apiList');
        $r->post('/notifications/read', 'NotificationController@markAllRead');
        $r->post('/notifications/{id}/read', 'NotificationController@markRead');

        // Dashboard
        $r->get('/dashboard', 'DashboardController@index');
        $r->get('/dashboard/profile', 'DashboardController@profile');
        $r->post('/dashboard/profile', 'DashboardController@updateProfile');
        $r->get('/api/dashboard/stats', 'DashboardController@apiStats');

        // AI (Gemini)
        $r->post('/api/ai/generate-description', 'AiController@generateDescription');
        $r->post('/api/ai/estimate-value', 'AiController@estimateValue');
    }

    public function run(): void
    {
        $this->router->dispatch();
    }
}
