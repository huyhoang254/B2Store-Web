-- Add IP address tracking to users table
ALTER TABLE `users` ADD COLUMN `ip_address` varchar(45) DEFAULT NULL AFTER `avatar_url`;
ALTER TABLE `users` ADD COLUMN `last_ip_address` varchar(45) DEFAULT NULL AFTER `ip_address`;
ALTER TABLE `users` ADD COLUMN `last_login` timestamp NULL DEFAULT NULL AFTER `last_ip_address`;

-- Add index for faster IP lookups
CREATE INDEX idx_ip_address ON users(ip_address);
CREATE INDEX idx_last_ip_address ON users(last_ip_address);
