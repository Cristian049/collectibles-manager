<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Database;
use App\Repositories\CollectibleRepository;
use App\Repositories\CollectionRepository;
use App\Helpers\CloudinaryHelper;
use App\Helpers\Validator;

class CollectibleController extends Controller
{
    private CollectibleRepository $repo;
    private CollectionRepository  $collections;

    public function __construct()
    {
        $this->repo        = new CollectibleRepository();
        $this->collections = new CollectionRepository();
    }

    private function categories(): array
    {
        return Database::getInstance()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    }

    // ── Pages ────────────────────────────────────────────────────────────────

    public function index(array $params): void
    {
        $filters = [
            'query'       => $_GET['q']         ?? '',
            'category_id' => $_GET['category']  ?? '',
            'condition'   => $_GET['condition']  ?? '',
            'for_sale'    => $_GET['for_sale']   ?? '',
            'for_trade'   => $_GET['for_trade']  ?? '',
            'min_price'   => $_GET['min_price']  ?? '',
            'max_price'   => $_GET['max_price']  ?? '',
        ];
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $limit  = 12;
        $result = $this->repo->search($filters, $page, $limit);

        $totalPages = (int) ceil($result['total'] / $limit);
        $categories = $this->categories();

        $this->render('collectibles/index', compact('result', 'filters', 'categories', 'page', 'limit', 'totalPages'));
    }

    public function show(array $params): void
    {
        $item = $this->repo->findByIdWithDetails((int) $params['id']);
        if (!$item) { http_response_code(404); $this->render('errors/404'); return; }

        $this->repo->incrementViews($item['id']);

        $inWishlist = false;
        if (Session::isLoggedIn()) {
            $db         = Database::getInstance();
            $stmt       = $db->prepare("SELECT id FROM wishlists WHERE user_id=? AND collectible_id=?");
            $stmt->execute([Session::user()['id'], $item['id']]);
            $inWishlist = (bool) $stmt->fetch();
        }

        $liveAuction = (new \App\Repositories\AuctionRepository())->liveForCollectible($item['id']);

        $this->render('collectibles/show', compact('item', 'inWishlist', 'liveAuction'));
    }

    public function getNew(array $params): void
    {
        $this->requireAuth();
        $categories  = $this->categories();
        $userCollections = $this->collections->findByUser(Session::user()['id']);
        $this->render('collectibles/form', ['title' => 'Add Collectible', 'item' => null, 'categories' => $categories, 'userCollections' => $userCollections]);
    }

    public function store(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];

        $v = (new Validator($_POST))
            ->required('name', 'Name')
            ->required('condition', 'Condition')
            ->required('category_id', 'Category');

        if (!$v->passes()) {
            Session::flash('error', $v->firstError());
            $this->redirect('/collectibles/new');
        }

        $images = $this->uploadImages();
        $tags   = $this->parseTags($_POST['tags'] ?? '');

        $id = $this->repo->create(array_merge($_POST, ['images' => $images, 'tags' => $tags]), $userId);
        Session::flash('success', 'Collectible added successfully!');
        $this->redirect("/collectibles/{$id}");
    }

    public function getEdit(array $params): void
    {
        $this->requireAuth();
        $item = $this->repo->findByIdWithDetails((int) $params['id']);
        if (!$item) { http_response_code(404); $this->render('errors/404'); return; }
        if ($item['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Permission denied.'); $this->redirect("/collectibles/{$item['id']}");
        }

        $categories      = $this->categories();
        $userCollections = $this->collections->findByUser(Session::user()['id']);
        $this->render('collectibles/form', ['title' => "Edit — {$item['name']}", 'item' => $item, 'categories' => $categories, 'userCollections' => $userCollections]);
    }

    public function update(array $params): void
    {
        $this->requireAuth();
        $item = $this->repo->findByIdWithDetails((int) $params['id']);
        if (!$item || $item['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Permission denied.'); $this->redirect('/dashboard');
        }

        // Delete selected existing images
        $existingImages = $item['images'];
        $toDelete = (array) ($_POST['delete_images'] ?? []);
        foreach ($toDelete as $publicId) {
            CloudinaryHelper::delete($publicId);
            $existingImages = array_filter($existingImages, fn($img) => $img['public_id'] !== $publicId);
        }

        $newImages = $this->uploadImages();
        $images    = array_values(array_merge($existingImages, $newImages));
        $tags      = $this->parseTags($_POST['tags'] ?? '');

        $this->repo->update($item['id'], array_merge($_POST, ['images' => $images, 'tags' => $tags]));
        Session::flash('success', 'Collectible updated!');
        $this->redirect("/collectibles/{$item['id']}");
    }

    public function delete(array $params): void
    {
        $this->requireAuth();
        $item = $this->repo->findByIdWithDetails((int) $params['id']);
        if (!$item || $item['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Permission denied.'); $this->redirect('/dashboard');
        }

        foreach ($item['images'] as $img) CloudinaryHelper::delete($img['public_id']);
        $this->repo->delete($item['id']);
        Session::flash('success', 'Collectible deleted.');
        $this->redirect('/dashboard');
    }

    public function toggleWishlist(array $params): void
    {
        $this->requireAuth();
        $userId = Session::user()['id'];
        $collId = (int) $params['id'];
        $db     = Database::getInstance();

        $stmt = $db->prepare("SELECT id FROM wishlists WHERE user_id=? AND collectible_id=?");
        $stmt->execute([$userId, $collId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare("DELETE FROM wishlists WHERE id=?")->execute([$existing['id']]);
            Session::flash('success', 'Removed from wishlist.');
        } else {
            $db->prepare("INSERT INTO wishlists (user_id, collectible_id, created_at) VALUES (?,?,NOW())")->execute([$userId, $collId]);
            Session::flash('success', 'Added to wishlist!');
        }
        $this->redirect("/collectibles/{$collId}");
    }

    // ── JSON API (consumed by Handlebars templates via fetch) ────────────────

    public function apiIndex(array $params): void
    {
        $filters = [
            'query'       => $_GET['q']        ?? '',
            'category_id' => $_GET['category'] ?? '',
            'for_sale'    => $_GET['for_sale'] ?? '',
        ];
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->repo->search($filters, $page, 12);
        $this->json(['data' => $result['rows'], 'total' => $result['total']]);
    }

    public function apiShow(array $params): void
    {
        $item = $this->repo->findByIdWithDetails((int) $params['id']);
        $item ? $this->json($item) : $this->json(['error' => 'Not found'], 404);
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function uploadImages(): array
    {
        $uploaded = [];
        foreach ($this->files('images') as $file) {
            // Validate file
            if (!is_uploaded_file($file['tmp_name'])) {
                Session::flash('error', 'Invalid file upload.');
                continue;
            }
            if ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
                Session::flash('error', 'File too large. Max 10MB.');
                continue;
            }
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                Session::flash('error', 'Invalid file type. Only JPEG, PNG, GIF, WebP allowed.');
                continue;
            }

            try {
                $uploaded[] = CloudinaryHelper::upload($file['tmp_name']);
            } catch (\Throwable $e) {
                error_log("Image upload failed: " . $e->getMessage());
                Session::flash('error', 'Failed to upload image: ' . $e->getMessage());
            }
        }
        return $uploaded;
    }

    private function parseTags(string $raw): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}
