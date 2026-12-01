-- =====================================================
-- ReMobile - Reservation Deposit Payment Migration
-- Run this once in phpMyAdmin against the `mobile` database,
-- AFTER remobile.sql and reservation-notifications-migration.sql.
-- Safe to run on an existing database:
--   - only ADDs columns/constraints
--   - never drops or renames any existing table/column
--   - never touches existing data
--
-- What this does:
--   1. Adds payment tracking to reservation_requests (separate from
--      the existing Pending/Accepted/Rejected/Cancelled request status).
--   2. Extends the existing (previously unused) payment_intents table
--      so it can actually record eSewa/Khalti reservation deposits.
-- =====================================================

-- ---------------------------------------------------------------
-- reservation_requests: track deposit payment status independently
-- of the seller accept/reject decision.
--   Unpaid  - default; no deposit attempted yet (or a previous
--             attempt failed and can be retried)
--   Pending - a payment_intent has been created and the buyer has
--             been sent to the gateway, but it is not verified yet
--   Paid    - server-verified deposit payment completed
-- ---------------------------------------------------------------
ALTER TABLE reservation_requests
    ADD COLUMN payment_status ENUM('Unpaid','Pending','Paid') NOT NULL DEFAULT 'Unpaid' AFTER status,
    ADD COLUMN payment_intent_id INT(11) DEFAULT NULL AFTER payment_status;

-- ---------------------------------------------------------------
-- payment_intents: was schema-only/unused before this feature.
-- Extended with what's needed to actually initiate and verify a
-- real eSewa/Khalti sandbox transaction server-side.
--   reservation_id  - which reservation this deposit belongs to
--   transaction_id  - gateway's own transaction/pidx reference,
--                      used to prevent replay + duplicate verification
--   verified_at     - when the server confirmed it with the gateway
--   status           - added 'Failed' for a gateway-reported failure,
--                       distinct from 'Cancelled' (buyer walked away)
-- ---------------------------------------------------------------
ALTER TABLE payment_intents
    ADD COLUMN reservation_id INT(11) DEFAULT NULL AFTER mobile_id,
    ADD COLUMN transaction_id VARCHAR(150) DEFAULT NULL AFTER amount,
    ADD COLUMN verified_at TIMESTAMP NULL DEFAULT NULL AFTER status,
    MODIFY COLUMN status ENUM('Pending','Completed','Cancelled','Failed') NOT NULL DEFAULT 'Pending';

ALTER TABLE reservation_requests
    ADD CONSTRAINT fk_reservation_payment FOREIGN KEY (payment_intent_id) REFERENCES payment_intents(id) ON DELETE SET NULL;

ALTER TABLE payment_intents
    ADD CONSTRAINT fk_payment_reservation FOREIGN KEY (reservation_id) REFERENCES reservation_requests(id) ON DELETE SET NULL,
    ADD KEY reservation_id (reservation_id),
    ADD UNIQUE KEY uniq_gateway_txn (gateway, transaction_id);
