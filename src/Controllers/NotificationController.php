<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\NotificationRepository;

class NotificationController extends Controller
{
    private NotificationRepository $repo;

    public function __construct()
    {
        $this->repo = new NotificationRepository();
    }

    public function apiList(array $params): void
    {
        if (!Session::isLoggedIn()) {
            $this->json(['items' => [], 'unread' => 0]);
        }
        $userId = Session::user()['id'];
        $this->json([
            'unread' => $this->repo->unreadCount($userId),
            'items'  => array_map(fn ($n) => [
                'id'         => (int) $n['id'],
                'type'       => $n['type'],
                'title'      => $n['title'],
                'body'       => $n['body'],
                'link'       => $n['link'],
                'is_read'    => (bool) $n['is_read'],
                'created_at' => $n['created_at'],
            ], $this->repo->forUser($userId)),
        ]);
    }

    public function markRead(array $params): void
    {
        $this->requireAuth();
        $this->repo->markRead(Session::user()['id'], (int) $params['id']);
        $this->json(['ok' => true]);
    }

    public function markAllRead(array $params): void
    {
        $this->requireAuth();
        $this->repo->markAllRead(Session::user()['id']);
        $this->json(['ok' => true]);
    }
}
