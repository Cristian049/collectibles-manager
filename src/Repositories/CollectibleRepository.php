<?php

namespace App\Repositories;

class CollectibleRepository extends BaseRepository
{
    protected string $table = 'collectibles';

    private function baseSelect(): string
    {
        return "SELECT c.*,
                    cat.name AS category_name, cat.icon AS category_icon, cat.slug AS category_slug,
                    col.name AS collection_name,
                    u.username AS owner_username, u.avatar AS owner_avatar
                FROM collectibles c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN collections col ON c.collection_id = col.id
                LEFT JOIN users u ON c.user_id = u.id";
    }

    public function findByIdWithDetails(int $id): ?array
    {
        $row = $this->queryOne($this->baseSelect() . " WHERE c.id = ?", [$id]);
        if ($row) $row['images'] = json_decode($row['images'] ?? '[]', true);
        if ($row) $row['tags']   = json_decode($row['tags']   ?? '[]', true);
        return $row;
    }

    public function search(array $filters, int $page = 1, int $limit = 12): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['query'])) {
            $where[]  = "(c.name LIKE ? OR c.description LIKE ? OR c.manufacturer LIKE ?)";
            $term     = '%' . $filters['query'] . '%';
            $params   = array_merge($params, [$term, $term, $term]);
        }
        if (!empty($filters['category_id'])) {
            $where[]  = "c.category_id = ?";
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['condition'])) {
            $where[]  = "c.condition = ?";
            $params[] = $filters['condition'];
        }
        if (!empty($filters['for_sale'])) {
            $where[] = "c.is_for_sale = 1";
        }
        if (!empty($filters['for_trade'])) {
            $where[] = "c.is_for_trade = 1";
        }
        if (!empty($filters['user_id'])) {
            $where[]  = "c.user_id = ?";
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['min_price'])) {
            $where[]  = "c.estimated_value >= ?";
            $params[] = $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[]  = "c.estimated_value <= ?";
            $params[] = $filters['max_price'];
        }

        $whereClause = implode(' AND ', $where);
        $offset      = ($page - 1) * $limit;

        $total = (int) $this->db->prepare(
            "SELECT COUNT(*) FROM collectibles c WHERE {$whereClause}"
        )->execute($params) ? $this->queryOne(
            "SELECT COUNT(*) AS cnt FROM collectibles c WHERE {$whereClause}", $params
        )['cnt'] : 0;

        // Re-count properly
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM collectibles c WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $rows = $this->query(
            $this->baseSelect() . " WHERE {$whereClause} ORDER BY c.created_at DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );

        foreach ($rows as &$row) {
            $row['images'] = json_decode($row['images'] ?? '[]', true);
            $row['tags']   = json_decode($row['tags']   ?? '[]', true);
        }

        return ['rows' => $rows, 'total' => $total];
    }

    public function create(array $data, int $userId): int
    {
        return $this->insertAndGetId(
            "INSERT INTO collectibles
                (user_id, category_id, collection_id, name, description, `condition`, year, manufacturer,
                 purchase_price, estimated_value, is_for_sale, asking_price, is_for_trade, images, tags, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())",
            [
                $userId,
                $data['category_id'],
                $data['collection_id'] ?: null,
                $data['name'],
                $data['description'] ?? null,
                $data['condition'],
                $data['year'] ?: null,
                $data['manufacturer'] ?? null,
                $data['purchase_price'] ?: null,
                $data['estimated_value'] ?: null,
                isset($data['is_for_sale']) ? 1 : 0,
                $data['asking_price'] ?: null,
                isset($data['is_for_trade']) ? 1 : 0,
                json_encode($data['images'] ?? []),
                json_encode($data['tags'] ?? []),
            ]
        );
    }

    public function update(int $id, array $data): bool
    {
        return $this->execute(
            "UPDATE collectibles SET
                category_id=?, collection_id=?, name=?, description=?, `condition`=?, year=?,
                manufacturer=?, purchase_price=?, estimated_value=?, is_for_sale=?, asking_price=?,
                is_for_trade=?, images=?, tags=?, updated_at=NOW()
             WHERE id=?",
            [
                $data['category_id'],
                $data['collection_id'] ?: null,
                $data['name'],
                $data['description'] ?? null,
                $data['condition'],
                $data['year'] ?: null,
                $data['manufacturer'] ?? null,
                $data['purchase_price'] ?: null,
                $data['estimated_value'] ?: null,
                isset($data['is_for_sale']) ? 1 : 0,
                $data['asking_price'] ?: null,
                isset($data['is_for_trade']) ? 1 : 0,
                json_encode($data['images'] ?? []),
                json_encode($data['tags'] ?? []),
                $id,
            ]
        );
    }

    public function incrementViews(int $id): void
    {
        $this->execute("UPDATE collectibles SET views = views + 1 WHERE id = ?", [$id]);
    }

    /** Hand an item to a new owner and clear all of its marketplace listings. */
    public function transferOwnership(int $id, int $newOwnerId): void
    {
        $this->execute(
            "UPDATE collectibles
             SET user_id = ?, collection_id = NULL,
                 is_for_sale = 0, asking_price = NULL, is_for_trade = 0,
                 updated_at = NOW()
             WHERE id = ?",
            [$newOwnerId, $id]
        );
    }

    public function ownedBy(int $userId, int $id): bool
    {
        return (bool) $this->queryOne(
            "SELECT 1 AS x FROM collectibles WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
    }

    public function forSale(int $limit = 12): array
    {
        $rows = $this->query(
            $this->baseSelect() . " WHERE c.is_for_sale = 1 ORDER BY c.created_at DESC LIMIT ?",
            [$limit]
        );
        foreach ($rows as &$row) {
            $row['images'] = json_decode($row['images'] ?? '[]', true);
        }
        return $rows;
    }

    public function recent(int $limit = 8): array
    {
        $rows = $this->query(
            $this->baseSelect() . " ORDER BY c.created_at DESC LIMIT ?",
            [$limit]
        );
        foreach ($rows as &$row) {
            $row['images'] = json_decode($row['images'] ?? '[]', true);
        }
        return $rows;
    }

    public function valueByCategory(int $userId): array
    {
        return $this->query(
            "SELECT cat.name, COALESCE(SUM(c.estimated_value), 0) AS total
             FROM collectibles c
             JOIN categories cat ON c.category_id = cat.id
             WHERE c.user_id = ?
             GROUP BY cat.id, cat.name
             ORDER BY total DESC",
            [$userId]
        );
    }
}
