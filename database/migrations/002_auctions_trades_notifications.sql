-- CollectHub — migration 002
-- Adds: auction house, structured (item-for-item) trades, notifications centre.
-- Idempotent: safe to run more than once.

USE collectibles_db;

-- ── Auctions ─────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS auctions (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    collectible_id      INT UNSIGNED  NOT NULL,
    seller_id           INT UNSIGNED  NOT NULL,
    start_price         DECIMAL(10,2) NOT NULL,
    reserve_price       DECIMAL(10,2) DEFAULT NULL,
    current_bid         DECIMAL(10,2) DEFAULT NULL,
    current_bidder_id   INT UNSIGNED  DEFAULT NULL,
    bid_count           INT UNSIGNED  NOT NULL DEFAULT 0,
    anti_snipe_seconds  INT UNSIGNED  NOT NULL DEFAULT 60,
    ends_at             DATETIME      NOT NULL,
    status              ENUM('live','ended','settled','cancelled') NOT NULL DEFAULT 'live',
    winner_id           INT UNSIGNED  DEFAULT NULL,
    created_at          DATETIME      NOT NULL,
    updated_at          DATETIME      NOT NULL,
    FOREIGN KEY (collectible_id)    REFERENCES collectibles(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id)         REFERENCES users(id)        ON DELETE CASCADE,
    FOREIGN KEY (current_bidder_id) REFERENCES users(id)        ON DELETE SET NULL,
    FOREIGN KEY (winner_id)         REFERENCES users(id)        ON DELETE SET NULL,
    INDEX idx_status_ends (status, ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bids (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    auction_id  INT UNSIGNED  NOT NULL,
    bidder_id   INT UNSIGNED  NOT NULL,
    amount      DECIMAL(10,2) NOT NULL,
    created_at  DATETIME      NOT NULL,
    FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
    FOREIGN KEY (bidder_id)  REFERENCES users(id)    ON DELETE CASCADE,
    INDEX idx_auction (auction_id, id)
) ENGINE=InnoDB;

-- ── Structured trades (concrete items on each side) ──────────────────────────
CREATE TABLE IF NOT EXISTS trade_items (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trade_id       INT UNSIGNED NOT NULL,
    collectible_id INT UNSIGNED NOT NULL,
    side           ENUM('offered','requested') NOT NULL,
    FOREIGN KEY (trade_id)       REFERENCES trades(id)       ON DELETE CASCADE,
    FOREIGN KEY (collectible_id) REFERENCES collectibles(id) ON DELETE CASCADE,
    INDEX idx_trade (trade_id)
) ENGINE=InnoDB;

-- ── Notifications ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    type        VARCHAR(40)  NOT NULL,
    title       VARCHAR(200) NOT NULL,
    body        VARCHAR(500) DEFAULT NULL,
    link        VARCHAR(300) DEFAULT NULL,
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read, id)
) ENGINE=InnoDB;
