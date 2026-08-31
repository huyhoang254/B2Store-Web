<?php
/**
 * Discord Webhook Notification System
 * Sends beautiful embeds to Discord when scripts are uploaded/updated
 */

/**
 * Send a Discord webhook notification for a new script
 * 
 * @param array $scriptData Script information
 * @param string $type 'new' or 'update'
 * @return bool Success status
 */
function sendDiscordScriptNotification($scriptData, $type = 'new') {
    if (!defined('DISCORD_RELEASES_WEBHOOK_URL') || empty(DISCORD_RELEASES_WEBHOOK_URL) || DISCORD_RELEASES_WEBHOOK_URL === 'YOUR_RELEASES_WEBHOOK_URL_HERE') {
        error_log('Discord releases webhook URL not configured');
        return false;
    }
    
    // Determine embed color based on type
    $color = $type === 'new' ? 0x43B581 : 0xFAA61A; // Green for new, Orange for update
    
    // Spam detection - check for suspicious patterns
    $isSuspicious = false;
    $suspiciousReasons = [];
    
    // Check for excessive links in description
    if (substr_count($scriptData['description'], 'http') > 3) {
        $isSuspicious = true;
        $suspiciousReasons[] = 'Multiple links in description';
    }
    
    // Check for common spam keywords
    $spamKeywords = ['free money', 'click here', 'buy now', 'limited time', 'act now', 'discount'];
    foreach ($spamKeywords as $keyword) {
        if (stripos($scriptData['description'], $keyword) !== false) {
            $isSuspicious = true;
            $suspiciousReasons[] = "Spam keyword: $keyword";
            break;
        }
    }
    
    // If suspicious, log it and change embed color to red
    if ($isSuspicious) {
        error_log("Suspicious script upload detected: " . $scriptData['title'] . " - Reasons: " . implode(', ', $suspiciousReasons));
        $color = 0xFF0000; // Red for suspicious
    }
    
    // Build the embed
    $embed = [
        'author' => [
            'name' => 'TC Hub - New Script Release',
            'icon_url' => 'https://i.imgur.com/FWJfXEp.png', // Author icon (top-left)
            'url' => 'https://tchub.shop'
        ],
        'title' => ($isSuspicious ? '⚠️ Suspicious Upload Detected!' : ($type === 'new' ? '🆕 New Script Released!' : '🔄 Script Updated!')),
        'description' => "**{$scriptData['title']}**\n\n{$scriptData['description']}",
        'color' => $color,
        'fields' => [
            [
                'name' => '📜 Script Name',
                'value' => $scriptData['title'],
                'inline' => false
            ],
            [
                'name' => '📁 Category',
                'value' => $scriptData['category_name'] ?? 'Unknown',
                'inline' => true
            ],
            [
                'name' => '👤 Author',
                'value' => $scriptData['author_name'] ?? 'Unknown',
                'inline' => true
            ]
        ],
        'footer' => [
            'text' => 'TC Hub • ' . date('m/d/Y g:i A'),
            'icon_url' => 'https://i.imgur.com/FWJfXEp.png', // Footer icon (added comma here)
            'url' => 'https://tchub.shop'
        ],
        'timestamp' => date('c')
    ];
    
    // Add large image if available
    error_log("WEBHOOK DEBUG: Checking image URL...");
    error_log("WEBHOOK DEBUG: thumbnail_url value: " . var_export($scriptData['thumbnail_url'] ?? 'NOT SET', true));
    
    if (!empty($scriptData['thumbnail_url'])) {
        error_log("WEBHOOK DEBUG: Image URL is not empty");
        
        if (filter_var($scriptData['thumbnail_url'], FILTER_VALIDATE_URL)) {
            $embed['image'] = [
                'url' => $scriptData['thumbnail_url']
            ];
            error_log("✅ WEBHOOK DEBUG: Image URL added to embed: " . $scriptData['thumbnail_url']);
        } else {
            error_log("❌ WEBHOOK DEBUG: Image URL is NOT a valid URL: " . $scriptData['thumbnail_url']);
        }
    } else {
        error_log("❌ WEBHOOK DEBUG: Image URL is empty or not provided");
    }
    
    // Add suspicious warning if detected
    if ($isSuspicious) {
        $embed['fields'][] = [
            'name' => '⚠️ Warning',
            'value' => 'This upload has been flagged as potentially suspicious: ' . implode(', ', $suspiciousReasons),
            'inline' => false
        ];
    }
    
    // Add links as clickable fields
    if (!empty($scriptData['youtube_url'])) {
        $embed['fields'][] = [
            'name' => '📺 YouTube Video',
            'value' => "[Watch Preview]({$scriptData['youtube_url']})",
            'inline' => true
        ];
    }
    
    if (!empty($scriptData['tebex_url'])) {
        $embed['fields'][] = [
            'name' => '🛒 Tebex Store',
            'value' => "[View Product]({$scriptData['tebex_url']})",
            'inline' => true
        ];
    }
    
    // Add view on site link
    $scriptUrl = "https://tchub.shop/dashboard.php?script=" . ($scriptData['id'] ?? '');
    $embed['fields'][] = [
        'name' => '🌐 View on Site',
        'value' => "[Click here]($scriptUrl)",
        'inline' => true
    ];
    
    // Build the webhook payload
    $payload = [
        'username' => 'TC Hub',
        'avatar_url' => 'https://i.imgur.com/FWJfXEp.png', // Bot profile picture
        'embeds' => [$embed]
    ];
    
    // Log the attempt
    error_log("Attempting to send Discord webhook for script: " . $scriptData['title']);
    
    // Send the webhook
    $result = sendDiscordWebhook($payload);
    
    if ($result) {
        error_log("Discord webhook sent successfully for script ID: " . ($scriptData['id'] ?? 'unknown'));
    } else {
        error_log("Discord webhook FAILED for script ID: " . ($scriptData['id'] ?? 'unknown'));
    }
    
    return $result;
}

