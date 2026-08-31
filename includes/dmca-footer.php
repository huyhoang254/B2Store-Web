<?php
/**
 * Five-Vault Style Footer
 * Premium three-column footer with amber/black theme
 */
?>
<footer class="site-footer">
    <div class="footer-main">
        <div class="footer-grid">
            <!-- Column 1: Identity -->
            <div class="footer-col footer-brand">
                <div class="footer-logo">
                    </i> <image src="../B2-store.png" alt="B2 Store Logo" style="height:24px; margin-right:0.4rem;"><span>B2 Store</span>
                </div>
                <p class="footer-desc">
                    Premium FiveM leaked resources. Quality scripts, maps, and tools for your server. Community-driven and always growing.
                </p>
                <div class="footer-social">
                    <a href="<?= DISCORD_INVITE_URL ?>" target="_blank" class="social-btn" title="Discord">
                        <i class="fab fa-discord"></i>
                    </a>
                </div>
            </div>

            <!-- Column 2: Quick Links -->
            <div class="footer-col">
                <h4 class="footer-heading">Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="mentions-legales.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                    <li><a href="mentions-legales.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    <li><a href="download-portal.php" target="_blank"><i class="fas fa-download"></i> Download Portal</a></li>
                    <li><a href="information.php"><i class="fas fa-info-circle"></i> Information</a></li>
                    <li><a href="https://www.dmca.com/Protection/Status.aspx?ID=eb83b87e-3066-4588-b384-9a46ecbcce2e" target="_blank"><i class="fas fa-copyright"></i> DMCA Status</a></li>
                </ul>
            </div>

            <!-- Column 3: Contact -->
            <div class="footer-col">
                <h4 class="footer-heading">Get in Touch</h4>
                <ul class="footer-links">
                    <li>
                        <a href="<?= DISCORD_INVITE_URL ?>" target="_blank">
                            <i class="fab fa-discord"></i> Join our Discord
                        </a>
                    </li>
                    <li>
                        <a href="<?= DISCORD_INVITE_URL ?>" target="_blank">
                            <i class="fas fa-headset"></i> Contact Support
                        </a>
                    </li>
                </ul>
                <div class="footer-dmca-badge" style="margin-top:1rem;">
                    <a href="https://www.dmca.com/Protection/Status.aspx?ID=eb83b87e-3066-4588-b384-9a46ecbcce2e" target="_blank">
                        <img src="https://images.dmca.com/Badges/dmca_protected_sml_120m.png?ID=eb83b87e-3066-4588-b384-9a46ecbcce2e" alt="DMCA.com Protection Status" style="height:28px; opacity:0.7;">
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <div class="footer-bottom-inner">
            <p class="footer-disclaimer">
                We do not host any copyrighted content directly. All content is provided by users and third parties. 
                We comply with DMCA regulations &mdash; to report copyright infringement, contact us via 
                <a href="<?= DISCORD_INVITE_URL ?>" target="_blank">Discord</a>.
                Content is provided for educational and informational purposes only.
            </p>
            <p class="footer-copyright">
                &copy; <?= date('Y') ?> TC Hub. All rights reserved.
            </p>
        </div>
    </div>
</footer>

<style>
/* ==================== FIVE-VAULT FOOTER ==================== */
.site-footer {
    background: #09090b;
    border-top: 1px solid rgba(255,255,255,0.15);
    margin-top: 2rem;
    font-family: 'Poppins', sans-serif;
}

.footer-main {
    padding: 2.5rem 1.5rem 1.5rem;
}

.footer-grid {
    display: grid;
    grid-template-columns: 1.8fr 1fr 1fr;
    gap: 3rem;
}

/* Footer Brand Column */
.footer-logo {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    margin-bottom: 1rem;
    color: #ffffff;
    font-size: 1.3rem;
    font-weight: 800;
    letter-spacing: 2px;
    text-shadow: 0 0 12px rgba(255,255,255,0.4);
}

.footer-logo i {
    font-size: 1.2rem;
}

.footer-desc {
    font-size: 0.85rem;
    color: #52525b;
    line-height: 1.7;
    margin-bottom: 1.25rem;
    max-width: 300px;
}

.footer-social {
    display: flex;
    gap: 0.5rem;
}

.social-btn {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 8px;
    color: #ffffff;
    font-size: 1rem;
    text-decoration: none;
    transition: all 0.2s ease;
}

.social-btn:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255,255,255,0.2);
}

/* Footer Columns */
.footer-heading {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #ffffff;
    margin-bottom: 1.25rem;
}

.footer-links {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
}

.footer-links li a {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    font-size: 0.84rem;
    color: #71717a;
    text-decoration: none;
    transition: color 0.2s ease;
}

.footer-links li a i {
    font-size: 0.8rem;
    width: 14px;
    text-align: center;
    color: #52525b;
    transition: color 0.2s ease;
}

.footer-links li a:hover {
    color: #ffffff;
}

.footer-links li a:hover i {
    color: #ffffff;
}

/* Footer Bottom */
.footer-bottom {
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.footer-bottom-inner {
    padding: 1.25rem 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.footer-disclaimer {
    font-size: 0.77rem;
    color: #3f3f46;
    line-height: 1.7;
    max-width: 900px;
}

.footer-disclaimer a {
    color: #ffffff;
    text-decoration: none;
    font-weight: 500;
}

.footer-disclaimer a:hover {
    text-decoration: underline;
}

.footer-copyright {
    font-size: 0.8rem;
    color: #52525b;
    font-weight: 500;
}

/* Responsive */
@media (max-width: 1024px) {
    .footer-grid {
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }
    .footer-brand {
        grid-column: 1 / -1;
    }
    .footer-desc {
        max-width: 100%;
    }
}

@media (max-width: 640px) {
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 1.75rem;
    }
    .footer-brand {
        grid-column: auto;
    }
    .footer-main {
        padding: 2rem 1.25rem;
    }
    .footer-bottom-inner {
        padding: 1.25rem;
    }
}
</style>

