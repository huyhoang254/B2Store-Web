<?php
require_once 'config.php';

// Must be logged in to link Discord
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$userDbId = $user['db_id'] ?? 0;

// Check if user already has a linked Discord account
$db = getDB();
$stmt = $db->prepare("SELECT discord_id FROM users WHERE id = ?");
$stmt->execute([$userDbId]);
$currentDiscordId = $stmt->fetchColumn();

if (!empty($currentDiscordId)) {
    // Already permanently linked
    header('Location: profile.php?tab=discord&error=already_has_discord');
    exit;
}

// Generate random state for CSRF protection
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;
$_SESSION['discord_link_user_id'] = $userDbId;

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
