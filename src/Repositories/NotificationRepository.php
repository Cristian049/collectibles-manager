<?php

namespace App\Repositories;

class NotificationRepository extends BaseRepository
{
    protected string $table = 'notifications';

    public function push(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): int
    {
        return $this->insertAndGetId(
            "INSERT INTO notifications (user_id, type, title, body, link, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())",
            [$userId, $type, $title, $body, $link]
        );
    }

    public function forUser(int $userId, int $limit = 15): array
    {
        return $this->query(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}",
            [$userId]
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->queryOne(
            "SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        )['c'];
    }

    public function markRead(int $userId, int $id): void
    {
        $this->execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$id, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->execute("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0", [$userId]);
    }
}
