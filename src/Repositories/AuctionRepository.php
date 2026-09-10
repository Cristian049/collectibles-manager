<?php

namespace App\Repositories;

use PDO;

class AuctionRepository extends BaseRepository
{
    protected string $table = 'auctions';

    private function baseSelect(): string
    {
        return "SELECT a.*,
                    c.name  AS item_name, c.images AS item_images, c.`condition` AS item_condition,
                    cat.name AS category_name, cat.icon AS category_icon,
                    s.username AS seller_username, s.avatar AS seller_avatar,
                    b.username AS bidder_username
                FROM auctions a
                JOIN collectibles c ON a.collectible_id = c.id
                LEFT JOIN categories cat ON c.category_id = cat.id
                JOIN users s ON a.seller_id = s.id
                LEFT JOIN users b ON a.current_bidder_id = b.id";
    }

    /** Minimum next bid given the current high bid (5%, min 1). */
    public static function increment(float $current): float
    {
        return max(1.0, round($current * 0.05, 2));
    }

    public function create(int $collectibleId, int $sellerId, float $startPrice, ?float $reserve, string $endsAt, int $antiSnipe = 60): int
    {
        return $this->insertAndGetId(
            "INSERT INTO auctions
                (collectible_id, seller_id, start_price, reserve_price, anti_snipe_seconds, ends_at, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 'live', NOW(), NOW())",
            [$collectibleId, $sellerId, $startPrice, $reserve, $antiSnipe, $endsAt]
        );
    }

    public function findLive(): array
    {
        $rows = $this->query(
            $this->baseSelect() . " WHERE a.status = 'live' ORDER BY a.ends_at ASC"
        );
        return $this->hydrate($rows);
    }

    public function findRecentlyEnded(int $limit = 12): array
    {
        $rows = $this->query(
            $this->baseSelect() . " WHERE a.status IN ('settled','ended') ORDER BY a.updated_at DESC LIMIT {$limit}"
        );
        return $this->hydrate($rows);
    }

    public function findByIdWithDetails(int $id): ?array
    {
        $row = $this->queryOne($this->baseSelect() . " WHERE a.id = ?", [$id]);
        if (!$row) {
            return null;
        }
        $row = $this->hydrate([$row])[0];
        $row['bids'] = $this->query(
            "SELECT bd.*, u.username AS bidder_username, u.avatar AS bidder_avatar
             FROM bids bd JOIN users u ON bd.bidder_id = u.id
             WHERE bd.auction_id = ? ORDER BY bd.id DESC",
            [$id]
        );
        return $row;
    }

    /** Auctions the user is selling or has bid on. */
    public function findForUser(int $userId): array
    {
        $rows = $this->query(
            $this->baseSelect() . "
             WHERE a.seller_id = ?
                OR a.id IN (SELECT auction_id FROM bids WHERE bidder_id = ?)
             ORDER BY a.status = 'live' DESC, a.ends_at DESC",
            [$userId, $userId]
        );
        return $this->hydrate($rows);
    }

    public function liveForCollectible(int $collectibleId): ?array
    {
        return $this->queryOne(
            "SELECT * FROM auctions WHERE collectible_id = ? AND status = 'live'",
            [$collectibleId]
        );
    }

    /**
     * Place a bid. Race-safe (row lock) and applies anti-snipe extension.
     *
     * @return array{ok:true,auction:array,previous_bidder_id:?int,extended:bool}|array{error:string}
     */
    public function placeBid(int $auctionId, int $bidderId, float $amount): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM auctions WHERE id = ? FOR UPDATE");
            $stmt->execute([$auctionId]);
            $a = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$a) {
                $this->db->rollBack();
                return ['error' => 'Auction not found.'];
            }
            if ($a['status'] !== 'live') {
                $this->db->rollBack();
                return ['error' => 'This auction has ended.'];
            }
            if (strtotime($a['ends_at']) <= time()) {
                $this->db->rollBack();
                return ['error' => 'This auction has just closed.'];
            }
            if ((int) $a['seller_id'] === $bidderId) {
                $this->db->rollBack();
                return ['error' => 'You cannot bid on your own auction.'];
            }
            if ((int) $a['current_bidder_id'] === $bidderId) {
                $this->db->rollBack();
                return ['error' => 'You are already the highest bidder.'];
            }

            $minBid = $a['current_bid'] !== null
                ? (float) $a['current_bid'] + self::increment((float) $a['current_bid'])
                : (float) $a['start_price'];

            if ($amount + 0.001 < $minBid) {
                $this->db->rollBack();
                return ['error' => 'Bid must be at least ' . number_format($minBid, 2) . '.'];
            }

            $prevBidder = $a['current_bidder_id'] !== null ? (int) $a['current_bidder_id'] : null;

            $this->execute(
                "INSERT INTO bids (auction_id, bidder_id, amount, created_at) VALUES (?, ?, ?, NOW())",
                [$auctionId, $bidderId, $amount]
            );

            // Anti-snipe: a bid in the final window pushes the close time out
            $endsAt   = $a['ends_at'];
            $extended = false;
            $remaining = strtotime($a['ends_at']) - time();
            if ($remaining <= (int) $a['anti_snipe_seconds']) {
                $endsAt   = date('Y-m-d H:i:s', time() + (int) $a['anti_snipe_seconds']);
                $extended = true;
            }

            $this->execute(
                "UPDATE auctions
                 SET current_bid = ?, current_bidder_id = ?, bid_count = bid_count + 1, ends_at = ?, updated_at = NOW()
                 WHERE id = ?",
                [$amount, $bidderId, $endsAt, $auctionId]
            );

            $this->db->commit();

            $fresh = $this->findByIdWithDetails($auctionId);
            return ['ok' => true, 'auction' => $fresh, 'previous_bidder_id' => $prevBidder, 'extended' => $extended];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['error' => 'Could not place bid, please retry.'];
        }
    }

    /** Live auctions whose time is up — for the settlement sweep. */
    public function dueForSettlement(): array
    {
        return $this->query("SELECT * FROM auctions WHERE status = 'live' AND ends_at <= NOW()");
    }

    public function markSettled(int $id, int $winnerId): void
    {
        $this->execute(
            "UPDATE auctions SET status = 'settled', winner_id = ?, updated_at = NOW() WHERE id = ?",
            [$winnerId, $id]
        );
    }

    public function markEnded(int $id): void
    {
        $this->execute("UPDATE auctions SET status = 'ended', updated_at = NOW() WHERE id = ?", [$id]);
    }

    private function hydrate(array $rows): array
    {
        foreach ($rows as &$r) {
            if (isset($r['item_images'])) {
                $r['item_images'] = json_decode($r['item_images'] ?? '[]', true) ?: [];
            }
            $r['min_next_bid'] = $r['current_bid'] !== null
                ? round((float) $r['current_bid'] + self::increment((float) $r['current_bid']), 2)
                : (float) $r['start_price'];
        }
        return $rows;
    }
}
