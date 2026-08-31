-- Database Schema for TC Hub
-- Run this SQL to create the database structure

-- Disable foreign key checks to allow clearing old tables
SET FOREIGN_KEY_CHECKS=0;

-- Drop existing tables in reverse dependency order
DROP TABLE IF EXISTS reactions;
DROP TABLE IF EXISTS saved_scripts;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS scripts;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS=1;

-- Users table (with VIP system support)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    discord_id VARCHAR(255) UNIQUE NOT NULL,
    username VARCHAR(255) NOT NULL,
    discriminator VARCHAR(10),
    email VARCHAR(255),
    avatar_url TEXT,
    access_token TEXT,
    has_vip_role BOOLEAN DEFAULT FALSE,
    is_admin BOOLEAN DEFAULT FALSE,
    discord_roles TEXT NULL,
    vip_checked_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_discord_id (discord_id),
    INDEX idx_vip (has_vip_role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories table (with VIP support)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    icon VARCHAR(50),
    is_vip BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_vip (is_vip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Scripts table
CREATE TABLE IF NOT EXISTS scripts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    thumbnail_url TEXT,
    download_url TEXT,
    youtube_url VARCHAR(255),
    tebex_url VARCHAR(255),
    file_size BIGINT,
    views INT DEFAULT 0,
    downloads INT DEFAULT 0,
    is_new BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comments table
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    script_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (script_id) REFERENCES scripts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_script (script_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Saved scripts (bookmarks)
CREATE TABLE IF NOT EXISTS saved_scripts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    script_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (script_id) REFERENCES scripts(id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (user_id, script_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reactions table
CREATE TABLE IF NOT EXISTS reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    script_id INT NOT NULL,
    user_id INT NOT NULL,
    emoji VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (script_id) REFERENCES scripts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_reaction (script_id, user_id),
    INDEX idx_script (script_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default categories (use INSERT IGNORE to avoid duplicates)
INSERT IGNORE INTO categories (name, slug, icon, is_vip) VALUES
('All Scripts', 'all-scripts', 'fa-home', FALSE),
('VIP', 'vip', 'fa-crown', TRUE),
('User Leaks', 'user-leaks', 'fa-video', FALSE),
('Dump', 'dump', 'fa-database', FALSE),
('Scripts', 'scripts', 'fa-code', FALSE),
('MLO', 'mlo', 'fa-building', FALSE),
('Clothes', 'clothes', 'fa-tshirt', FALSE),
('Weapons', 'weapons', 'fa-gun', FALSE),
('Vehicles', 'vehicles', 'fa-car', FALSE),
('AntiCheat', 'anticheat', 'fa-shield-alt', FALSE),
('Tool', 'tool', 'fa-tools', FALSE),
('HUD', 'hud', 'fa-desktop', FALSE),
('Loading Screen', 'loading-screen', 'fa-spinner', FALSE);
