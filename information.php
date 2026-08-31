<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Information & Legal - TC Hub</title>
    <meta name="description" content="Legal information, privacy policy, and terms of service for TC Hub">
    <meta name="dmca-site-verification" content="VHRIWFRvdWFpL3dSaXVVN015VEtvQT090" />
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Override body overflow from dashboard.css to enable scrolling */
        body {
            overflow: auto !important;
            height: auto !important;
        }

        .info-page {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }

        .info-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid var(--glass-border);
        }

        .info-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .info-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .info-nav {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .info-nav a {
            padding: 0.75rem 1.5rem;
            background: var(--bg-secondary);
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--radius-sm);
            border: 1px solid var(--glass-border);
            transition: all var(--transition-fast);
            font-weight: 500;
        }

        .info-nav a:hover,
        .info-nav a.active {
            background: rgba(88, 101, 242, 0.1);
            color: var(--accent-primary);
            border-color: var(--accent-primary);
        }

        .info-section {
            background: var(--bg-secondary);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            scroll-margin-top: 2rem;
        }

        .info-section h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .info-section h2 i {
            color: var(--accent-primary);
        }

        .info-section h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            color: var(--text-primary);
        }

        .info-section p {
            color: var(--text-secondary);
            line-height: 1.8;
            margin-bottom: 1rem;
        }

        .info-section ul,
        .info-section ol {
            color: var(--text-secondary);
            line-height: 1.8;
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .info-section li {
            margin-bottom: 0.5rem;
        }

        .info-section strong {
            color: var(--text-primary);
            font-weight: 600;
        }

        .highlight-box {
            background: rgba(88, 101, 242, 0.1);
            border-left: 4px solid var(--accent-primary);
            padding: 1rem 1.5rem;
            border-radius: var(--radius-sm);
            margin: 1.5rem 0;
        }

        .highlight-box p {
            margin: 0;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: var(--accent-primary);
            color: white;
            text-decoration: none;
            border-radius: var(--radius-sm);
            font-weight: 600;
            transition: all var(--transition-normal);
            margin-bottom: 2rem;
        }

        .back-btn:hover {
            background: #4752c4;
            transform: translateY(-2px);
        }

        .last-updated {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid var(--glass-border);
        }
    </style>
</head>
<body>
    <div class="info-page">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <div class="info-header">
            <h1>Information & Legal</h1>
            <p>Learn about our policies, terms, and how we protect your data</p>
        </div>

        <div class="info-nav">
            <a href="#about" class="active">About</a>
            <a href="#roles">Roles</a>
            <a href="#privacy">Privacy Policy</a>
            <a href="#terms">Terms of Service</a>
            <a href="#cookies">Cookies</a>
            <a href="#dmca">DMCA</a>
            <a href="mentions-legales.php">Legal Notices</a>
            <a href="#contact">Contact</a>
        </div>

        <!-- About Section -->
        <section id="about" class="info-section">
            <h2><i class="fas fa-info-circle"></i> About TC Hub</h2>
            <p>
                TC Hub is a community-driven platform dedicated to providing high-quality scripts, resources, and tools for FiveM developers and server owners. Our mission is to create a centralized hub where creators can share their work and users can discover premium content.
            </p>
            <h3>What We Offer</h3>
            <ul>
                <li><strong>Premium Scripts:</strong> Access to exclusive, high-quality FiveM scripts</li>
                <li><strong>Community Leaks:</strong> User-contributed resources and scripts</li>
                <li><strong>VIP Access:</strong> Special privileges for VIP members with exclusive content</li>
                <li><strong>Regular Updates:</strong> Fresh content added regularly</li>
                <li><strong>Discord Integration:</strong> Seamless authentication and community interaction</li>
            </ul>
        </section>

        <!-- Roles Section -->
        <section id="roles" class="info-section">
            <h2><i class="fas fa-users-cog"></i> User Roles & Permissions</h2>
            <p>
                TC Hub has a role-based system that determines what features and content each user can access. Your role is automatically assigned based on your Discord server status.
            </p>

            <style>
                .role-card {
                    background: var(--bg-tertiary);
                    border: 2px solid var(--glass-border);
                    border-radius: var(--radius-md);
                    padding: 1.5rem;
                    margin-bottom: 1.5rem;
                    transition: all var(--transition-normal);
                }

                .role-card:hover {
                    border-color: var(--accent-primary);
                    transform: translateY(-2px);
                }

                .role-header {
                    display: flex;
                    align-items: center;
                    gap: 1rem;
                    margin-bottom: 1rem;
                }

                .role-badge {
                    padding: 0.5rem 1rem;
                    border-radius: var(--radius-sm);
                    font-weight: 700;
                    font-size: 0.9rem;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                }

                .role-owner {
                    background: #ff4d4d;
                    color: white;
                }

                .role-admin {
                    background: #5865f2;
                    color: white;
                }

                .role-vip {
                    background: linear-gradient(135deg, #f1c40f 0%, #f39c12 100%);
                    color: #000;
                }

                .role-user {
                    background: #72767d;
                    color: white;
                }

                .role-description {
                    color: var(--text-secondary);
                    margin-bottom: 1rem;
                    line-height: 1.6;
                }

                .permissions-list {
                    list-style: none;
                    margin-left: 0;
                }

                .permissions-list li {
                    display: flex;
                    align-items: center;
                    gap: 0.75rem;
                    padding: 0.5rem 0;
                    color: var(--text-secondary);
                }

                .permissions-list li i {
                    color: var(--accent-secondary);
                    width: 20px;
                }

                .permission-denied {
                    opacity: 0.5;
                }

                .permission-denied i {
                    color: var(--accent-danger);
                }
            </style>

            <!-- Owner Role -->
            <div class="role-card">
                <div class="role-header">
                    <span class="role-badge role-owner">👑 OWNER</span>
                    <h3 style="margin: 0; color: var(--text-primary);">Platform Owner</h3>
                </div>
                <p class="role-description">
                    The highest level of access. Owners have complete control over the platform and all its features.
                </p>
                <h4 style="color: var(--text-primary); margin-bottom: 0.75rem;">Permissions:</h4>
                <ul class="permissions-list">
                    <li><i class="fas fa-check-circle"></i> Full admin panel access</li>
                    <li><i class="fas fa-check-circle"></i> Manage all users and scripts</li>
                    <li><i class="fas fa-check-circle"></i> Upload to any category</li>
                    <li><i class="fas fa-check-circle"></i> Access all VIP content</li>
                    <li><i class="fas fa-check-circle"></i> Manage categories and settings</li>
                    <li><i class="fas fa-check-circle"></i> View and manage reports</li>
                    <li><i class="fas fa-check-circle"></i> Ban/unban users</li>
                    <li><i class="fas fa-check-circle"></i> Delete any content</li>
                </ul>
            </div>

            <!-- Admin Role -->
            <div class="role-card">
                <div class="role-header">
                    <span class="role-badge role-admin">🛡️ ADMIN</span>
                    <h3 style="margin: 0; color: var(--text-primary);">Administrator</h3>
                </div>
                <p class="role-description">
                    Trusted moderators who help manage the platform and ensure quality content.
                </p>
                <h4 style="color: var(--text-primary); margin-bottom: 0.75rem;">Permissions:</h4>
                <ul class="permissions-list">
                    <li><i class="fas fa-check-circle"></i> Admin panel access</li>
                    <li><i class="fas fa-check-circle"></i> Manage scripts and users</li>
                    <li><i class="fas fa-check-circle"></i> Upload to any category</li>
                    <li><i class="fas fa-check-circle"></i> Access all VIP content</li>
                    <li><i class="fas fa-check-circle"></i> View and manage reports</li>
                    <li><i class="fas fa-check-circle"></i> Delete inappropriate content</li>
                    <li><i class="fas fa-check-circle"></i> Moderate user uploads</li>
                </ul>
            </div>

            <!-- VIP Role -->
            <div class="role-card">
                <div class="role-header">
                    <span class="role-badge role-vip">💎 VIP</span>
                    <h3 style="margin: 0; color: var(--text-primary);">VIP Member</h3>
                </div>
                <p class="role-description">
                    Premium members with access to exclusive content. VIP status is granted through Discord server roles.
                </p>
                <h4 style="color: var(--text-primary); margin-bottom: 0.75rem;">Permissions:</h4>
                <ul class="permissions-list">
                    <li><i class="fas fa-check-circle"></i> Access exclusive VIP scripts</li>
                    <li><i class="fas fa-check-circle"></i> View all public content</li>
                    <li><i class="fas fa-check-circle"></i> Save favorite scripts</li>
                    <li><i class="fas fa-check-circle"></i> Comment on scripts</li>
                    <li><i class="fas fa-check-circle"></i> Report inappropriate content</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Upload to any category</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Upload to premium categories</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Admin panel access</li>
                </ul>
                <div class="highlight-box" style="margin-top: 1rem;">
                    <p><strong>How to get VIP:</strong> VIP status is automatically granted when you have the VIP role in our Discord server. Join our Discord and check with admins about VIP access!</p>
                </div>
            </div>

            <!-- Regular User Role -->
            <div class="role-card">
                <div class="role-header">
                    <span class="role-badge role-user">👤 USER</span>
                    <h3 style="margin: 0; color: var(--text-primary);">Regular User</h3>
                </div>
                <p class="role-description">
                    Default role for all registered members. Access to public content and community features.
                </p>
                <h4 style="color: var(--text-primary); margin-bottom: 0.75rem;">Permissions:</h4>
                <ul class="permissions-list">
                    <li><i class="fas fa-check-circle"></i> View all public scripts</li>
                    <li><i class="fas fa-check-circle"></i> Download public content</li>
                    <li><i class="fas fa-check-circle"></i> Save favorite scripts</li>
                    <li><i class="fas fa-check-circle"></i> Comment on scripts</li>
                    <li><i class="fas fa-check-circle"></i> Report inappropriate content</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Access VIP content</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Upload to any category</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Upload to premium categories</li>
                    <li class="permission-denied"><i class="fas fa-times-circle"></i> Admin panel access</li>
                </ul>
                <div class="highlight-box" style="margin-top: 1rem;">
                    <p><strong>Upgrade to VIP:</strong> Want access to exclusive content? Join our Discord server and ask about VIP membership!</p>
                </div>
            </div>

            <h3>Role Comparison</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
                    <thead>
                        <tr style="background: var(--bg-tertiary);">
                            <th style="padding: 1rem; text-align: left; border: 1px solid var(--glass-border);">Feature</th>
                            <th style="padding: 1rem; text-align: center; border: 1px solid var(--glass-border);">User</th>
                            <th style="padding: 1rem; text-align: center; border: 1px solid var(--glass-border);">VIP</th>
                            <th style="padding: 1rem; text-align: center; border: 1px solid var(--glass-border);">Admin</th>
                            <th style="padding: 1rem; text-align: center; border: 1px solid var(--glass-border);">Owner</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 0.75rem; border: 1px solid var(--glass-border);">View Public Scripts</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                        </tr>
                        <tr style="background: rgba(255,255,255,0.02);">
                            <td style="padding: 0.75rem; border: 1px solid var(--glass-border);">Access VIP Content</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                        </tr>

                        <tr style="background: rgba(255,255,255,0.02);">
                            <td style="padding: 0.75rem; border: 1px solid var(--glass-border);">Upload to All Categories</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border: 1px solid var(--glass-border);">Admin Panel Access</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                        </tr>
                        <tr style="background: rgba(255,255,255,0.02);">
                            <td style="padding: 0.75rem; border: 1px solid var(--glass-border);">Manage Users & Scripts</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">❌</td>
                            <td style="padding: 0.75rem; text-align: center; border: 1px solid var(--glass-border);">✅</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="highlight-box" style="margin-top: 2rem;">
                <p><strong>Note:</strong> Your role is automatically determined by your Discord server status. To upgrade your role, join our Discord server and contact an administrator!</p>
            </div>
        </section>

        <!-- Privacy Policy -->
        <section id="privacy" class="info-section">
            <h2><i class="fas fa-shield-alt"></i> Privacy Policy</h2>
            <p>
                At TC Hub, we take your privacy seriously. This policy explains how we collect, use, and protect your personal information.
            </p>

            <h3>Information We Collect</h3>
            <p>When you use TC Hub, we collect the following information:</p>
            <ul>
                <li><strong>Discord Account Information:</strong> Username, Discord ID, email address, and avatar</li>
                <li><strong>Usage Data:</strong> Scripts you view, download, and save</li>
                <li><strong>Server Roles:</strong> Your Discord server roles to determine VIP status</li>
                <li><strong>IP Address:</strong> For security and analytics purposes</li>
            </ul>

            <h3>How We Use Your Information</h3>
            <ul>
                <li>To provide and maintain our service</li>
                <li>To verify your VIP status and grant appropriate access</li>
                <li>To improve user experience and website functionality</li>
                <li>To communicate important updates and announcements</li>
                <li>To prevent abuse and ensure platform security</li>
            </ul>

            <h3>Data Protection</h3>
            <p>
                We implement industry-standard security measures to protect your data. Your information is stored securely and is never sold to third parties. We only share data with Discord for authentication purposes.
            </p>

            <div class="highlight-box">
                <p><strong>Note:</strong> We do not store your Discord password. Authentication is handled securely through Discord's OAuth2 system.</p>
            </div>
        </section>

        <!-- Terms of Service -->
        <section id="terms" class="info-section">
            <h2><i class="fas fa-file-contract"></i> Terms of Service</h2>
            <p>
                By using TC Hub, you agree to the following terms and conditions:
            </p>

            <h3>User Responsibilities</h3>
            <ul>
                <li>You must be at least 13 years old to use this service</li>
                <li>You are responsible for maintaining the security of your account</li>
                <li>You agree not to abuse, harass, or spam other users</li>
                <li>You will not attempt to hack, exploit, or damage the platform</li>
                <li>You will respect intellectual property rights of content creators</li>
            </ul>

            <h3>Content Guidelines</h3>
            <ul>
                <li>Do not upload malicious or harmful content</li>
                <li>Respect copyright and intellectual property laws</li>
                <li>Do not share personal information of others without consent</li>
                <li>Keep content appropriate and family-friendly</li>
            </ul>

            <h3>VIP Membership</h3>
            <p>
                VIP status is determined by your Discord server role. VIP members get access to exclusive content and features. VIP status is non-transferable and subject to our discretion.
            </p>

            <h3>Termination</h3>
            <p>
                We reserve the right to suspend or terminate accounts that violate these terms or engage in harmful behavior. Banned users may lose access to all content and features.
            </p>
        </section>

        <!-- Cookies Policy -->
        <section id="cookies" class="info-section">
            <h2><i class="fas fa-cookie-bite"></i> Cookies Policy</h2>
            <p>
                TC Hub uses cookies to enhance your browsing experience and maintain your session.
            </p>

            <h3>What Are Cookies?</h3>
            <p>
                Cookies are small text files stored on your device that help us remember your preferences and keep you logged in.
            </p>

            <h3>Types of Cookies We Use</h3>
            <ul>
                <li><strong>Essential Cookies:</strong> Required for authentication and basic functionality</li>
                <li><strong>Session Cookies:</strong> Keep you logged in during your visit</li>
                <li><strong>Preference Cookies:</strong> Remember your settings and preferences</li>
                <li><strong>Analytics Cookies:</strong> Help us understand how users interact with the site</li>
            </ul>

            <h3>Managing Cookies</h3>
            <p>
                You can control cookies through your browser settings. However, disabling cookies may affect website functionality and prevent you from logging in.
            </p>

            <div class="highlight-box">
                <p><strong>Important:</strong> Session cookies are essential for the website to function. Disabling them will prevent you from using TC Hub.</p>
            </div>
        </section>

        <!-- DMCA Policy -->
        <section id="dmca" class="info-section">
            <h2><i class="fas fa-copyright"></i> DMCA & Copyright</h2>
            <p>
                TC Hub respects intellectual property rights and complies with the Digital Millennium Copyright Act (DMCA).
            </p>

            <h3>Copyright Infringement</h3>
            <p>
                If you believe that content on TC Hub infringes your copyright, please contact us with the following information:
            </p>
            <ul>
                <li>Your contact information (name, email, phone)</li>
                <li>Description of the copyrighted work</li>
                <li>URL or location of the infringing content</li>
                <li>A statement of good faith belief</li>
                <li>A statement of accuracy under penalty of perjury</li>
                <li>Your physical or electronic signature</li>
            </ul>

            <h3>Counter-Notification</h3>
            <p>
                If your content was removed due to a DMCA claim and you believe it was removed in error, you may file a counter-notification.
            </p>

            <h3>Repeat Infringers</h3>
            <p>
                Users who repeatedly infringe copyright will have their accounts terminated.
            </p>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="info-section">
            <h2><i class="fas fa-envelope"></i> Contact Us</h2>
            <p>
                Have questions, concerns, or feedback? We'd love to hear from you!
            </p>

            <h3>Get in Touch</h3>
            <ul>
                <li><strong>Discord Server:</strong> <a href="<?= DISCORD_INVITE_URL ?>" target="_blank" style="color: var(--accent-primary);">Join our Discord</a></li>
                <li><strong>Report Issues:</strong> Use the report button on any script page</li>
                <li><strong>Admin Contact:</strong> Contact server administrators through Discord</li>
            </ul>

            <div class="highlight-box">
                <p><strong>Response Time:</strong> We typically respond to inquiries within 24-48 hours. For urgent matters, please contact us through Discord.</p>
            </div>
        </section>

        <div class="last-updated">
            <p>Last Updated: January 10, 2026</p>
            <p>© 2026 TC Hub. All rights reserved.</p>
        </div>
    </div>

    <script>
        // Smooth scroll for navigation links
        document.querySelectorAll('.info-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetSection = document.querySelector(targetId);
                
                if (targetSection) {
                    targetSection.scrollIntoView({ behavior: 'smooth' });
                    
                    // Update active link
                    document.querySelectorAll('.info-nav a').forEach(a => a.classList.remove('active'));
                    this.classList.add('active');
                }
            });
        });

        // Update active link on scroll
        window.addEventListener('scroll', function() {
            const sections = document.querySelectorAll('.info-section');
            const navLinks = document.querySelectorAll('.info-nav a');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.clientHeight;
                if (pageYOffset >= sectionTop - 100) {
                    current = section.getAttribute('id');
                }
            });

            navLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + current) {
                    link.classList.add('active');
                }
            });
        });
    </script>

    <?php include 'includes/dmca-badge.php'; ?>
    <?php include 'includes/dmca-footer.php'; ?>
</body>
</html>
