-- Tourbooking: cấu trúc database. Nhập file này trước, sau đó nhập seed.sql.
CREATE DATABASE IF NOT EXISTS tourbooking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tourbooking;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, bookings, departures, tours, posts, destinations, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    display_name  VARCHAR(60)  NULL,
    username      VARCHAR(30)  NULL,
    email         VARCHAR(160) NOT NULL,
    phone         VARCHAR(20)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until  DATETIME     NULL,
    last_login_at DATETIME     NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE = InnoDB;

CREATE TABLE destinations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(140) NOT NULL,
    region      ENUM('bac', 'trung', 'nam') NOT NULL,
    summary     VARCHAR(255) NOT NULL,
    description TEXT NULL,
    image       VARCHAR(80) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_destinations_slug (slug),
    KEY idx_destinations_region (region)
) ENGINE = InnoDB;

CREATE TABLE tours (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    destination_id  INT UNSIGNED NOT NULL,
    title           VARCHAR(180) NOT NULL,
    slug            VARCHAR(200) NOT NULL,
    summary         VARCHAR(300) NOT NULL,
    itinerary       TEXT NULL,
    includes        TEXT NULL,
    excludes        TEXT NULL,
    duration_days   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    duration_nights TINYINT UNSIGNED NOT NULL DEFAULT 0,
    price_adult     INT UNSIGNED NOT NULL,
    price_child     INT UNSIGNED NOT NULL DEFAULT 0,
    transport       VARCHAR(80) NULL,
    image           VARCHAR(80) NULL,
    is_featured     TINYINT(1) NOT NULL DEFAULT 0,
    status          ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tours_slug (slug),
    KEY idx_tours_status (status, is_featured),
    CONSTRAINT fk_tours_destination FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE departures (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tour_id     INT UNSIGNED NOT NULL,
    depart_date DATE NOT NULL,
    seats_total SMALLINT UNSIGNED NOT NULL DEFAULT 16,
    UNIQUE KEY uq_departure_tour_date (tour_id, depart_date),
    KEY idx_departures_date (depart_date),
    CONSTRAINT fk_departures_tour FOREIGN KEY (tour_id) REFERENCES tours (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE bookings (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20) NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    departure_id  INT UNSIGNED NOT NULL,
    adults        TINYINT UNSIGNED NOT NULL,
    children      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    contact_name  VARCHAR(120) NOT NULL,
    contact_phone VARCHAR(20)  NOT NULL,
    contact_email VARCHAR(160) NOT NULL,
    note          VARCHAR(500) NULL,
    total_price   INT UNSIGNED NOT NULL,
    status        ENUM('pending', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bookings_code (code),
    KEY idx_bookings_user (user_id),
    KEY idx_bookings_departure (departure_id, status),
    KEY idx_bookings_status (status, created_at),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_departure FOREIGN KEY (departure_id) REFERENCES departures (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE reviews (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tour_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    rating     TINYINT UNSIGNED NOT NULL,
    comment    VARCHAR(1000) NOT NULL,
    status     ENUM('pending', 'approved', 'hidden') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_once (tour_id, user_id),
    KEY idx_reviews_status (status, created_at),
    CONSTRAINT fk_reviews_tour FOREIGN KEY (tour_id) REFERENCES tours (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

CREATE TABLE posts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    author_id    INT UNSIGNED NOT NULL,
    title        VARCHAR(180) NOT NULL,
    slug         VARCHAR(200) NOT NULL,
    excerpt      VARCHAR(300) NOT NULL,
    content      MEDIUMTEXT NOT NULL,
    image        VARCHAR(80) NULL,
    status       ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_posts_slug (slug),
    KEY idx_posts_status (status, published_at),
    CONSTRAINT fk_posts_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE = InnoDB;
