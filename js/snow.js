// Christmas Snow Effect - Enhanced
class SnowFlake {
    constructor() {
        this.reset(true); // true = initial load, spread across screen
    }

    reset(initialLoad = false) {
        this.x = Math.random() * window.innerWidth;
        // On initial load, spread snowflakes across the screen
        // On reset (when falling off screen), start at top
        if (initialLoad) {
            this.y = Math.random() * window.innerHeight; // Random position on screen
        } else {
            this.y = Math.random() * -100 - 10; // Start above screen
        }
        this.size = Math.random() * 4 + 1; // Bigger snowflakes
        this.speedY = Math.random() * 1.5 + 0.5;
        this.speedX = Math.random() * 0.8 - 0.4;
        this.opacity = Math.random() * 0.6 + 0.4;
        this.swing = Math.random() * 0.5;
        this.swingSpeed = Math.random() * 0.01 + 0.005;
    }

    update() {
        this.y += this.speedY;
        this.x += this.speedX + Math.sin(this.y * this.swingSpeed) * this.swing;

        // Reset snowflake when it goes off screen
        if (this.y > window.innerHeight + 10) {
            this.reset();
            this.y = -10;
        }

        if (this.x > window.innerWidth + 10) {
            this.x = -10;
        } else if (this.x < -10) {
            this.x = window.innerWidth + 10;
        }
    }

    draw(ctx) {
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fillStyle = `rgba(255, 255, 255, ${this.opacity})`;
        ctx.fill();

        // Add a subtle glow
        ctx.shadowBlur = 3;
        ctx.shadowColor = 'rgba(255, 255, 255, 0.5)';
    }
}

class SnowEffect {
    constructor() {
        this.canvas = document.createElement('canvas');
        this.canvas.id = 'snow-canvas';
        this.canvas.style.position = 'fixed';
        this.canvas.style.top = '0';
        this.canvas.style.left = '0';
        this.canvas.style.width = '100%';
        this.canvas.style.height = '100%';
        this.canvas.style.pointerEvents = 'none';
        this.canvas.style.zIndex = '9999';
        document.body.appendChild(this.canvas);

        this.ctx = this.canvas.getContext('2d');
        this.snowflakes = [];
        this.isRunning = true;
        this.resize();
        this.createSnowflakes();
        this.animate();

        window.addEventListener('resize', () => this.resize());
    }

    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    createSnowflakes() {
        // More snowflakes for better effect
        const count = Math.floor((window.innerWidth * window.innerHeight) / 8000);
        for (let i = 0; i < count; i++) {
            this.snowflakes.push(new SnowFlake());
        }
    }

    animate() {
        if (!this.isRunning) return;

        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        this.snowflakes.forEach(snowflake => {
            snowflake.update();
            snowflake.draw(this.ctx);
        });

        requestAnimationFrame(() => this.animate());
    }

    stop() {
        this.isRunning = false;
    }

    start() {
        if (!this.isRunning) {
            this.isRunning = true;
            this.animate();
        }
    }
}

// Initialize snow effect when DOM is ready
let snowEffect;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        snowEffect = new SnowEffect();
    });
} else {
    snowEffect = new SnowEffect();
}
