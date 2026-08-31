<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$user = $_SESSION['user'];
$userRoles = json_decode($user['discord_roles'] ?? '[]', true);

$discordId = $user['discord_id'] ?? $user['id'];
$isOwner = in_array($discordId, OWNER_DISCORD_IDS);
$isAdmin = in_array($discordId, ADMIN_DISCORD_IDS);

// Check member role
$hasMemberRole = false;
if (defined('DISCORD_MEMBER_ROLE_ID') && DISCORD_MEMBER_ROLE_ID && DISCORD_MEMBER_ROLE_ID !== 'YOUR_MEMBER_ROLE_ID_HERE') {
    $hasMemberRole = in_array(DISCORD_MEMBER_ROLE_ID, $userRoles);
} else {
    $hasMemberRole = true; // Not configured
}

echo json_encode([
    'username' => $user['username'],
    'discord_id' => $discordId,
    'configured_member_role_id' => DISCORD_MEMBER_ROLE_ID,
    'your_role_ids' => $userRoles,
    'has_member_role' => $hasMemberRole,
    'is_owner' => $isOwner,
    'is_admin' => $isAdmin,
    'should_have_access' => ($hasMemberRole || $isOwner || $isAdmin),
    'role_count' => count($userRoles)
], JSON_PRETTY_PRINT);
