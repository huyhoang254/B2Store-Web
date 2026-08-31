<?php
/**
 * Advanced DDoS Protection System for TC Hub
 * Multi-layered defense against various attack types
 */

// Start output buffering to prevent header issues
ob_start();

/**
 * Get real client IP (Cloudflare-aware)
 */
function getDDoSClientIP() {
    // Cloudflare provides the real IP in CF-Connecting-IP
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    
    $headers = [
        'HTTP_X_REAL_IP',
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'REMOTE_ADDR'
    ];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = $_SERVER[$header];
            if (strpos($ip, ',') !== false) {
                $ips = explode(',', $ip);
                $ip = trim($ips[0]);
            }
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Check if request is from Cloudflare
 */
function isCloudflareRequest() {
    // Cloudflare IP ranges (simplified check)
    if (isset($_SERVER['HTTP_CF_RAY'])) {
        return true;
    }
    return false;
}

/**
 * Rate limiting with Redis/File-based fallback
 */
function ddosCheckRateLimit($ip, $maxRequests = 60, $timeWindow = 60) {
    $cacheDir = __DIR__ . '/cache/ratelimit';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    if (!is_dir($cacheDir) || !is_writable($cacheDir)) {
        $cacheDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tchub_ratelimit';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
    }

    if (!is_dir($cacheDir) || !is_writable($cacheDir)) {
        return [
            'allowed' => true,
            'requests' => 0,
            'limit' => $maxRequests,
            'remaining' => $maxRequests
        ];
    }
    
    $cacheFile = $cacheDir . '/' . md5($ip) . '.txt';
    $now = time();
    
    // Clean old cache files (older than 5 minutes)
    if (rand(1, 100) == 1) {
        $files = glob($cacheDir . '/*.txt');
        foreach ($files as $file) {
            if (filemtime($file) < ($now - 300)) {
                @unlink($file);
            }
        }
    }
    
    // Read current requests
    $requests = [];
    if (file_exists($cacheFile)) {
        $data = @file_get_contents($cacheFile);
        $requests = json_decode($data ?: '', true) ?: [];
    }
    
    // Filter requests within time window
    $requests = array_filter($requests, function($timestamp) use ($now, $timeWindow) {
        return ($now - $timestamp) < $timeWindow;
    });
    
    // Add current request
    $requests[] = $now;
    
    // Save updated requests
    @file_put_contents($cacheFile, json_encode($requests), LOCK_EX);
    
    // Check if limit exceeded
    if (count($requests) > $maxRequests) {
        return [
            'allowed' => false,
            'requests' => count($requests),
            'limit' => $maxRequests,
            'retry_after' => $timeWindow
        ];
    }
    
    return [
        'allowed' => true,
        'requests' => count($requests),
        'limit' => $maxRequests,
        'remaining' => $maxRequests - count($requests)
    ];
}

/**
 * Detect bot/crawler patterns
 */
function isSuspiciousBot() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Empty user agent
    if (empty($userAgent)) {
        return true;
    }
    
    // ✅ Check whitelist FIRST — before any bad bot patterns
    $goodBots = [
        'Googlebot',
        'Bingbot',
        'Slackbot',
        'Discordbot',
        'facebookexternalhit',
        'Twitterbot',
        'LinkedInBot',
        'WhatsApp'
    ];
    
    foreach ($goodBots as $bot) {
        if (stripos($userAgent, $bot) !== false) {
            return false; // Immediately allow good bots
        }
    }
    
    // Known bad bot patterns (only checked if NOT a good bot)
    $badBotPatterns = [
        '/crawler/i',
        '/spider/i',
        '/scraper/i',
        '/curl/i',
        '/wget/i',
        '/python-requests/i',
        '/python/i',
        '/go-http-client/i',
        '/masscan/i',
        '/nmap/i',
        '/nikto/i',
        '/sqlmap/i',
        '/acunetix/i',
        '/nessus/i',
        '/openvas/i',
        '/metasploit/i'
    ];
    
    foreach ($badBotPatterns as $pattern) {
        if (preg_match($pattern, $userAgent)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Check for common attack patterns in request
 */
function detectAttackPatterns() {
    $suspicious = false;
    $reason = '';
    
    // Check for SQL injection attempts
    $sqlPatterns = [
        '/union.*select/i',
        '/select.*from/i',
        '/insert.*into/i',
        '/delete.*from/i',
        '/drop.*table/i',
        '/update.*set/i',
        '/exec.*xp_/i',
        '/\'\s*or\s*\'1\'\s*=\s*\'1/i'
    ];
    
    $allInput = array_merge($_GET, $_POST, $_COOKIE);
    foreach ($allInput as $key => $value) {
        if (is_string($value)) {
            foreach ($sqlPatterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    return ['suspicious' => true, 'reason' => 'SQL Injection Attempt'];
                }
            }
        }
    }
    
    // Check for XSS attempts
    $xssPatterns = [
        '/<script/i',
        '/javascript:/i',
        '/onerror=/i',
        '/onload=/i',
        '/<iframe/i'
    ];
    
    foreach ($allInput as $key => $value) {
        if (is_string($value)) {
            foreach ($xssPatterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    return ['suspicious' => true, 'reason' => 'XSS Attempt'];
                }
            }
        }
    }
    
    // Check for path traversal
    if (preg_match('/\.\.[\/\\\\]/', $_SERVER['REQUEST_URI'] ?? '')) {
        return ['suspicious' => true, 'reason' => 'Path Traversal Attempt'];
    }
    
    // Check for excessive query string length
    if (strlen($_SERVER['QUERY_STRING'] ?? '') > 2048) {
        return ['suspicious' => true, 'reason' => 'Excessive Query String'];
    }
    
    return ['suspicious' => false, 'reason' => ''];
}

/**
 * Block request with appropriate response
 */
function blockRequest($reason = 'Rate limit exceeded', $statusCode = 429) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    header('Retry-After: 60');
    
    // Log the block
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = sprintf(
        "[%s] BLOCKED: IP=%s, Reason=%s, UA=%s, URI=%s\n",
        date('Y-m-d H:i:s'),
        getDDoSClientIP(),
        $reason,
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
    
    file_put_contents($logDir . '/ddos-blocks.log', $logEntry, FILE_APPEND);
    
    // Return JSON response
    echo json_encode([
        'error' => 'Access Denied',
        'message' => $reason,
        'status' => $statusCode,
        'timestamp' => time()
    ]);
    
    exit;
}

/**
 * Main DDoS protection check
 */
function runDDoSProtection() {
    // Skip protection for CLI commands
    if (php_sapi_name() === 'cli') {
        return true;
    }

    $ip = getDDoSClientIP();
    
    // Skip protection for localhost
    if (in_array($ip, ['127.0.0.1', '::1', 'localhost'])) {
        return true;
    }
    
    // 1. Check if from Cloudflare (if not, suspicious)
    // Disabled for now as it might block legitimate traffic
    // if (!isCloudflareRequest()) {
    //     blockRequest('Direct access not allowed', 403);
    // }
    
    // 2. Check for suspicious bots
    if (isSuspiciousBot()) {
        blockRequest('Suspicious bot detected', 403);
    }
    
    // 3. Check for attack patterns
    $attackCheck = detectAttackPatterns();
    if ($attackCheck['suspicious']) {
        blockRequest($attackCheck['reason'], 403);
    }
    
    // 4. Rate limiting
    $rateLimit = ddosCheckRateLimit($ip, 60, 60); // 60 requests per minute
    if (!$rateLimit['allowed']) {
        blockRequest('Rate limit exceeded. Please slow down.', 429);
    }
    
    // 5. Add security headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // 6. Add rate limit headers
    header('X-RateLimit-Limit: ' . $rateLimit['limit']);
    header('X-RateLimit-Remaining: ' . $rateLimit['remaining']);
    
    return true;
}

// Auto-run protection if this file is included
if (!defined('DDOS_PROTECTION_DISABLED')) {
    runDDoSProtection();
}
