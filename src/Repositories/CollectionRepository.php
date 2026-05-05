<?php

namespace App\Repositories;

class CollectionRepository extends BaseRepository
{
    protected string $table = 'collections';

    private function baseSelect(): string
    {
        return "SELECT col.*,
                    u.username AS owner_username, u.avatar AS owner_avatar,
                    COUNT(DISTINCT c.id) AS item_count
                FROM collections col
                LEFT JOIN users u ON col.user_id = u.id
                LEFT JOIN collectibles c ON c.collection_id = col.id";
    }

    public function findByIdWithItems(int $id): ?array
    {
        $collection = $this->queryOne(
            $this->baseSelect() . " WHERE col.id = ? GROUP BY col.id, u.id",
            [$id]
        );
        if (!$collection) return null;

        $collection['items'] = $this->query(
            "SELECT c.*, cat.name AS category_name, cat.icon AS category_icon
             FROM collectibles c LEFT JOIN categories cat ON c.category_id = cat.id
             WHERE c.collection_id = ? ORDER BY c.created_at DESC",
            [$id]
        );
        foreach ($collection['items'] as &$item) {
            $item['images'] = json_decode($item['images'] ?? '[]', true);
        }
        return $collection;
    }

    public function findPublic(int $limit = 0): array
    {
        $sql = $this->baseSelect() . " WHERE col.is_public = 1 GROUP BY col.id, u.id ORDER BY col.created_at DESC";
        if ($limit > 0) $sql .= " LIMIT {$limit}";
        return $this->query($sql);
    }

    public function findByUser(int $userId): array
    {
        return $this->query(
            $this->baseSelect() . " WHERE col.user_id = ? GROUP BY col.id, u.id ORDER BY col.created_at DESC",
            [$userId]
        );
    }

    public function create(array $data, int $userId): int
    {
        return $this->insertAndGetId(
            "INSERT INTO collections (user_id, name, description, is_public, cover_image, cover_image_public_id, created_at, updated_at)
             VALUES (?,?,?,?,?,?,NOW(),NOW())",
            [
                $userId,
                $data['name'],
                $data['description'] ?? null,
                isset($data['is_public']) ? 1 : 0,
                $data['cover_image'] ?? null,
                $data['cover_image_public_id'] ?? null,
            ]
        );
    }

    public function update(int $id, array $data): bool
    {
        return $this->execute(
            "UPDATE collections SET name=?, description=?, is_public=?, cover_image=?, cover_image_public_id=?, updated_at=NOW() WHERE id=?",
            [
                $data['name'],
                $data['description'] ?? null,
                isset($data['is_public']) ? 1 : 0,
                $data['cover_image'] ?? null,
                $data['cover_image_public_id'] ?? null,
                $id,
            ]
        );
    }
}
