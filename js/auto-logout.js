// ==================== AUTO LOGOUT SYSTEM ====================

// Configuration
const INACTIVITY_TIMEOUT = 30 * 60 * 1000; // 30 minutes in milliseconds
const WARNING_TIME = 5 * 60 * 1000; // Show warning 5 minutes before logout

let inactivityTimer;
let warningTimer;
let lastActivity = Date.now();

// Initialize auto-logout on page load
document.addEventListener('DOMContentLoaded', function () {
    initAutoLogout();
});

function initAutoLogout() {
    // Track user activity
    const activityEvents = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'];

    activityEvents.forEach(event => {
        document.addEventListener(event, resetInactivityTimer, true);
    });

    // Start the inactivity timer
    resetInactivityTimer();

    // Handle browser close/refresh - logout
    window.addEventListener('beforeunload', function (e) {
        // Mark session as "browser closed" so it gets cleaned up
        navigator.sendBeacon('api/mark-session-closed.php');
    });

    // Check if session is still valid every 5 minutes
    setInterval(checkSessionValidity, 5 * 60 * 1000);
}

function resetInactivityTimer() {
    lastActivity = Date.now();

    // Clear existing timers
    clearTimeout(inactivityTimer);
    clearTimeout(warningTimer);

    // Hide warning if shown
    hideInactivityWarning();

    // Set warning timer (5 minutes before logout)
    warningTimer = setTimeout(showInactivityWarning, INACTIVITY_TIMEOUT - WARNING_TIME);

    // Set logout timer
    inactivityTimer = setTimeout(logoutDueToInactivity, INACTIVITY_TIMEOUT);
}

function showInactivityWarning() {
    // Create warning modal
    const modal = document.createElement('div');
    modal.id = 'inactivity-warning';
    modal.className = 'modal'; // .modal in admin.css covers position/size
    modal.style.background = 'rgba(0, 0, 0, 0.9)';
    modal.style.backdropFilter = 'blur(10px)';
    modal.style.zIndex = '9999';

    modal.innerHTML = `
        <div style="background: #151932; padding: 2rem; border-radius: 1rem; max-width: 500px; border: 1px solid rgba(255, 255, 255, 0.1); text-align: center;">
            <div style="width: 80px; height: 80px; background: rgba(239, 68, 68, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                <i class="fas fa-clock" style="font-size: 2.5rem; color: #ef4444;"></i>
            </div>
            <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin-bottom: 1rem;">Still There?</h3>
            <p style="color: #a0a0c0; margin-bottom: 2rem; line-height: 1.6;">
                You've been inactive for a while. You'll be logged out in <strong id="countdown" style="color: #ef4444;">5:00</strong> for security.
            </p>
            <button onclick="stayLoggedIn()" style="width: 100%; padding: 1rem; background: linear-gradient(135deg, #5865f2 0%, #4752c4 100%); color: white; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem;">
                <i class="fas fa-check"></i> I'm Still Here
            </button>
        </div>
    `;

    document.body.appendChild(modal);

    // Start countdown
    let timeLeft = WARNING_TIME / 1000; // Convert to seconds
    const countdownInterval = setInterval(() => {
        timeLeft--;
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        const countdownEl = document.getElementById('countdown');
        if (countdownEl) {
            countdownEl.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        }

        if (timeLeft <= 0) {
            clearInterval(countdownInterval);
        }
    }, 1000);
}

function hideInactivityWarning() {
    const warning = document.getElementById('inactivity-warning');
    if (warning) {
        warning.remove();
    }
}

function stayLoggedIn() {
    hideInactivityWarning();
    resetInactivityTimer();
}

async function logoutDueToInactivity() {
    // Show logout message
    const modal = document.createElement('div');
    modal.className = 'modal'; // .modal in admin.css covers position/size
    modal.style.background = 'rgba(0, 0, 0, 0.95)';
    modal.style.zIndex = '10000';

    modal.innerHTML = `
        <div style="background: #151932; padding: 2rem; border-radius: 1rem; max-width: 400px; border: 1px solid rgba(255, 255, 255, 0.1); text-align: center;">
            <div style="width: 80px; height: 80px; background: rgba(239, 68, 68, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                <i class="fas fa-sign-out-alt" style="font-size: 2.5rem; color: #ef4444;"></i>
            </div>
            <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin-bottom: 1rem;">Logged Out</h3>
            <p style="color: #a0a0c0; margin-bottom: 0;">
                You've been logged out due to inactivity.
            </p>
        </div>
    `;

    document.body.appendChild(modal);

    // Perform logout
    await fetch('logout.php');

    // Redirect after 2 seconds
    setTimeout(() => {
        window.location.href = 'index.php';
    }, 2000);
}

async function checkSessionValidity() {
    try {
        const response = await fetch('api/check-session.php');
        const result = await response.json();

        if (!result.valid) {
            // Session expired or invalidated
            window.location.href = 'index.php?session_expired=1';
        }
    } catch (error) {
        console.error('Error checking session:', error);
    }
}

// Make stayLoggedIn available globally
window.stayLoggedIn = stayLoggedIn;
