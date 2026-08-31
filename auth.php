<?php
require_once 'config.php';

// Generate random state for CSRF protection
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Build Discord OAuth URL
$params = [
    'client_id' => DISCORD_CLIENT_ID,
    'redirect_uri' => DISCORD_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'identify email guilds.members.read',
    'state' => $state
];

$authUrl = DISCORD_OAUTH_URL . '?' . http_build_query($params);

// Redirect to Discord
header('Location: ' . $authUrl);
exit;

