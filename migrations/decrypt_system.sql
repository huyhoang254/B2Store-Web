-- TC Hub — Decrypt System Migration
-- Run this in your Plesk MySQL panel or via CLI

CREATE TABLE IF NOT EXISTS decrypt_jobs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    session_id   VARCHAR(36) NOT NULL,
    status       ENUM('queued','processing','done','failed') DEFAULT 'queued',
    queue_pos    INT DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    started_at   TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    INDEX idx_user      (user_id),
    INDEX idx_status    (status),
    INDEX idx_session   (session_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
