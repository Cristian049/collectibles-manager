<?php

namespace App\Repositories;

class TradeRepository extends BaseRepository
{
    protected string $table = 'trades';

    private function baseSelect(): string
    {
        return "SELECT t.*,
                    buyer.username AS buyer_username, buyer.avatar AS buyer_avatar,
                    seller.username AS seller_username, seller.avatar AS seller_avatar,
                    c.name AS collectible_name, c.images AS collectible_images,
                    cat.name AS category_name
                FROM trades t
                LEFT JOIN users buyer  ON t.buyer_id  = buyer.id
                LEFT JOIN users seller ON t.seller_id = seller.id
                LEFT JOIN collectibles c ON t.collectible_id = c.id
                LEFT JOIN categories cat ON c.category_id = cat.id";
    }

    public function findByIdWithDetails(int $id): ?array
    {
        $row = $this->queryOne($this->baseSelect() . " WHERE t.id = ?", [$id]);
        if ($row) $row['collectible_images'] = json_decode($row['collectible_images'] ?? '[]', true);
        return $row;
    }

    public function findForUser(int $userId): array
    {
        $rows = $this->query(
            $this->baseSelect() . " WHERE t.buyer_id = ? OR t.seller_id = ? ORDER BY t.created_at DESC",
            [$userId, $userId]
        );
        foreach ($rows as &$row) {
            $row['collectible_images'] = json_decode($row['collectible_images'] ?? '[]', true);
        }
        return $rows;
    }

    public function create(array $data): int
    {
        return $this->insertAndGetId(
            "INSERT INTO trades (buyer_id, seller_id, collectible_id, type, price, message, status, created_at, updated_at)
             VALUES (?,?,?,?,?,?,'pending',NOW(),NOW())",
            [$data['buyer_id'], $data['seller_id'], $data['collectible_id'],
             $data['type'], $data['price'] ?: null, $data['message'] ?? null]
        );
    }

    /** Create a trade that is already finalised (used by auction settlement). */
    public function createCompleted(array $data): int
    {
        return $this->insertAndGetId(
            "INSERT INTO trades (buyer_id, seller_id, collectible_id, type, price, message, status, created_at, updated_at)
             VALUES (?,?,?,?,?,?,'completed',NOW(),NOW())",
            [$data['buyer_id'], $data['seller_id'], $data['collectible_id'],
             $data['type'], $data['price'] ?: null, $data['message'] ?? null]
        );
    }

    public function updateStatus(int $id, string $status): bool
    {
        return $this->execute(
            "UPDATE trades SET status = ?, updated_at = NOW() WHERE id = ?",
            [$status, $id]
        );
    }

    public function countPending(int $sellerId): int
    {
        return (int) $this->queryOne(
            "SELECT COUNT(*) AS cnt FROM trades WHERE seller_id = ? AND status = 'pending'",
            [$sellerId]
        )['cnt'];
    }

    // ── Structured (item-for-item) trades ──────────────────────────────────────

    public function addItems(int $tradeId, array $offeredIds, array $requestedIds): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO trade_items (trade_id, collectible_id, side) VALUES (?, ?, ?)"
        );
        foreach ($offeredIds as $id) {
            $stmt->execute([$tradeId, (int) $id, 'offered']);
        }
        foreach ($requestedIds as $id) {
            $stmt->execute([$tradeId, (int) $id, 'requested']);
        }
    }

    /** @return array<int, array{offered:array,requested:array}> keyed by trade id */
    public function itemsForTrades(array $tradeIds): array
    {
        if (!$tradeIds) {
            return [];
        }
        $in   = implode(',', array_fill(0, count($tradeIds), '?'));
        $rows = $this->query(
            "SELECT ti.trade_id, ti.side, c.id, c.name, c.images
             FROM trade_items ti JOIN collectibles c ON ti.collectible_id = c.id
             WHERE ti.trade_id IN ({$in})",
            array_map('intval', $tradeIds)
        );

        $out = [];
        foreach ($rows as $r) {
            $r['images'] = json_decode($r['images'] ?? '[]', true) ?: [];
            $out[$r['trade_id']][$r['side']][] = $r;
        }
        return $out;
    }

    /** Pending trades (other than $excludeId) that involve $collectibleId on either side. */
    public function otherPendingForCollectible(int $collectibleId, int $excludeId): array
    {
        return $this->query(
            "SELECT DISTINCT t.* FROM trades t
             LEFT JOIN trade_items ti ON ti.trade_id = t.id
             WHERE t.status = 'pending' AND t.id <> ?
               AND (t.collectible_id = ? OR ti.collectible_id = ?)",
            [$excludeId, $collectibleId, $collectibleId]
        );
    }
}
