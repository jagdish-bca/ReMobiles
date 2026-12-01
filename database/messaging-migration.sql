-- =====================================================
-- ReMobile - Messaging & Contact Permission Migration
-- Run this once in phpMyAdmin against the `mobile` database.
-- Safe to run on an existing database - only adds new
-- columns/table, doesn't touch existing data.
-- =====================================================

-- Unread tracking for the inbox notification badge
ALTER TABLE messages
    ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message;

-- CHANGED: contact unlock is now per-seller (applies to ALL their listings),
-- not per-listing. Granted the first time a seller replies to a buyer.
CREATE TABLE seller_contact_permissions (
    buyer_id INT(11) NOT NULL,
    seller_id INT(11) NOT NULL,
    unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, seller_id),
    CONSTRAINT fk_contact_buyer  FOREIGN KEY (buyer_id)  REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_contact_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
