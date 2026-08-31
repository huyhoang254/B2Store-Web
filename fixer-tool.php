<?php
require_once 'config.php';

// Must be logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$discordId = $user['discord_id'] ?? $user['id'] ?? '';
$userDbId = (int) ($user['db_id'] ?? 0);
$isOwner = defined('OWNER_DISCORD_IDS') && in_array($discordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || (defined('ADMIN_DISCORD_IDS') && in_array($discordId, ADMIN_DISCORD_IDS));
$isVip = !empty($user['has_vip_role']);
$isBooster = !empty($user['has_booster_role']);
$subscriptionActive = false;
$userCredits = 0;
$userWeeklyQuota = 1;

if ($discordId) {
    try {
        $db = getDB();
        $dbUser = $db->prepare("SELECT id, credits, weekly_quota, subscription_ends_at FROM users WHERE discord_id = ?");
        $dbUser->execute([$discordId]);
        $userRow = $dbUser->fetch();
        if ($userRow) {
            $userDbId = (int) $userRow['id'];
            $_SESSION['user']['db_id'] = $userDbId;
            $userCredits = (int) ($userRow['credits'] ?? 0);
            $userWeeklyQuota = (int) ($userRow['weekly_quota'] ?? 1);

            if (!empty($userRow['subscription_ends_at'])) {
                if (new DateTime() < new DateTime($userRow['subscription_ends_at'])) {
                    $subscriptionActive = true;
                }
            }
        }
    } catch (Throwable $e) {
    }
}

$hasUnlimited = $isOwner || $isAdmin || $subscriptionActive;

if ($isVip) {
    $userWeeklyQuota = max($userWeeklyQuota, 5);
} elseif ($isBooster) {
    $userWeeklyQuota = max($userWeeklyQuota, 2);
}

$weeklyUsed = 0;
if ($userDbId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM fixer_jobs
            WHERE user_id = ? AND created_at >= NOW() - INTERVAL 7 DAY
              AND status IN ('done','processing','queued')
        ");
        $stmt->execute([$userDbId]);
        $weeklyUsed = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
    }
}
$quotaReached = !$hasUnlimited && $weeklyUsed >= $userWeeklyQuota && $userCredits <= 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>3D Vertex Fixer — TC Hub</title>
    <meta name="description" content="Fix out-of-date or broken 3D models (ydr, yft, ydd) for FiveM easily.">
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --bg: #0c0c0f;
            --surface: #111115;
            --border: rgba(255, 255, 255, 0.07);
            --accent: #ffffff;
            --accent2: #cccccc;
            --green: #10b981;
            --red: #ef4444;
            --text: #f0f0f8;
            --muted: #52525b;
            --radius: 18px;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            min-height: 100vh;
            color: var(--text);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 1rem 5rem;
        }

        /* ── Top bar ── */
        .topbar {
            width: 100%;
            max-width: 860px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.5rem 0 1rem;
        }

        .back-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.1rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 50px;
            color: var(--muted);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .back-btn:hover {
            color: var(--text);
            background: rgba(255, 255, 255, 0.07);
        }

        /* ── Hero ── */
        .hero {
            width: 100%;
            max-width: 860px;
            text-align: center;
            padding: 2rem 0 2.5rem;
        }

        .hero-icon {
            width: 68px;
            height: 68px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            color: #fff;
            margin: 0 auto 1.1rem;
            box-shadow: 0 0 50px rgba(255,255,255,0.4);
            animation: glow-pulse 3s ease-in-out infinite;
        }

        @keyframes glow-pulse {

            0%,
            100% {
                box-shadow: 0 0 40px rgba(255,255,255,0.35);
            }

            50% {
                box-shadow: 0 0 70px rgba(255,255,255,0.6);
            }
        }

        .hero h1 {
            font-size: clamp(1.5rem, 4vw, 2.2rem);
            font-weight: 800;
            background: linear-gradient(135deg, #fef3c7, var(--accent2), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .hero p {
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 0.4rem;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            margin-top: 0.75rem;
            padding: 0.28rem 0.9rem;
            border-radius: 50px;
            font-size: 0.76rem;
            font-weight: 600;
        }

        /* ── Wizard stepper ── */
        .wizard-wrap {
            width: 100%;
            max-width: 860px;
        }

        .stepper {
            display: flex;
            align-items: center;
            gap: 0;
            margin-bottom: 2.5rem;
            width: 100%;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.45rem;
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .step-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.12);
            background: var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--muted);
            transition: all 0.35s ease;
            position: relative;
            z-index: 2;
        }

        .step-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--muted);
            transition: color 0.35s;
        }

        .step.active .step-circle {
            background: var(--accent);
            border-color: var(--accent);
            color: #000;
            box-shadow: 0 0 0 4px rgba(255,255,255,0.2);
        }

        .step.active .step-label {
            color: var(--accent2);
        }

        .step.done .step-circle {
            background: var(--green);
            border-color: var(--green);
            color: #fff;
        }

        .step.done .step-label {
            color: var(--green);
        }

        .step-line {
            flex: 1;
            height: 2px;
            background: rgba(255, 255, 255, 0.08);
            position: relative;
            margin-bottom: 1.6rem;
        }

        .step-line .step-line-fill {
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0%;
            background: var(--green);
            transition: width 0.5s ease;
        }

        .step-line.done .step-line-fill {
            width: 100%;
        }

        /* ── Panel card ── */
        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-top-color: rgba(255, 255, 255, 0.11);
            border-radius: var(--radius);
            overflow: hidden;
            animation: slide-up 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        @keyframes slide-up {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .panel-head {
            padding: 1.75rem 2rem 1.25rem;
            border-bottom: 1px solid var(--border);
        }

        .panel-head h2 {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .panel-head p {
            font-size: 0.82rem;
            color: var(--muted);
            margin-top: 0.2rem;
        }

        .panel-body {
            padding: 1.75rem 2rem 2rem;
        }

        /* ── Quota bar ── */
        .quota-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 0.85rem 1.2rem;
            background: rgba(255, 255, 255, 0.025);
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.83rem;
        }

        .quota-bar a.upgrade-btn {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 1rem;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 50px;
            color: #cccccc;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s;
        }

        .quota-bar a.upgrade-btn:hover {
            background: rgba(255,255,255,0.2);
        }

        /* ── Drop zone ── */
        .drop-zone {
            border: 2px dashed rgba(255,255,255,0.3);
            border-radius: 14px;
            padding: 2.2rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s;
            position: relative;
            margin-bottom: 1.5rem;
        }

        .drop-zone:hover,
        .drop-zone.drag-over {
            border-color: rgba(255,255,255,0.7);
            background: rgba(255,255,255,0.04);
        }

        .drop-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        .drop-icon {
            font-size: 2.2rem;
            color: var(--accent);
            margin-bottom: 0.7rem;
            display: block;
        }

        .drop-title {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .drop-hint {
            font-size: 0.76rem;
            color: var(--muted);
            margin-top: 0.25rem;
        }

        .drop-selected {
            display: none;
            margin-top: 0.85rem;
            padding: 0.55rem 1rem;
            background: rgba(16, 185, 129, 0.08);
            border: 1px solid rgba(16, 185, 129, 0.25);
            border-radius: 9px;
            font-size: 0.8rem;
            color: var(--green);
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
        }

        /* ── Section divider ── */
        .or-divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--muted);
            font-size: 0.75rem;
            font-weight: 600;
            margin: 0.25rem 0 1rem;
        }

        .or-divider::before,
        .or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* ── Fields ── */
        .fields-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 600px) {
            .fields-grid {
                grid-template-columns: 1fr;
            }
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }

        .field label {
            font-size: 0.76rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.5);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .field label .req {
            color: var(--accent);
            margin-left: 0.2rem;
        }

        .input-wrap {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 11px;
            padding: 0.75rem 1rem;
            gap: 0.6rem;
            transition: all 0.2s;
        }

        .input-wrap:focus-within {
            border-color: rgba(255,255,255,0.5);
            background: rgba(255,255,255,0.04);
            box-shadow: 0 0 0 3px rgba(255,255,255,0.08);
        }

        .input-wrap i {
            color: var(--muted);
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .input-wrap:focus-within i {
            color: var(--accent);
        }

        .input-wrap input {
            background: transparent;
            border: none;
            outline: none;
            color: var(--text);
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.84rem;
            width: 100%;
        }

        .input-wrap input::placeholder {
            color: var(--muted);
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
        }

        .eye-btn {
            background: none;
            border: none;
            color: var(--muted);
            cursor: pointer;
            padding: 0;
            font-size: 0.82rem;
        }

        .field-hint {
            font-size: 0.73rem;
            color: var(--muted);
            margin-top: 0.1rem;
        }

        /* ── Submit & action buttons ── */
        .submit-btn {
            width: 100%;
            margin-top: 1.5rem;
            padding: 0.95rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            color: #000;
            border: none;
            border-radius: 13px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            transition: all 0.3s;
            letter-spacing: 0.3px;
            position: relative;
            overflow: hidden;
        }

        .submit-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            transform: translateX(-100%);
            transition: transform 0.5s;
        }

        .submit-btn:hover::after {
            transform: translateX(100%);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(255,255,255,0.4);
        }

        .submit-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .quota-block {
            margin-top: 1rem;
            padding: 0.9rem 1.1rem;
            background: rgba(239, 68, 68, 0.07);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 11px;
            font-size: 0.83rem;
            color: #f87171;
            text-align: center;
        }

        .quota-block a {
            color: #cccccc;
            font-weight: 600;
        }

        /* ── Spinner ── */
        .spinner {
            width: 17px;
            height: 17px;
            border: 2.5px solid rgba(0, 0, 0, 0.25);
            border-top-color: #000;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: none;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* ── Info pills ── */
        .info-pills {
            display: flex;
            justify-content: center;
            gap: 1.25rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--border);
        }

        .info-pill {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.75rem;
            color: var(--muted);
        }

        .info-pill i {
            color: var(--accent);
            font-size: 0.8rem;
        }

        /* ── Progress / Done panels ── */
        #step2Panel,
        #step3Panel {
            display: none;
        }

        .status-bar {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.8rem 1.1rem;
            border-radius: 11px;
            border: 1px solid transparent;
            font-size: 0.86rem;
            font-weight: 600;
            margin-bottom: 1.2rem;
            transition: all 0.3s;
        }

        .status-bar.queued {
            background: rgba(255,255,255,0.08);
            border-color: rgba(255,255,255,0.25);
            color: var(--accent2);
        }

        .status-bar.processing {
            background: rgba(255,255,255,0.08);
            border-color: rgba(255,255,255,0.25);
            color: var(--accent2);
        }

        .status-bar.done {
            background: rgba(16, 185, 129, 0.08);
            border-color: rgba(16, 185, 129, 0.3);
            color: var(--green);
        }

        .status-bar.error {
            background: rgba(239, 68, 68, 0.08);
            border-color: rgba(239, 68, 68, 0.25);
            color: var(--red);
        }

        .log-terminal {
            background: #090909;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 12px;
            padding: 1rem 1.1rem;
            height: 210px;
            overflow-y: auto;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.74rem;
            line-height: 1.75;
            color: #7dd3fc;
        }

        .log-terminal::-webkit-scrollbar {
            width: 5px;
        }

        .log-terminal::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.25);
            border-radius: 3px;
        }

        .log-line {
            display: block;
        }

        .log-line.ok {
            color: #4ade80;
        }

        .log-line.error {
            color: #f87171;
        }

        .log-line.warn {
            color: #cccccc;
        }

        .log-line.brute {
            color: #cccccc;
        }

        .log-line.done {
            color: #34d399;
            font-weight: 700;
        }

        .log-line.start {
            color: var(--accent);
        }

        .log-line.info {
            color: #7dd3fc;
        }

        /* ── Step 3 done card ── */
        .done-card {
            text-align: center;
            padding: 2rem 1.5rem;
        }

        .done-icon {
            width: 72px;
            height: 72px;
            background: rgba(16, 185, 129, 0.12);
            border: 2px solid rgba(16, 185, 129, 0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: var(--green);
            margin: 0 auto 1.1rem;
            animation: scale-in 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        @keyframes scale-in {
            from {
                transform: scale(0.4);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .done-card h2 {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .done-card p {
            font-size: 0.85rem;
            color: var(--muted);
            margin-top: 0.35rem;
        }

        .dl-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            width: 100%;
            margin-top: 1.5rem;
            padding: 0.95rem;
            background: linear-gradient(135deg, var(--green), #059669);
            color: #fff;
            border: none;
            border-radius: 13px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .dl-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(16, 185, 129, 0.35);
        }

        .reset-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            margin-top: 0.75rem;
            padding: 0.65rem;
            background: transparent;
            border: 1px solid var(--border);
            border-radius: 11px;
            color: var(--muted);
            font-size: 0.83rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .reset-btn:hover {
            background: rgba(255, 255, 255, 0.04);
            color: var(--text);
        }

        .error-box {
            display: none;
            margin-top: 1rem;
            padding: 1rem 1.1rem;
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 11px;
            font-size: 0.83rem;
            color: #f87171;
        }

        /* ── How-to accordion ── */
        details.howto {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 0.6rem 1rem;
            cursor: pointer;
            margin-top: 0.5rem;
            font-size: 0.79rem;
        }

        details.howto summary {
            font-weight: 600;
            color: var(--accent2);
            font-size: 0.79rem;
            outline: none;
            user-select: none;
        }

        details.howto ol {
            margin: 0.7rem 0 0.2rem 1.3rem;
            line-height: 1.75;
            color: rgba(255, 255, 255, 0.8);
        }
    </style>
    <link rel="stylesheet" href="css/theme.css?v=1">
    <script>(function(){var t=localStorage.getItem('tcTheme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script></head>

<body>

    <!-- Top bar -->
    <div class="topbar">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <?php if ($hasUnlimited): ?>
            <span class="badge"
                style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);color:#10b981;">
                <i class="fas fa-infinity"></i> Unlimited Access
            </span>
        <?php else: ?>
            <span class="badge"
                style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.25);color:#cccccc;">
                <i class="fas fa-calendar-week"></i>
                <?= $weeklyUsed ?>/<?= $userWeeklyQuota ?> used this week
            </span>
        <?php endif; ?>
    </div>

    <!-- Hero -->
    <div class="hero">
        <div class="hero-icon"><i class="fas fa-cube"></i></div>
        <h1>3D Vertex Fixer</h1>
        <p>Fix your out-of-date or broken FiveM 3D models automatically (.ydr, .ydd, .yft)</p>
    </div>

    <!-- Wizard -->
    <div class="wizard-wrap">

        <!-- Stepper -->
        <div class="stepper" id="stepper">
            <div class="step active" id="s1">
                <div class="step-circle" id="sc1">1</div>
                <span class="step-label">Upload</span>
            </div>
            <div class="step-line" id="sl1">
                <div class="step-line-fill"></div>
            </div>
            <div class="step" id="s2">
                <div class="step-circle" id="sc2">2</div>
                <span class="step-label">Processing</span>
            </div>
            <div class="step-line" id="sl2">
                <div class="step-line-fill"></div>
            </div>
            <div class="step" id="s3">
                <div class="step-circle" id="sc3">3</div>
                <span class="step-label">Download</span>
            </div>
        </div>

        <!-- ── Step 1: Upload ─────────────────────────────── -->
        <div class="panel" id="step1Panel">
            <div class="panel-head">
                <h2>Upload Models</h2>
                <p>Provide your ZIP containing models to begin</p>
            </div>
            <div class="panel-body">

                <?php if (!$hasUnlimited): ?>
                    <div class="quota-bar">
                        <span><i class="fas fa-calendar-week" style="color:var(--accent);margin-right:0.4rem;"></i>
                            Weekly quota: <strong
                                style="color:<?= $weeklyUsed >= $userWeeklyQuota ? '#ef4444' : '#10b981' ?>">
                                <?= $weeklyUsed ?> / <?= $userWeeklyQuota ?>
                            </strong> used
                            <?php if ($userCredits > 0): ?>
                                <span style="font-weight:600; margin-left: 12px; color: #cccccc;"><i class="fas fa-coins"
                                        style="margin-right:0.3rem;"></i> <?= $userCredits ?>
                                    Credit<?= $userCredits == 1 ? '' : 's' ?></span>
                            <?php endif; ?>
                        </span>
                        <a href="<?= DISCORD_INVITE_URL ?>" target="_blank" class="upgrade-btn">
                            <i class="fas fa-crown"></i> Get VIP — Unlimited
                        </a>
                    </div>
                <?php endif; ?>

                <form id="decryptForm">
                    <!-- Drop zone -->
                    <div class="drop-zone" id="dropZone">
                        <input type="file" id="resourcesFile" name="resources" accept=".zip">
                        <i class="fas fa-file-zipper drop-icon" id="dropIcon"></i>
                        <div class="drop-title">Drop your .zip here or click to browse</div>
                        <div class="drop-hint">Must contain one or more folders with <code
                                style="font-family:monospace;color:#a5b4fc;">.ydr, .ydd, .yft</code> files</div>
                        <div class="drop-selected" id="dropSelected">
                            <i class="fas fa-check-circle"></i>
                            <span id="dropFileName"></span>
                        </div>
                    </div>

                    <?php if ($quotaReached): ?>
                        <div class="quota-block">
                            <i class="fas fa-ban" style="margin-right:0.4rem;"></i>
                            You've used your free decryption this week. Come back next week or
                            <a href="<?= DISCORD_INVITE_URL ?>" target="_blank">upgrade to VIP</a> for unlimited!
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="submit-btn" id="submitBtn" <?= $quotaReached ? 'disabled' : '' ?>>
                        <div class="spinner" id="submitSpinner"></div>
                        <i class="fas fa-bolt" id="submitIcon"></i>
                        <span id="submitText">Start Fixing Models</span>
                    </button>
                </form>

                <div class="info-pills">
                    <span class="info-pill"><i class="fas fa-cubes"></i> YDR/YDD/YFT Support</span>
                    <span class="info-pill"><i class="fas fa-tachometer-alt"></i> Native Addon Pipeline</span>
                    <span class="info-pill"><i class="fas fa-trash-alt"></i> Auto-Cleaned After Download</span>
                </div>
            </div>
        </div>

        <!-- ── Step 2: Processing ──────────────────────────── -->
        <div class="panel" id="step2Panel">
            <div class="panel-head">
                <h2 id="progressTitle">Fixing 3D Models...</h2>
                <p id="progressSub">Please wait while your models are being fixed</p>
            </div>
            <div class="panel-body">
                <div class="status-bar processing" id="statusBar">
                    <i class="fas fa-hourglass-half" id="statusIcon"></i>
                    <span id="statusText">Queued — starting soon...</span>
                </div>
                <div class="log-terminal" id="logTerminal">
                    <span class="log-line info">Waiting for service response...</span>
                </div>
                <div class="error-box" id="errorMsg"></div>
                <button class="reset-btn" id="resetBtn" onclick="resetTool()" style="display:none;margin-top:1rem;">
                    <i class="fas fa-redo"></i> Try Again
                </button>
            </div>
        </div>

        <!-- ── Step 3: Download ────────────────────────────── -->
        <div class="panel" id="step3Panel">
            <div class="panel-body">
                <div class="done-card">
                    <div class="done-icon"><i class="fas fa-check"></i></div>
                    <h2>Model Fix Complete!</h2>
                    <p>Your output ZIP is ready — download it before it expires</p>
                    <a class="dl-btn" id="downloadBtn" href="#">
                        <i class="fas fa-download"></i> Download Fixed Models ZIP
                    </a>
                    <button class="reset-btn" onclick="resetTool()">
                        <i class="fas fa-redo"></i> Fix Another Archive
                    </button>
                </div>
            </div>
        </div>

    </div>

    <script>
        // ── State ──────────────────────────────────────────────────────────────────
        let sessionId = null;
        let pollInterval = null;
        let lastLogCount = 0;
        let currentStep = 1;

        // ── Stepper ────────────────────────────────────────────────────────────────
        function goStep(n) {
            currentStep = n;
            [1, 2, 3].forEach(i => {
                const s = document.getElementById('s' + i);
                s.classList.remove('active', 'done');
                if (i < n) s.classList.add('done');
                else if (i === n) s.classList.add('active');

                // circles
                const sc = document.getElementById('sc' + i);
                if (i < n) sc.innerHTML = '<i class="fas fa-check" style="font-size:0.8rem;"></i>';
                else sc.textContent = i;
            });

            // lines
            [1, 2].forEach(i => {
                const sl = document.getElementById('sl' + i);
                if (i < n) sl.classList.add('done');
                else sl.classList.remove('done');
            });

            // panels
            document.getElementById('step1Panel').style.display = n === 1 ? 'block' : 'none';
            document.getElementById('step2Panel').style.display = n === 2 ? 'block' : 'none';
            document.getElementById('step3Panel').style.display = n === 3 ? 'block' : 'none';
        }

        // ── Drop zone ──────────────────────────────────────────────────────────────
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('resourcesFile');

        dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
        dropZone.addEventListener('drop', e => {
            e.preventDefault(); dropZone.classList.remove('drag-over');
            const files = e.dataTransfer.files;
            if (files.length && files[0].name.endsWith('.zip')) {
                const dt = new DataTransfer(); dt.items.add(files[0]);
                fileInput.files = dt.files;
                setFile(files[0]);
            }
        });
        fileInput.addEventListener('change', () => { if (fileInput.files.length) setFile(fileInput.files[0]); });
        function setFile(file) {
            const size = (file.size / 1024 / 1024).toFixed(2);
            document.getElementById('dropFileName').textContent = `${file.name}  (${size} MB)`;
            document.getElementById('dropSelected').style.display = 'flex';
            const ic = document.getElementById('dropIcon');
            ic.className = 'fas fa-circle-check drop-icon';
            ic.style.color = 'var(--green)';
        }

        // ── Eye toggle ─────────────────────────────────────────────────────────────
        function toggleVis(inputId, iconId) {
            const inp = document.getElementById(inputId);
            const ico = document.getElementById(iconId);
            if (inp.type === 'password') { inp.type = 'text'; ico.className = 'far fa-eye-slash'; }
            else { inp.type = 'password'; ico.className = 'far fa-eye'; }
        }

        // ── Submit ─────────────────────────────────────────────────────────────────
        document.getElementById('decryptForm').addEventListener('submit', async e => {
            e.preventDefault();
            const file = fileInput.files[0];

            if (!file) { alert('Please select a ZIP file.'); return; }

            setSubmitting(true);
            try {
                const fd = new FormData();
                fd.append('resources', file);

                const resp = await fetch('api/fixer-submit.php', { method: 'POST', body: fd });
                const rawText = await resp.text();

                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (jsonErr) {
                    // If it's not JSON, it means Nginx, Plesk, or Cloudflare intercepted it
                    console.error("Raw response:", rawText);

                    // Show a clean error with the first 100 characters of the HTML to identify the error type
                    let type = "Unknown Error";
                    if (rawText.includes("413")) type = "File Too Large (413)";
                    else if (rawText.includes("403") || rawText.includes("Forbidden")) type = "Firewall Blocked Request (403)";
                    else if (rawText.includes("502") || rawText.includes("Bad Gateway")) type = "Server Gateway Error (502)";

                    throw new Error(`${type} — The server intercepted the request. Raw output: ${rawText.substring(0, 150)}...`);
                }

                if (!resp.ok || data.quota_hit) throw new Error(data.error || 'Submission failed.');

                sessionId = data.session_id;
                goStep(2);
                startPolling();
            } catch (err) {
                alert('Error: ' + err.message);
                setSubmitting(false);
            }
        });

        function setSubmitting(loading) {
            const btn = document.getElementById('submitBtn');
            const spin = document.getElementById('submitSpinner');
            const icon = document.getElementById('submitIcon');
            const txt = document.getElementById('submitText');
            btn.disabled = loading;
            spin.style.display = loading ? 'block' : 'none';
            icon.style.display = loading ? 'none' : 'inline';
            txt.textContent = loading ? 'Uploading & Starting...' : 'Start Fixing Models';
        }

        // ── Polling ────────────────────────────────────────────────────────────────
        function startPolling() {
            updateStatusBar('queued', 'Queued — starting fixer engine...');
            pollInterval = setInterval(pollStatus, 2000);
            pollStatus();
        }

        async function pollStatus() {
            try {
                const resp = await fetch(`api/fixer-status.php?session_id=${encodeURIComponent(sessionId)}`);
                const data = await resp.json();
                if (!resp.ok || data.error) throw new Error(data.error || 'Status check failed.');

                if (data.logs && data.logs.length > lastLogCount) {
                    const term = document.getElementById('logTerminal');
                    if (lastLogCount === 0) term.innerHTML = '';
                    data.logs.slice(lastLogCount).forEach(log => {
                        const lineText = log.text || log.message || (typeof log === 'string' ? log : '');
                        const sp = document.createElement('span');
                        sp.className = 'log-line ' + classifyLog(lineText);
                        sp.textContent = lineText;
                        term.appendChild(sp);
                        term.appendChild(document.createTextNode('\n'));
                    });
                    term.scrollTop = term.scrollHeight;
                    lastLogCount = data.logs.length;
                }

                switch (data.status) {
                    case 'queued': updateStatusBar('queued', 'Queued — waiting to start...'); break;
                    case 'processing': updateStatusBar('processing', 'Fixing models... please wait'); break;
                    case 'done':
                        clearInterval(pollInterval);
                        updateStatusBar('done', '✅ Model Fix complete!');
                        showDone(); break;
                    case 'error':
                        clearInterval(pollInterval);
                        updateStatusBar('error', '❌ Fix failed');
                        showError(data.error || 'An unknown error occurred.'); break;
                }
            } catch (err) { 
            console.warn('Poll error:', err.message);
            const term = document.getElementById('logTerminal');
            const span = document.createElement('span');
            span.className = 'log-line error';
            span.textContent = `Polling Error: ${err.message}`;
            term.appendChild(span);
            term.scrollTop = term.scrollHeight;
        }
        }

        function classifyLog(l) {
            if (l.includes('[OK]') || l.includes('[COMPLETE]')) return 'done ok';
            if (l.includes('[ERROR]') || l.includes('[FAILED]')) return 'error';
            if (l.includes('[WARNING]')) return 'warn';
            if (l.includes('[BRUTE')) return 'brute';
            if (l.includes('[START]')) return 'start';
            return 'info';
        }

        function updateStatusBar(type, text) {
            const bar = document.getElementById('statusBar');
            const span = document.getElementById('statusText');
            bar.className = 'status-bar ' + type;
            span.textContent = text;
            const icons = { queued: 'fa-hourglass-start', processing: 'fa-cog fa-spin', done: 'fa-check-circle', error: 'fa-times-circle' };
            document.getElementById('statusIcon').className = 'fas ' + (icons[type] || 'fa-circle');
        }

        function showDone() {
            document.getElementById('downloadBtn').href = `api/fixer-download.php?session_id=${encodeURIComponent(sessionId)}`;
            goStep(3);
        }

        function showError(msg) {
            document.getElementById('progressTitle').textContent = 'Model Fix Failed';
            document.getElementById('progressSub').textContent = 'Check the log above for details';
            const em = document.getElementById('errorMsg');
            em.style.display = 'block';
            em.textContent = '⚠️ ' + msg;
            document.getElementById('resetBtn').style.display = 'flex';
            setSubmitting(false);
        }

        // ── Reset ──────────────────────────────────────────────────────────────────
        function resetTool() {
            sessionId = null; lastLogCount = 0;
            if (pollInterval) clearInterval(pollInterval);
            document.getElementById('decryptForm').reset();
            document.getElementById('dropSelected').style.display = 'none';
            document.getElementById('dropFileName').textContent = '';
            const ic = document.getElementById('dropIcon');
            ic.className = 'fas fa-file-zipper drop-icon'; ic.style.color = '';
            document.getElementById('errorMsg').style.display = 'none';
            document.getElementById('resetBtn').style.display = 'none';
            document.getElementById('logTerminal').innerHTML = '<span class="log-line info">Waiting for service response...</span>';
            updateStatusBar('processing', 'Queued — starting soon...');
            setSubmitting(false);
            goStep(1);
        }

        // init
        goStep(1);
    </script>
</body>

</html>

