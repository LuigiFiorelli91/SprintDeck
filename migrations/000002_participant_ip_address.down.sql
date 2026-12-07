-- SprintDeck — Planning Poker
-- Migration 000002 (DOWN): Remove ip_address column from participants

ALTER TABLE participants
    DROP COLUMN IF EXISTS ip_address;
