-- VIP System Database Migration
-- Run this SQL to add VIP support to your database

-- 1. Add is_vip column to categories table
ALTER TABLE categories ADD COLUMN IF NOT EXISTS is_vip BOOLEAN DEFAULT FALSE;

-- 2. Add VIP tracking and Admin columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS has_vip_role BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS discord_roles TEXT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS vip_checked_at TIMESTAMP NULL;

-- 3. Create VIP category
INSERT INTO categories (name, slug, icon, is_vip) 
VALUES ('VIP', 'vip', 'fa-crown', TRUE)
ON DUPLICATE KEY UPDATE is_vip = TRUE;

-- 4. Verify the changes
SELECT * FROM categories WHERE is_vip = TRUE;
SELECT id, username, has_vip_role FROM users LIMIT 5;
