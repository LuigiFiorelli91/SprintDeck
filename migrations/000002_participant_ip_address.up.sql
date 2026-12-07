-- SprintDeck — Planning Poker
-- Migration 000002 (UP): Add technical IP address column to participants (visible only to ROLE_ADMIN)

ALTER TABLE participants
    ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL AFTER role;
