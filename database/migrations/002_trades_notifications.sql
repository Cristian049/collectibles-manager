-- CollectHub — migration 002
-- Adds: structured (item-for-item) trades, notifications centre.
-- Idempotent: safe to run more than once.

USE collectibles_db;

-- ── Structured trades (concrete items on each side) ─────────────────────────
CREATE TABLE IF NOT EXISTS trade_items (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trade_id       INT UNSIGNED NOT NULL,
    collectible_id INT UNSIGNED NOT NULL,
    side           ENUM('offered','requested') NOT NULL,
    FOREIGN KEY (trade_id)       REFERENCES trades(id)       ON DELETE CASCADE,
    FOREIGN KEY (collectible_id) REFERENCES collectibles(id) ON DELETE CASCADE,
    INDEX idx_trade (trade_id)
) ENGINE=InnoDB;

-- ── Notifications ──────────────────────────────────────────────────────────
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
