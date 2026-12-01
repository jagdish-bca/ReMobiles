-- =====================================================
-- ReMobile - Reservation Workflow & Notifications Migration
-- Run this once in phpMyAdmin against the `mobile` database.
-- Safe to run on an existing database - only adds new tables,
-- never touches or drops existing data.
-- =====================================================

-- ---------------------------------------------------------------
-- reservation_requests
-- Replaces the old direct "Reserve" button. A buyer requests a
-- reservation; the seller (never the admin) accepts or rejects it.
-- Only one request can be actively Pending per mobile+buyer pair.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservation_requests (
    id INT(11) NOT NULL AUTO_INCREMENT,
    mobile_id INT(11) NOT NULL,
    buyer_id INT(11) NOT NULL,
    seller_id INT(11) NOT NULL,
    status ENUM('Pending','Accepted','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY mobile_id (mobile_id),
    KEY buyer_id (buyer_id),
    KEY seller_id (seller_id),
    CONSTRAINT fk_reservation_mobile FOREIGN KEY (mobile_id) REFERENCES mobiles(id) ON DELETE CASCADE,
    CONSTRAINT fk_reservation_buyer  FOREIGN KEY (buyer_id)  REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reservation_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- notifications
-- Simple in-app notification feed (Listing Approved, Reservation
-- Request Received, Reservation Accepted/Rejected, Phone Sold,
-- New Message). Powers the navbar bell unread badge.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    message VARCHAR(255) NOT NULL,
    link VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
