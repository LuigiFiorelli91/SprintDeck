-- 000001_init_schema.down.sql
-- Idempotent rollback of initial schema in reverse FK dependency order.

DROP TABLE IF EXISTS rate_limits;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS admin_sessions;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS participants;
DROP TABLE IF EXISTS rounds;
DROP TABLE IF EXISTS sessions;
