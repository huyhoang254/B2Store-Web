<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oops, something went wrong! - TC Hub</title>
    <meta name="description" content="Access premium scripts and exclusive content with TC Hub">
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Animated Star Particles -->
    <canvas id="stars-canvas" class="stars-canvas"></canvas>
    
    <!-- Grid Overlay -->
    <div class="grid-overlay"></div>

    <!-- Error Page Content -->
    <div class="page-wrapper" style="min-height: 100vh; display: flex; flex-direction: column;">
        <div class="login-container" style="flex: 1;">
            <div class="error-card">
                <div class="error-icon">
                    <i class="fas fa-exclamation"></i>
                </div>
                
                <h1 class="error-title">Oops, something went wrong!</h1>
                
                <p class="error-desc">
                    It appears the bypass attempt was unsuccessful. Don't worry<br>
                    click the link below to get what you need!
                </p>
                
                <p class="error-desc-sub">
                    If you were not using a bypass, please try disabling your ad blocker or switching to a standard browser such as Google Chrome. Some browsers (including Brave, Opera, or Safari) may cause compatibility issues.
                </p>
                
                <a href="index.php" class="try-again-btn">Try Again</a>
                
                <div class="error-legal">
                    If you think this is an error, reach out to us on <a href="https://discord.gg/tchub" target="_blank">Discord</a>.
                </div>
            </div>
        </div>
        
        <?php include 'includes/dmca-badge.php'; ?>
        <?php include 'includes/dmca-footer.php'; ?>
    </div>

    <!-- Background Scripts -->
    <script src="js/script.js?v=<?php echo time(); ?>"></script>
    <script>
    // Star particle animation for background
    (function() {
        const canvas = document.getElementById('stars-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');

        function resize() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        resize();
        window.addEventListener('resize', resize);

        const stars = Array.from({ length: 100 }, () => ({
            x: Math.random() * window.innerWidth,
            y: window.innerHeight + Math.random() * 500, // start below the screen
            r: Math.random() * 1.8 + 0.4,
            alpha: Math.random() * 0.5 + 0.2,
            fadeSpeed: Math.random() * 0.004 + 0.002,
            fadeDir: Math.random() > 0.5 ? 1 : -1,
            dx: (Math.random() - 0.5) * 0.15,         // tiny horizontal wobble
            dy: -(Math.random() * 0.5 + 0.2)          // always upward
        }));

        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            stars.forEach(s => {
                s.x += s.dx;
                s.y += s.dy;

                if (s.y < -2) {
                    s.y = canvas.height + 2;
                    s.x = Math.random() * canvas.width;
                }
                if (s.x < -2) s.x = canvas.width + 2;
                if (s.x > canvas.width + 2) s.x = -2;

                s.alpha += s.fadeSpeed * s.fadeDir;
                if (s.alpha > 0.85 || s.alpha < 0.1) s.fadeDir *= -1;

                ctx.beginPath();
                ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(100, 140, 255, ${s.alpha})`;
                ctx.fill();
            });
            requestAnimationFrame(draw);
        }
        draw();
    })();
    </script>
</body>
</html>
