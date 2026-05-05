<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Database;
use App\Repositories\CollectibleRepository;
use App\Repositories\CollectionRepository;
use App\Repositories\TradeRepository;
use App\Repositories\UserRepository;
use App\Helpers\CloudinaryHelper;

class DashboardController extends Controller
{
    private CollectibleRepository $collectibles;
    private CollectionRepository  $collections;
    private TradeRepository       $trades;
    private UserRepository        $users;

    public function __construct()
    {
        $this->collectibles = new CollectibleRepository();
        $this->collections  = new CollectionRepository();
        $this->trades       = new TradeRepository();
        $this->users        = new UserRepository();
    }

    public function index(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];

        $result         = $this->collectibles->search(['user_id' => $userId], 1, 6);
        $recentItems    = $result['rows'];
        $myCollections  = $this->collections->findByUser($userId);
        $myTrades       = $this->trades->findForUser($userId);
        $valueByCategory = $this->collectibles->valueByCategory($userId);

        $db = Database::getInstance();

        $totalCollectibles = (int) $db->prepare("SELECT COUNT(*) FROM collectibles WHERE user_id=?")->execute([$userId])
            ? $db->query("SELECT COUNT(*) FROM collectibles WHERE user_id={$userId}")->fetchColumn()
            : 0;

        // Cleaner count
        $stmt = $db->prepare("SELECT COUNT(*) FROM collectibles WHERE user_id=?");
        $stmt->execute([$userId]);
        $totalCollectibles = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(estimated_value),0) FROM collectibles WHERE user_id=?");
        $stmt->execute([$userId]);
        $totalValue = (float) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM collectibles WHERE user_id=? AND is_for_sale=1");
        $stmt->execute([$userId]);
        $forSaleCount = (int) $stmt->fetchColumn();

        $pendingTrades = $this->trades->countPending($userId);

        $stmt = $db->prepare("SELECT c.* FROM wishlists w JOIN collectibles c ON w.collectible_id=c.id WHERE w.user_id=? ORDER BY w.created_at DESC LIMIT 6");
        $stmt->execute([$userId]);
        $wishlist = $stmt->fetchAll();
        foreach ($wishlist as &$w) $w['images'] = json_decode($w['images'] ?? '[]', true);

        $stats = compact('totalCollectibles', 'totalValue', 'forSaleCount', 'pendingTrades');

        $this->render('dashboard/index', compact('recentItems', 'myCollections', 'myTrades', 'wishlist', 'stats', 'valueByCategory'));
    }

    public function profile(array $params): void
    {
        $this->requireAuth();
        $user = $this->users->findWithStats(Session::user()['id']);
        $this->render('dashboard/profile', compact('user'));
    }

    public function updateProfile(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];
        $user   = $this->users->findById($userId);

        $updateData = ['bio' => $_POST['bio'] ?? ''];

        $file = $this->file('avatar');
        if ($file) {
            if ($user['avatar_public_id']) CloudinaryHelper::delete($user['avatar_public_id']);
            $uploaded = CloudinaryHelper::upload($file['tmp_name'], 'collectibles-manager/avatars');
            $updateData['avatar']           = $uploaded['url'];
            $updateData['avatar_public_id'] = $uploaded['public_id'];
        }

        $this->users->update($userId, $updateData);

        // Refresh session
        $updated = $this->users->findById($userId);
        Session::set('user', [
            'id'       => $updated['id'],
            'username' => $updated['username'],
            'email'    => $updated['email'],
            'avatar'   => $updated['avatar'],
            'role'     => $updated['role'],
        ]);

        Session::flash('success', 'Profile updated!');
        $this->redirect('/dashboard/profile');
    }

    public function apiStats(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];
        $this->json([
            'valueByCategory' => $this->collectibles->valueByCategory($userId),
        ]);
    }
}