/**
 * Send raw webhook data to Discord
 * 
 * @param array $payload Webhook payload
 * @return bool Success status
 */
function sendDiscordWebhook($payload) {
    $webhookUrl = DISCORD_RELEASES_WEBHOOK_URL;
    
    // Add wait=true to get the message ID back
    $webhookUrl .= '?wait=true';
    
    $ch = curl_init($webhookUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        error_log("Discord webhook sent successfully");
        
        // Parse response to get message ID
        $responseData = json_decode($response, true);
        if (isset($responseData['id'])) {
            $messageId = $responseData['id'];
            error_log("Discord message ID: $messageId");
            
            // Store message ID in database for later deletion
            try {
                $db = getDB();
                $stmt = $db->prepare("
                    INSERT INTO discord_webhook_messages (message_id, webhook_url, created_at)
                    VALUES (?, ?, NOW())
                ");
                $stmt->execute([$messageId, DISCORD_RELEASES_WEBHOOK_URL]);
                error_log("Stored Discord message ID for auto-deletion");
            } catch (Exception $e) {
                error_log("Failed to store Discord message ID: " . $e->getMessage());
            }
        }
        
        return true;
    } else {
        error_log("Discord webhook failed: HTTP $httpCode - $response");
        return false;
    }
}

/**
 * Send a test notification to verify webhook is working
 * 
 * @return bool Success status
 */
function sendTestWebhookNotification() {
    $testData = [
        'id' => 999,
        'title' => '🧪 Test Script - Webhook System Active',
        'description' => 'This is a test notification to verify your Discord webhook is working correctly!',
        'category_name' => 'System Test',
        'author_name' => 'TC Hub Bot',
        'thumbnail_url' => 'https://i.imgur.com/FWJfXEp.png'
    ];
    
    return sendDiscordScriptNotification($testData, 'new');
}
