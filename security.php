<?php
/**
 * Security Utilities for TC Hub
 * Provides IP tracking, rate limiting, spam prevention, and security features
 */

/**
 * Get the real client IP address
 * Handles proxies, Cloudflare, and other reverse proxies reliably
 * 
 * @return string The client's IP address
 */
function getClientIP() {
    // Priority order for IP detection
    $ipHeaders = [
        'HTTP_CF_CONNECTING_IP',    // Cloudflare
        'HTTP_X_REAL_IP',           // Nginx proxy
        'HTTP_CLIENT_IP',           // Shared internet/proxy
        'HTTP_X_FORWARDED_FOR',     // General proxy
        'HTTP_X_FORWARDED',         // General proxy
        'HTTP_FORWARDED_FOR',       // RFC 7239
        'HTTP_FORWARDED',           // RFC 7239
        'REMOTE_ADDR'               // Direct connection (fallback)
    ];
    
    foreach ($ipHeaders as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = $_SERVER[$header];
            
            // Handle multiple IPs in X-Forwarded-For (take the first one - client IP)
            if (strpos($ip, ',') !== false) {
                $ips = array_map('trim', explode(',', $ip));
                $ip = $ips[0];
            }
            
            // Validate IP address
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
            
            // If validation fails but IP is still valid (including private ranges for localhost)
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    // Ultimate fallback
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Log IP activity to database
 * 
 * @param int $userId User ID (null for guest)
 * @param string $action Action performed (e.g., 'login', 'upload', 'comment')
 * @param string $endpoint Endpoint accessed
 * @param array $metadata Additional metadata (optional)
 * @return bool Success status
 */
function logIPActivity($userId, $action, $endpoint, $metadata = []) {
    try {
        $db = getDB();
        $ip = getClientIP();
        
        // Check if user is an owner or admin to anonymize their IP in logs
        // We need to fetch the discord_id if we only have the db $userId
        if ($userId) {
            $stmt = $db->prepare("SELECT discord_id, is_admin FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if ($user) {
                $discordId = $user['discord_id'];
                $isOwner = defined('OWNER_DISCORD_IDS') && in_array($discordId, OWNER_DISCORD_IDS);
                $isAdmin = defined('ADMIN_DISCORD_IDS') && in_array($discordId, ADMIN_DISCORD_IDS);
                
                if ($isOwner || $isAdmin || ($user['is_admin'] ?? false)) {
                    $ip = '127.0.0.1'; // Hide IP in logs
                }
            }
        }
        
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $stmt = $db->prepare("
            INSERT INTO ip_logs (user_id, ip_address, user_agent, action, endpoint, metadata, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $userId,
            $ip,
            $userAgent,
            $action,
            $endpoint,
            json_encode($metadata)
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Failed to log IP activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Check rate limiting for a specific action
 * Prevents spam by limiting actions per IP/user within a time window
 * 
 * @param string $action Action to check (e.g., 'upload', 'comment', 'login')
 * @param int $maxAttempts Maximum allowed attempts
 * @param int $windowSeconds Time window in seconds
 * @param int|null $userId User ID (null for IP-only check)
 * @return array ['allowed' => bool, 'remaining' => int, 'reset_at' => timestamp]
 */
function checkRateLimit($action, $maxAttempts, $windowSeconds, $userId = null) {
    try {
        $db = getDB();
        $ip = getClientIP();
        $now = time();
        $windowStart = date('Y-m-d H:i:s', $now - $windowSeconds);
        
        // Check by both IP and user if user is logged in, otherwise just IP
        if ($userId) {
            $stmt = $db->prepare("
                SELECT COUNT(*) as attempts, MIN(created_at) as first_attempt
                FROM ip_logs 
                WHERE (ip_address = ? OR user_id = ?)
                  AND action = ?
                  AND created_at >= ?
            ");
            $stmt->execute([$ip, $userId, $action, $windowStart]);
        } else {
            $stmt = $db->prepare("
                SELECT COUNT(*) as attempts, MIN(created_at) as first_attempt
                FROM ip_logs 
                WHERE ip_address = ?
                  AND action = ?
                  AND created_at >= ?
            ");
            $stmt->execute([$ip, $action, $windowStart]);
        }
        
        $result = $stmt->fetch();
        $attempts = (int)$result['attempts'];
        $firstAttempt = $result['first_attempt'];
        
        // Calculate when the rate limit resets
        $resetAt = $firstAttempt ? strtotime($firstAttempt) + $windowSeconds : $now + $windowSeconds;
        
        return [
            'allowed' => $attempts < $maxAttempts,
            'attempts' => $attempts,
            'remaining' => max(0, $maxAttempts - $attempts),
            'limit' => $maxAttempts,
            'reset_at' => $resetAt,
            'retry_after' => max(0, $resetAt - $now)
        ];
    } catch (PDOException $e) {
        error_log("Rate limit check failed: " . $e->getMessage());
        // On error, allow the action (fail open)
        return ['allowed' => true, 'attempts' => 0, 'remaining' => $maxAttempts, 'limit' => $maxAttempts, 'reset_at' => $now, 'retry_after' => 0];
    }
}

/**
 * Block an IP address
 * 
 * @param string $ip IP address to block
 * @param string $reason Reason for blocking
 * @param int|null $duration Duration in seconds (null for permanent)
 * @return bool Success status
 */
function blockIP($ip, $reason, $duration = null) {
    try {
        $db = getDB();
        $expiresAt = $duration ? date('Y-m-d H:i:s', time() + $duration) : null;
        
        $stmt = $db->prepare("
            INSERT INTO ip_blocks (ip_address, reason, expires_at, created_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                reason = VALUES(reason),
                expires_at = VALUES(expires_at),
                updated_at = NOW()
        ");
        
        $stmt->execute([$ip, $reason, $expiresAt]);
        return true;
    } catch (PDOException $e) {
        error_log("Failed to block IP: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if an IP is blocked
 * 
 * @param string|null $ip IP address to check (defaults to current client IP)
 * @return array|false Returns block info if blocked, false otherwise
 */
function isIPBlocked($ip = null) {
    try {
        $ip = $ip ?? getClientIP();
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT * FROM ip_blocks
            WHERE ip_address = ?
              AND (expires_at IS NULL OR expires_at > NOW())
            LIMIT 1
        ");
        
        $stmt->execute([$ip]);
        $block = $stmt->fetch();
        
        return $block ?: false;
    } catch (PDOException $e) {
        error_log("Failed to check IP block: " . $e->getMessage());
        return false;
    }
}

/**
 * Unblock an IP address
 * 
 * @param string $ip IP address to unblock
 * @return bool Success status
 */
function unblockIP($ip) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM ip_blocks WHERE ip_address = ?");
        $stmt->execute([$ip]);
        return true;
    } catch (PDOException $e) {
        error_log("Failed to unblock IP: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate CSRF token
 * 
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * 
 * @param string $token Token to verify
 * @return bool Valid or not
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize input to prevent XSS
 * 
 * @param string $input Input to sanitize
 * @return string Sanitized input
 */
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate and sanitize URL
 * 
 * @param string $url URL to validate
 * @return string|false Sanitized URL or false if invalid
 */
function sanitizeURL($url) {
    $url = filter_var($url, FILTER_SANITIZE_URL);
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : false;
}

/**
 * Check for suspicious patterns in user input (simple spam detection)
 * 
 * @param string $input Input to check
 * @return bool True if suspicious, false otherwise
 */
function isSuspiciousContent($input) {
    // Common spam patterns
    $spamPatterns = [
        '/\b(viagra|cialis|pharmacy|casino)\b/i',
        '/\b(click here|buy now|limited offer)\b/i',
        '/(http[s]?:\/\/[^\s]+){3,}/i', // Multiple URLs
        '/[A-Z]{10,}/', // Excessive caps
        '/(.)\1{10,}/', // Repeated characters
    ];
    
    foreach ($spamPatterns as $pattern) {
        if (preg_match($pattern, $input)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Get user's activity statistics
 * 
 * @param int|null $userId User ID (null for current IP)
 * @param int $hours Hours to look back
 * @return array Activity statistics
 */
function getUserActivityStats($userId = null, $hours = 24) {
    try {
        $db = getDB();
        $ip = getClientIP();
        $since = date('Y-m-d H:i:s', time() - ($hours * 3600));
        
        if ($userId) {
            $stmt = $db->prepare("
                SELECT 
                    action,
                    COUNT(*) as count,
                    MAX(created_at) as last_action
                FROM ip_logs
                WHERE (user_id = ? OR ip_address = ?)
                  AND created_at >= ?
                GROUP BY action
            ");
            $stmt->execute([$userId, $ip, $since]);
        } else {
            $stmt = $db->prepare("
                SELECT 
                    action,
                    COUNT(*) as count,
                    MAX(created_at) as last_action
                FROM ip_logs
                WHERE ip_address = ?
                  AND created_at >= ?
                GROUP BY action
            ");
            $stmt->execute([$ip, $since]);
        }
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Failed to get activity stats: " . $e->getMessage());
        return [];
    }
}

/**
 * Automatically block IPs that exceed abuse thresholds
 * Runs as a background check
 * 
 * @return int Number of IPs blocked
 */
function autoBlockAbusiveIPs() {
    try {
        $db = getDB();
        $blockedCount = 0;
        
        // Find IPs with excessive failed login attempts (10+ in 1 hour)
        $stmt = $db->query("
            SELECT ip_address, COUNT(*) as attempts
            FROM ip_logs
            WHERE action = 'login_failed'
              AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            GROUP BY ip_address
            HAVING attempts >= 10
        ");
        
        $abusiveIPs = $stmt->fetchAll();
        
        foreach ($abusiveIPs as $ip) {
            blockIP($ip['ip_address'], 'Automatic block: ' . $ip['attempts'] . ' failed login attempts', 3600); // 1 hour block
            $blockedCount++;
        }
        
        return $blockedCount;
    } catch (PDOException $e) {
        error_log("Auto-block failed: " . $e->getMessage());
        return 0;
    }
}

/**
 * Check if a user is banned
 * Checks by Discord ID, User ID, and IP address
 * 
 * @param string|null $discordId Discord ID to check
 * @param int|null $userId User ID to check
 * @param string|null $ip IP address (defaults to current IP)
 * @return array|false Returns ban info if banned, false otherwise
 */
function isUserBanned($discordId = null, $userId = null, $ip = null) {
    try {
        $ip = $ip ?? getClientIP();
        $db = getDB();
        
        // Build query to check all ban methods
        $conditions = [];
        $params = [];
        
        if ($discordId) {
            $conditions[] = "discord_id = ?";
            $params[] = $discordId;
        }
        
        if ($userId) {
            $conditions[] = "user_id = ?";
            $params[] = $userId;
        }
        
        if ($ip) {
            $conditions[] = "ip_address = ?";
            $params[] = $ip;
        }
        
        if (empty($conditions)) {
            return false;
        }
        
        $whereClause = '(' . implode(' OR ', $conditions) . ')';
        
        $stmt = $db->prepare("
            SELECT * FROM bans
            WHERE {$whereClause}
              AND (is_permanent = 1 OR expires_at > NOW())
            ORDER BY banned_at DESC
            LIMIT 1
        ");
        
        $stmt->execute($params);
        $ban = $stmt->fetch();
        
        return $ban ?: false;
    } catch (PDOException $e) {
        error_log("Failed to check user ban: " . $e->getMessage());
        return false;
    }
}
