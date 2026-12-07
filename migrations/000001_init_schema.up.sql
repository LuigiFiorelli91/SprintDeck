-- 000001_init_schema.up.sql
-- Initial MariaDB schema for SprintDeck — Planning Poker
-- Standards: BIGINT UNSIGNED AUTO_INCREMENT PK, automatic UTC created_at & updated_at on every table.

CREATE DATABASE IF NOT EXISTS `sprintdeck`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `sprintdeck`;

CREATE TABLE IF NOT EXISTS sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_token CHAR(36) NOT NULL,
    mode VARCHAR(16) NOT NULL DEFAULT 'simplified',
    title VARCHAR(120) NOT NULL,
    description TEXT NULL,
    deck_type VARCHAR(32) NOT NULL DEFAULT 'modified_fibonacci',
    deck_config_json LONGTEXT NOT NULL,
    active_round_id BIGINT UNSIGNED NULL,
    last_activity_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_sessions_token (session_token),
    KEY idx_sessions_active_round (active_round_id),
    KEY idx_sessions_last_activity (last_activity_at),
    KEY idx_sessions_created_at (created_at),
    CONSTRAINT chk_sessions_mode CHECK (mode IN ('simplified', 'complete')),
    CONSTRAINT chk_sessions_deck_type CHECK (deck_type IN ('modified_fibonacci', 'fibonacci', 'powers_of_two', 'sequential', 'tshirt')),
    CONSTRAINT chk_sessions_deck_json CHECK (JSON_VALID(deck_config_json))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rounds (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id BIGINT UNSIGNED NOT NULL,
    position INT UNSIGNED NOT NULL DEFAULT 1,
    title VARCHAR(160) NOT NULL,
    description TEXT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'voting',
    accepted_vote VARCHAR(16) NULL,
    stats_snapshot_json LONGTEXT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_rounds_session_position (session_id, position),
    KEY idx_rounds_session_status (session_id, status),
    CONSTRAINT fk_rounds_session FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE,
    CONSTRAINT chk_rounds_status CHECK (status IN ('voting', 'revealed', 'accepted')),
    CONSTRAINT chk_rounds_stats_json CHECK (stats_snapshot_json IS NULL OR JSON_VALID(stats_snapshot_json))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS participants (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id BIGINT UNSIGNED NOT NULL,
    user_token CHAR(36) NOT NULL,
    display_name VARCHAR(40) NOT NULL DEFAULT '',
    role VARCHAR(16) NOT NULL DEFAULT 'participant',
    is_banned TINYINT(1) NOT NULL DEFAULT 0,
    last_seen_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_participants_session_token (session_id, user_token),
    KEY idx_participants_session_seen (session_id, is_banned, last_seen_at),
    CONSTRAINT fk_participants_session FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE,
    CONSTRAINT chk_participants_role CHECK (role IN ('moderator', 'participant')),
    CONSTRAINT chk_participants_banned CHECK (is_banned IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS votes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    round_id BIGINT UNSIGNED NOT NULL,
    participant_id BIGINT UNSIGNED NOT NULL,
    card_value VARCHAR(16) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_votes_round_participant (round_id, participant_id),
    KEY idx_votes_participant (participant_id),
    CONSTRAINT fk_votes_round FOREIGN KEY (round_id) REFERENCES rounds (id) ON DELETE CASCADE,
    CONSTRAINT fk_votes_participant FOREIGN KEY (participant_id) REFERENCES participants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_name VARCHAR(100) NOT NULL,
    sender_email VARCHAR(190) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message_body TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'unread',
    email_sent TINYINT(1) NOT NULL DEFAULT 0,
    email_error VARCHAR(255) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    KEY idx_contact_status_created (status, created_at),
    CONSTRAINT chk_contact_status CHECK (status IN ('unread', 'read', 'archived')),
    CONSTRAINT chk_contact_email_sent CHECK (email_sent IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    token_hash CHAR(64) NOT NULL,
    csrf_token CHAR(64) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NOT NULL DEFAULT '',
    expires_at DATETIME(6) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_sessions_hash (token_hash),
    KEY idx_admin_sessions_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type VARCHAR(64) NOT NULL,
    actor_role VARCHAR(16) NOT NULL DEFAULT 'public',
    actor_ref VARCHAR(64) NULL,
    session_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    metadata_json LONGTEXT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    KEY idx_audit_event_created (event_type, created_at),
    KEY idx_audit_session (session_id),
    KEY idx_audit_created (created_at),
    CONSTRAINT chk_audit_metadata_json CHECK (metadata_json IS NULL OR JSON_VALID(metadata_json))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket_key VARCHAR(128) NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    window_reset_at DATETIME(6) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_rate_limits_bucket (bucket_key),
    KEY idx_rate_limits_reset (window_reset_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
