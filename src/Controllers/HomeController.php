<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\CollectibleRepository;
use App\Repositories\CollectionRepository;
use App\Core\Database;

class HomeController extends Controller
{
    private CollectibleRepository $collectibles;
    private CollectionRepository  $collections;

    public function __construct()
    {
        $this->collectibles = new CollectibleRepository();
        $this->collections  = new CollectionRepository();
    }

    public function index(array $params): void
    {
        $db         = Database::getInstance();
        $categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
        $recent     = $this->collectibles->recent(8);
        $forSale    = $this->collectibles->forSale(4);
        $featured   = $this->collections->findPublic(4);

        $this->render('home', compact('categories', 'recent', 'forSale', 'featured'));
    }
}
