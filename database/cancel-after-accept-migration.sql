-- =====================================================
-- ReMobile - Buyer Cancel-After-Accept Migration
-- Run this once, AFTER payment-deposit-migration.sql.
-- Safe to run on an existing database: additive only.
--
-- Reservation status already supports 'Cancelled' (unchanged).
-- This migration only adds a 'Refunded' payment state, needed
-- because a buyer can now cancel an Accepted reservation even
-- after paying the deposit; the deposit itself isn't
-- auto-refunded through the gateway (out of scope for the
-- sandbox demo), but its state is now tracked so buyer, seller
-- and admin can all see it clearly instead of it staying "Paid".
-- =====================================================

ALTER TABLE reservation_requests
    MODIFY COLUMN payment_status ENUM('Unpaid','Pending','Paid','Refunded') NOT NULL DEFAULT 'Unpaid';

ALTER TABLE payment_intents
    MODIFY COLUMN status ENUM('Pending','Completed','Cancelled','Failed','Refunded') NOT NULL DEFAULT 'Pending';
