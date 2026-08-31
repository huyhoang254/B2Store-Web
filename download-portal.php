<?php
require_once 'config.php';

// Must be logged in to use the portal
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$portalUrl = rtrim(FXAP_PORTAL_URL, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Portal - TC Hub</title>
    <meta name="description" content="Redeem your Session ID to download your decrypted files from TC Hub.">
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ==================== PORTAL PAGE ==================== */
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background:
                radial-gradient(circle at 15% 50%, rgba(59, 130, 246, 0.25) 0%, transparent 50%),
                radial-gradient(circle at 85% 30%, rgba(139, 92, 246, 0.25) 0%, transparent 50%),
                radial-gradient(circle at 50% 80%, rgba(236, 72, 153, 0.2)  0%, transparent 50%),
                #0f172a;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            color: #f8fafc;
        }

        /* Back button */
        .back-btn {
            position: fixed;
            top: 1.5rem;
            left: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.2rem;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50px;
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(12px);
        }
        .back-btn:hover {
            background: rgba(255,255,255,0.12);
            color: white;
            transform: translateX(-3px);
        }

        /* Main card */
        .portal-card {
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255,255,255,0.1);
            border-top: 1px solid rgba(255,255,255,0.35);
            border-radius: 24px;
            padding: 3rem 2.5rem 2.5rem;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.4), inset 0 1px 0 rgba(255,255,255,0.15);
            animation: slideUp 0.5s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        /* Glow orb behind card */
        .portal-card::before {
            content: '';
            position: absolute;
            top: -60px;
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(59,130,246,0.35) 0%, transparent 70%);
            filter: blur(40px);
            pointer-events: none;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Icon header */
        .portal-icon {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 1.5rem;
            box-shadow: 0 0 40px rgba(59,130,246,0.4);
            position: relative;
            z-index: 1;
        }

        .portal-title {
            font-size: 1.75rem;
            font-weight: 800;
            text-align: center;
            letter-spacing: 1px;
            margin-bottom: 0.4rem;
            background: linear-gradient(270deg, #3b82f6, #ec4899, #8b5cf6, #3b82f6);
            background-size: 300% 300%;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            animation: holoText 8s ease infinite;
            position: relative;
            z-index: 1;
        }

        @keyframes holoText {
            0%   { background-position: 0%   50%; }
            50%  { background-position: 100% 50%; }
            100% { background-position: 0%   50%; }
        }

        .portal-subtitle {
            text-align: center;
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        /* Divider */
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            margin-bottom: 2rem;
        }

        /* Input group */
        .input-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
        }

        .input-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #cbd5e1;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            display: flex;
            align-items: center;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 14px;
            padding: 0.9rem 1.2rem;
            gap: 0.75rem;
            transition: all 0.3s ease;
        }

        .input-wrapper:focus-within {
            border-color: rgba(59,130,246,0.6);
            background: rgba(59,130,246,0.05);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }

        .input-wrapper i {
            color: #64748b;
            font-size: 0.95rem;
            flex-shrink: 0;
            transition: color 0.3s;
        }

        .input-wrapper:focus-within i {
            color: #3b82f6;
        }

        .session-input {
            background: transparent;
            border: none;
            outline: none;
            color: white;
            font-family: 'Poppins', monospace;
            font-size: 0.95rem;
            font-weight: 500;
            width: 100%;
            letter-spacing: 0.5px;
        }

        .session-input::placeholder {
            color: #475569;
            font-weight: 400;
        }

        /* Check button */
        .check-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
        }

        .check-btn::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s;
        }

        .check-btn:hover::before { left: 100%; }

        .check-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(59,130,246,0.4);
        }

        .check-btn:active { transform: translateY(0); }

        .check-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Result panel */
        .result-panel {
            display: none;
            margin-top: 1.5rem;
            border-radius: 14px;
            padding: 1.25rem 1.4rem;
            border: 1px solid;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .result-panel.success {
            background: rgba(16,185,129,0.08);
            border-color: rgba(16,185,129,0.3);
        }

        .result-panel.error {
            background: rgba(239,68,68,0.08);
            border-color: rgba(239,68,68,0.3);
        }

        .result-panel.processing {
            background: rgba(255,255,255,0.08);
            border-color: rgba(255,255,255,0.3);
        }

        .result-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.6rem;
        }

        .result-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .success .result-icon { background: rgba(16,185,129,0.15); color: #10b981; }
        .error   .result-icon { background: rgba(239,68,68,0.15);  color: #ef4444; }
        .processing .result-icon { background: rgba(255,255,255,0.15); color: #ffffff; }

        .result-title {
            font-weight: 700;
            font-size: 0.95rem;
        }
        .success .result-title { color: #10b981; }
        .error   .result-title { color: #ef4444; }
        .processing .result-title { color: #ffffff; }

        .result-msg {
            font-size: 0.85rem;
            color: #94a3b8;
            line-height: 1.5;
        }

        /* Download button */
        .download-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            width: 100%;
            margin-top: 1rem;
            padding: 0.85rem;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
        }

        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(16,185,129,0.35);
        }

        /* Spinner */
        .spinner {
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: none;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* Info footer */
        .portal-info {
            margin-top: 1.75rem;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255,255,255,0.07);
            display: flex;
            justify-content: space-around;
            gap: 1rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.3rem;
            text-align: center;
        }

        .info-item i {
            font-size: 1.1rem;
            color: #3b82f6;
        }

        .info-item span {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
        }
    </style>
    <link rel="stylesheet" href="css/theme.css?v=1">
    <script>(function(){var t=localStorage.getItem('tcTheme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script></head>
<body>

    <!-- Back button -->
    <a href="dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

    <!-- Portal Card -->
    <div class="portal-card">

        <div class="portal-icon">
            <i class="fas fa-download"></i>
        </div>

        <h1 class="portal-title">Download Portal</h1>
        <p class="portal-subtitle">Enter your Session ID to redeem and download your decrypted files</p>

        <div class="divider"></div>

        <div class="input-group">
            <label class="input-label" for="sessionIdInput">
                <i class="fas fa-key" style="margin-right:0.4rem;color:#3b82f6;"></i>
                Session ID
            </label>
            <div class="input-wrapper">
                <i class="fas fa-hashtag"></i>
                <input
                    type="text"
                    id="sessionIdInput"
                    class="session-input"
                    placeholder="e.g. 1475642870378533037"
                    maxlength="64"
                    autocomplete="off"
                    spellcheck="false"
                >
            </div>
        </div>

        <button class="check-btn" id="checkBtn" onclick="checkSession()">
            <div class="spinner" id="spinner"></div>
            <i class="fas fa-search" id="checkIcon"></i>
            <span id="checkBtnText">Check Session</span>
        </button>

        <!-- Result area -->
        <div class="result-panel" id="resultPanel">
            <div class="result-header">
                <div class="result-icon">
                    <i id="resultIcon" class="fas fa-circle"></i>
                </div>
                <div>
                    <div class="result-title" id="resultTitle"></div>
                    <div class="result-msg"  id="resultMsg"></div>
                </div>
            </div>
            <a class="download-btn" id="downloadBtn" href="#" target="_blank" style="display:none;">
                <i class="fas fa-download"></i>
                Download Files
            </a>
        </div>

        <!-- Footer info -->
        <div class="portal-info">
            <div class="info-item">
                <i class="fas fa-bolt"></i>
                <span>One-Time<br>Download</span>
            </div>
            <div class="info-item">
                <i class="fas fa-trash-alt"></i>
                <span>Auto-Deleted<br>After Use</span>
            </div>
            <div class="info-item">
                <i class="fas fa-shield-alt"></i>
                <span>Secure<br>Session</span>
            </div>
        </div>
    </div>

    <!-- Discord CTA Card -->
    <div style="
        width: 100%;
        max-width: 520px;
        margin-top: 1.25rem;
        background: rgba(88, 101, 242, 0.08);
        border: 1px solid rgba(88, 101, 242, 0.25);
        border-radius: 18px;
        padding: 1.4rem 1.75rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        backdrop-filter: blur(16px);
        animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) 0.1s both;
    ">
        <div style="
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            background: linear-gradient(135deg, #5865f2, #7289da);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            box-shadow: 0 0 20px rgba(88,101,242,0.4);
        ">
            <i class="fab fa-discord" style="color:white;"></i>
        </div>
        <div style="flex:1;">
            <div style="font-weight: 700; font-size: 0.95rem; color: #c7d2fe; margin-bottom: 0.25rem;">
                Want to use the Decrypt Bot?
            </div>
            <div style="font-size: 0.82rem; color: #64748b; line-height: 1.5;">
                Join our Discord server and open a <strong style="color:#a5b4fc;">ticket</strong> — our team will help you decrypt your scripts and provide your Session ID.
            </div>
        </div>
        <a href="https://discord.gg/HS8ncQTFwc" target="_blank" style="
            flex-shrink: 0;
            padding: 0.6rem 1.2rem;
            background: linear-gradient(135deg, #5865f2, #7289da);
            color: white;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s ease;
            white-space: nowrap;
        " onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 20px rgba(88,101,242,0.4)'"
           onmouseout="this.style.transform='';this.style.boxShadow=''">
            <i class="fab fa-discord" style="margin-right:0.4rem;"></i>
            Join Now
        </a>
    </div>

    <script>
        const PORTAL_URL = <?= json_encode($portalUrl) ?>;

        // Allow Enter key to trigger check
        document.getElementById('sessionIdInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') checkSession();
        });

        async function checkSession() {
            const sessionId = document.getElementById('sessionIdInput').value.trim();

            if (!sessionId) {
                showResult('error', 'fa-exclamation-triangle', 'Missing Session ID', 'Please enter your Session ID to continue.');
                return;
            }

            // Basic validation: only digits and letters allowed
            if (!/^[a-zA-Z0-9_\-]{5,64}$/.test(sessionId)) {
                showResult('error', 'fa-times-circle', 'Invalid Session ID', 'Session ID can only contain letters, numbers, underscores and dashes.');
                return;
            }

            setLoading(true);
            hideResult();

            try {
                // Use PHP proxy — avoids CORS and Mixed Content (HTTPS→HTTP) issues
                const response = await fetch(`api/fxap-proxy.php?session_id=${encodeURIComponent(sessionId)}`);
                const data = await response.json();

                if (!response.ok || data.error) {
                    throw new Error(data.error || 'Server error');
                }

                if (data.status === 'ready' && data.available) {
                    showResult(
                        'success',
                        'fa-check-circle',
                        '✅ Session Ready!',
                        'Your decrypted files are ready. Click the button below to download. <strong style="color:#ffffff;">Files are deleted after first download!</strong>'
                    );
                    const downloadBtn = document.getElementById('downloadBtn');
                    // Route through PHP proxy to avoid HTTPS→HTTP mixed content block
                    downloadBtn.href = `api/fxap-download.php?session_id=${encodeURIComponent(sessionId)}`;
                    downloadBtn.style.display = 'flex';

                } else if (data.status === 'downloaded') {
                    showResult('error', 'fa-ban', 'Already Downloaded', 'This session has already been used. Files are deleted after the first download.');

                } else if (data.status === 'processing') {
                    showResult('processing', 'fa-hourglass-half', '⏳ Still Processing...', 'Your files are not ready yet. Please wait a few seconds and try again.');

                } else {
                    showResult('error', 'fa-times-circle', 'Session Not Found', 'No session was found with this ID. Make sure you copied it correctly, or it may have expired.');
                }

            } catch (err) {
                showResult('error', 'fa-wifi', 'Connection Error', `${err.message}`);
            } finally {
                setLoading(false);
            }
        }

        function showResult(type, icon, title, msg) {
            const panel = document.getElementById('resultPanel');
            panel.className = `result-panel ${type}`;
            panel.style.display = 'block';
            document.getElementById('resultIcon').className  = `fas ${icon}`;
            document.getElementById('resultTitle').textContent = title;
            document.getElementById('resultMsg').innerHTML = msg;
        }

        function hideResult() {
            const panel = document.getElementById('resultPanel');
            panel.style.display = 'none';
            document.getElementById('downloadBtn').style.display = 'none';
        }

        function setLoading(loading) {
            const btn  = document.getElementById('checkBtn');
            const spin = document.getElementById('spinner');
            const icon = document.getElementById('checkIcon');
            const txt  = document.getElementById('checkBtnText');

            btn.disabled = loading;
            spin.style.display = loading ? 'block' : 'none';
            icon.style.display = loading ? 'none'  : 'inline';
            txt.textContent    = loading ? 'Checking...' : 'Check Session';
        }
    </script>
</body>
</html>


