<?php
/**
 * Quick Role ID Finder
 * Shows your Discord roles so you can verify the Member role ID
 */

require_once 'config.php';

// Simple display
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Role ID Checker</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #2c2f33;
            color: #fff;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #23272a;
            padding: 30px;
            border-radius: 10px;
        }
        h1 { color: #7289da; }
        .role {
            background: #2c2f33;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            border-left: 4px solid #7289da;
        }
        .role-id {
            font-family: 'Courier New', monospace;
            background: #1e2124;
            padding: 5px 10px;
            border-radius: 3px;
            display: inline-block;
            margin: 5px 0;
        }
        .match {
            background: #43b581;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            margin-left: 10px;
        }
        .config {
            background: #1e2124;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .error {
            background: #f04747;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .success {
            background: #43b581;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        code {
            background: #1e2124;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .copy-btn {
            background: #7289da;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            margin-left: 10px;
        }
        .copy-btn:hover {
            background: #5b6eae;
        }
    </style>
</head>
<body>
<div class="container">

<h1>🔍 Role ID Checker</h1>

<?php
if (!isset($_SESSION['user'])) {
    echo '<div class="error">❌ Not logged in. <a href="auth.php" style="color: white;">Click here to login</a></div>';
    exit;
}

$user = $_SESSION['user'];
$userRoles = json_decode($user['discord_roles'] ?? '[]', true);

// Check if user is Owner or Admin
$discordId = $user['discord_id'] ?? $user['id'];
$isOwner = in_array($discordId, OWNER_DISCORD_IDS);
$isAdmin = in_array($discordId, ADMIN_DISCORD_IDS);

echo '<h2>⚙️ Configuration</h2>';
echo '<div class="config">';
echo '<strong>Expected Member Role ID:</strong><br>';
echo '<span class="role-id">' . DISCORD_MEMBER_ROLE_ID . '</span>';

if ($isOwner || $isAdmin) {
    echo '<br><br>';
    echo '<div class="success" style="margin-top: 10px;">';
    echo '<strong>👑 PRIVILEGED ACCOUNT</strong><br>';
    echo 'You are an <strong>' . ($isOwner ? 'OWNER' : 'ADMIN') . '</strong><br>';
    echo '✅ You can login WITHOUT the member role!';
    echo '</div>';
}

echo '</div>';

echo '<h2>🎭 Your Current Discord Roles</h2>';

if (empty($userRoles)) {
    echo '<div class="error">';
    echo '<strong>❌ No roles found!</strong><br><br>';
    echo 'This means:<br>';
    echo '• You might not be in the Discord server<br>';
    echo '• OR the Discord API couldn\'t fetch your guild member data<br>';
    echo '• OR you only have @everyone (which doesn\'t appear in the API)<br><br>';
    echo '<strong>To fix:</strong><br>';
    echo '1. Make sure you\'re in the Discord server<br>';
    echo '2. Logout and login again<br>';
    echo '3. Make sure the Discord OAuth has the <code>guilds.members.read</code> scope<br>';
    echo '</div>';
} else {
    echo '<p>Found <strong>' . count($userRoles) . '</strong> role(s):</p>';
    
    $foundMemberRole = false;
    
    foreach ($userRoles as $index => $roleId) {
        $isConfiguredRole = ($roleId === DISCORD_MEMBER_ROLE_ID);
        $isVipRole = ($roleId === DISCORD_VIP_ROLE_ID);
        
        if ($isConfiguredRole) {
            $foundMemberRole = true;
        }
        
        echo '<div class="role">';
        echo '<strong>Role #' . ($index + 1) . '</strong><br>';
        echo '<span class="role-id">' . $roleId . '</span>';
        
        if ($isConfiguredRole) {
            echo '<span class="match">✅ THIS IS YOUR MEMBER ROLE</span>';
        }
        if ($isVipRole) {
            echo '<span class="match" style="background: #f1c40f; color: #000;">👑 VIP ROLE</span>';
        }
        
        echo '<button class="copy-btn" onclick="navigator.clipboard.writeText(\'' . $roleId . '\'); this.innerHTML=\'✅ Copied!\';">Copy ID</button>';
        echo '</div>';
    }
    
    echo '<hr>';
    
    if ($foundMemberRole) {
        echo '<div class="success">';
        echo '<strong>✅ SUCCESS!</strong><br><br>';
        echo 'You HAVE the configured Member role!<br>';
        echo 'Member Role ID: <code>' . DISCORD_MEMBER_ROLE_ID . '</code><br><br>';
        echo '<strong>You should be able to access the site.</strong><br><br>';
        echo 'If you\'re still being blocked:<br>';
        echo '1. Logout: <a href="logout.php" style="color: white;">Click here</a><br>';
        echo '2. Login again: <a href="auth.php" style="color: white;">Click here</a><br>';
        echo '</div>';
    } else {
        echo '<div class="error">';
        echo '<strong>❌ MEMBER ROLE NOT FOUND</strong><br><br>';
        echo 'The role ID in your config.php (<code>' . DISCORD_MEMBER_ROLE_ID . '</code>) does NOT match any of your current roles.<br><br>';
        echo '<strong>To fix:</strong><br>';
        echo '1. Copy one of the role IDs above (probably your MEMBERS role)<br>';
        echo '2. Edit config.php line 18<br>';
        echo '3. Replace the current ID with the correct one<br><br>';
        echo '<strong>OR</strong> set it to <code>null</code> to disable member role checking.';
        echo '</div>';
    }
}

echo '<h2>📋 Full User Data</h2>';
echo '<div class="config">';
echo '<strong>Discord ID:</strong> ' . ($user['discord_id'] ?? $user['id']) . '<br>';
echo '<strong>Username:</strong> ' . $user['username'] . '<br>';
echo '<strong>Has VIP:</strong> ' . ($user['has_vip_role'] ? 'Yes' : 'No') . '<br>';
echo '</div>';

echo '<hr>';
echo '<p><a href="dashboard.php" style="color: #7289da;">← Back to Dashboard</a> | ';
echo '<a href="logout.php" style="color: #7289da;">Logout</a></p>';
?>

</div>
</body>
</html>
