-- Security System Migration
-- IP Logging, Rate Limiting, and IP Blocking Tables
-- Run this to add security features to your TC Hub database

-- Create IP logs table for tracking all user actions
CREATE TABLE IF NOT EXISTS ip_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    action VARCHAR(100) NOT NULL,
    endpoint VARCHAR(255),
    metadata JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_ip (ip_address),
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at),
    INDEX idx_ip_action (ip_address, action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create IP blocks table for managing blocked IPs
CREATE TABLE IF NOT EXISTS ip_blocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) UNIQUE NOT NULL,
    reason TEXT,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_ip (ip_address),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add IP address columns to users table if they don't exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL AFTER discord_roles,
ADD COLUMN IF NOT EXISTS last_ip_address VARCHAR(45) NULL AFTER ip_address,
ADD INDEX IF NOT EXISTS idx_ip (ip_address),
ADD INDEX IF NOT EXISTS idx_last_ip (last_ip_address);

-- Add IP address columns to scripts table for tracking uploads
ALTER TABLE scripts
ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL AFTER is_new,
ADD INDEX IF NOT EXISTS idx_ip (ip_address);

-- Add IP address columns to comments table
ALTER TABLE comments
ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL AFTER comment,
ADD INDEX IF NOT EXISTS idx_ip (ip_address);

-- Clean up old IP logs (keep last 30 days for performance)
-- You can run this periodically as a cron job
-- DELETE FROM ip_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- Clean up expired IP blocks
DELETE FROM ip_blocks WHERE expires_at IS NOT NULL AND expires_at < NOW();
