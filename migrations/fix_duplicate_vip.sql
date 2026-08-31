-- Fix Duplicate VIP Categories
-- Run this SQL in phpMyAdmin to remove duplicate VIP entries

-- First, let's see which VIP categories exist
SELECT id, name, slug, is_vip FROM categories WHERE name = 'VIP' OR slug = 'vip';

-- Delete duplicate VIP entries, keeping only one
-- This will keep the VIP category with the lowest ID and delete others
DELETE FROM categories 
WHERE (name = 'VIP' OR slug = 'vip') 
AND id NOT IN (
    SELECT * FROM (
        SELECT MIN(id) FROM categories WHERE name = 'VIP' OR slug = 'vip'
    ) AS temp
);

-- Verify only one VIP category remains
SELECT id, name, slug, is_vip FROM categories WHERE name = 'VIP' OR slug = 'vip';

-- Make sure the remaining VIP category has the correct settings
UPDATE categories 
SET name = 'VIP', slug = 'vip', icon = 'fa-crown', is_vip = TRUE 
WHERE id = (SELECT * FROM (SELECT MIN(id) FROM categories WHERE name = 'VIP' OR slug = 'vip') AS temp);
