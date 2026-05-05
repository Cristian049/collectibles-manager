-- CollectHub Database Schema
-- Run: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS collectibles_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE collectibles_db;

-- Users
CREATE TABLE IF NOT EXISTS users (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username             VARCHAR(50)  NOT NULL UNIQUE,
    email                VARCHAR(100) NOT NULL UNIQUE,
    password             VARCHAR(255) NOT NULL,
    avatar               VARCHAR(500) DEFAULT NULL,
    avatar_public_id     VARCHAR(255) DEFAULT NULL,
    bio                  TEXT         DEFAULT NULL,
    role                 ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at           DATETIME     NOT NULL,
    updated_at           DATETIME     NOT NULL
) ENGINE=InnoDB;

-- Categories
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description TEXT         DEFAULT NULL,
    icon        VARCHAR(100) NOT NULL DEFAULT 'tag',
    slug        VARCHAR(120) NOT NULL UNIQUE,
    created_at  DATETIME     NOT NULL DEFAULT NOW(),
    updated_at  DATETIME     NOT NULL DEFAULT NOW()
) ENGINE=InnoDB;

-- Collections
CREATE TABLE IF NOT EXISTS collections (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id              INT UNSIGNED NOT NULL,
    name                 VARCHAR(150) NOT NULL,
    description          TEXT         DEFAULT NULL,
    is_public            TINYINT(1)   NOT NULL DEFAULT 1,
    cover_image          VARCHAR(500) DEFAULT NULL,
    cover_image_public_id VARCHAR(255) DEFAULT NULL,
    created_at           DATETIME     NOT NULL,
    updated_at           DATETIME     NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Collectibles
CREATE TABLE IF NOT EXISTS collectibles (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    category_id      INT UNSIGNED NOT NULL,
    collection_id    INT UNSIGNED DEFAULT NULL,
    name             VARCHAR(200) NOT NULL,
    description      TEXT         DEFAULT NULL,
    `condition`      ENUM('Poor','Fair','Good','Very Good','Excellent','Mint') NOT NULL DEFAULT 'Good',
    year             SMALLINT     DEFAULT NULL,
    manufacturer     VARCHAR(150) DEFAULT NULL,
    purchase_price   DECIMAL(10,2) DEFAULT NULL,
    estimated_value  DECIMAL(10,2) DEFAULT NULL,
    is_for_sale      TINYINT(1)   NOT NULL DEFAULT 0,
    asking_price     DECIMAL(10,2) DEFAULT NULL,
    is_for_trade     TINYINT(1)   NOT NULL DEFAULT 0,
    images           JSON         NOT NULL DEFAULT (JSON_ARRAY()),
    tags             JSON         NOT NULL DEFAULT (JSON_ARRAY()),
    views            INT UNSIGNED NOT NULL DEFAULT 0,
    created_at       DATETIME     NOT NULL,
    updated_at       DATETIME     NOT NULL,
    FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id)   REFERENCES categories(id)  ON DELETE RESTRICT,
    FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE SET NULL,
    INDEX idx_category  (category_id),
    INDEX idx_user      (user_id),
    INDEX idx_for_sale  (is_for_sale),
    INDEX idx_condition (`condition`)
) ENGINE=InnoDB;

-- Trades
CREATE TABLE IF NOT EXISTS trades (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id         INT UNSIGNED NOT NULL,
    seller_id        INT UNSIGNED NOT NULL,
    collectible_id   INT UNSIGNED NOT NULL,
    type             ENUM('sale','trade') NOT NULL,
    price            DECIMAL(10,2) DEFAULT NULL,
    message          TEXT          DEFAULT NULL,
    status           ENUM('pending','accepted','declined','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NOT NULL,
    FOREIGN KEY (buyer_id)       REFERENCES users(id)        ON DELETE CASCADE,
    FOREIGN KEY (seller_id)      REFERENCES users(id)        ON DELETE CASCADE,
    FOREIGN KEY (collectible_id) REFERENCES collectibles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Wishlists
CREATE TABLE IF NOT EXISTS wishlists (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    collectible_id  INT UNSIGNED NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT NOW(),
    UNIQUE KEY uq_wishlist (user_id, collectible_id),
    FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE,
    FOREIGN KEY (collectible_id) REFERENCES collectibles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Seed Categories ───────────────────────────────────────────────────────────
INSERT IGNORE INTO categories (name, description, icon, slug, created_at, updated_at) VALUES
('Action Figures',  'Superhero, sci-fi, and cartoon figures',   'person-standing',    'action-figures',   NOW(), NOW()),
('Trading Cards',   'Sports, Pokémon, Magic the Gathering cards','cards-playing',      'trading-cards',    NOW(), NOW()),
('Comics',          'Comic books and graphic novels',            'book-open',          'comics',           NOW(), NOW()),
('Stamps',          'Postage stamps from around the world',      'envelope',           'stamps',           NOW(), NOW()),
('Coins',           'Numismatic coins and currency',             'circle-dollar-sign', 'coins',            NOW(), NOW()),
('Vinyl Records',   'LPs, singles and rare pressings',           'disc',               'vinyl-records',    NOW(), NOW()),
('Video Games',     'Retro and modern game cartridges',          'gamepad-2',          'video-games',      NOW(), NOW()),
('Sports Memorabilia','Jerseys, balls, signed items',            'trophy',             'sports',           NOW(), NOW()),
('Toys & Models',   'Die-cast, LEGO, model kits',               'shapes',             'toys-models',      NOW(), NOW()),
('Art',             'Prints, originals and limited editions',    'palette',            'art',              NOW(), NOW()),
('Watches',         'Vintage and luxury timepieces',             'watch',              'watches',          NOW(), NOW()),
('Other',           'Anything that doesn\'t fit above',          'tag',                'other',            NOW(), NOW());
