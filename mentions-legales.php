<?php
require_once 'config.php';

$isLoggedIn = isset($_SESSION['user']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Legal Notice - TC Hub</title>
    <meta name="description" content="Legal notice and legal information for TC Hub">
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

        .legal-page {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }

        .legal-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid var(--glass-border);
        }

        .legal-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .legal-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .legal-section {
            background: var(--bg-secondary);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .legal-section h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .legal-section h2 i {
            color: var(--accent-primary);
        }

        .legal-section h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            color: var(--text-primary);
        }

        .legal-section p {
            color: var(--text-secondary);
            line-height: 1.8;
            margin-bottom: 1rem;
        }

        .legal-section ul {
            color: var(--text-secondary);
            line-height: 1.8;
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .legal-section li {
            margin-bottom: 0.5rem;
        }

        .legal-section strong {
            color: var(--text-primary);
            font-weight: 600;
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
    </style>
</head>
<body>
    <div class="legal-page">
        <a href="<?php echo $isLoggedIn ? 'dashboard.php' : 'index.php'; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>

        <div class="legal-header">
            <h1>Legal Notice</h1>
            <p>Legal and regulatory information concerning TC Hub</p>
        </div>

        <!-- Site Publisher -->
        <section class="legal-section">
            <h2><i class="fas fa-building"></i> Site Publisher</h2>
            <p><strong>Site Name:</strong> TC Hub</p>
            <p><strong>Site URL:</strong> <a href="https://tchub.shop" style="color: var(--accent-primary);">https://tchub.shop</a></p>
            <p><strong>Owner:</strong> Tom Martin</p>
            <p><strong>Publication Manager:</strong> Tom Martin</p>
            <p><strong>Contact:</strong> Via our Discord server</p>
            <p><strong>Email:</strong> <a href="mailto:tom.martin.8877@gmail.com" style="color: var(--accent-primary);">tom.martin.8877@gmail.com</a></p>

        </section>

        <!-- Web Hosting -->
        <section class="legal-section">
            <h2><i class="fas fa-server"></i> Web Hosting</h2>
            <p><strong>Hosting Provider:</strong> IONOS SARL</p>
            <p><strong>Address:</strong> 7 Place de la Gare, BP 70109, 57200 Sarreguemines, France</p>
            <p><strong>Phone:</strong> +33 (0) 970 808 911</p>
            <p><strong>Website:</strong> <a href="https://www.ionos.fr" target="_blank" style="color: var(--accent-primary);">www.ionos.fr</a></p>
            <p><strong>Company Registration (SIRET):</strong> 431 303 775</p>
            <p><strong>VAT Number:</strong> FR 13 431303775</p>
        </section>

        <!-- Intellectual Property -->
        <section class="legal-section">
            <h2><i class="fas fa-copyright"></i> Intellectual Property</h2>
            <p>
                The entire content of this website is subject to French and international copyright and intellectual property laws. 
                All reproduction rights are reserved, including for downloadable documents and iconographic and photographic representations.
            </p>
            <p>
                The reproduction of all or part of this site on any electronic medium whatsoever is strictly prohibited without the express authorization of the publication director.
            </p>
            <div class="highlight-box">
                <p><strong>DMCA Protection:</strong> This site is protected by DMCA.com Protection Services. Any copyright violation will be prosecuted.</p>
            </div>
        </section>

        <!-- Personal Data Protection -->
        <section class="legal-section">
            <h2><i class="fas fa-shield-alt"></i> Personal Data Protection (GDPR)</h2>
            <h3>Data Collection</h3>
            <p>In accordance with the General Data Protection Regulation (GDPR), we collect the following data:</p>
            <ul>
                <li>Discord account information (username, ID, email, avatar)</li>
                <li>Discord roles to determine VIP status</li>
                <li>Usage data (scripts viewed, downloaded, saved)</li>
                <li>IP address for security and analytics purposes</li>
            </ul>

            <h3>Data Usage</h3>
            <p>Your data is used to:</p>
            <ul>
                <li>Provide and maintain our service</li>
                <li>Verify your VIP status and grant appropriate access</li>
                <li>Improve user experience and website functionality</li>
                <li>Communicate important updates and announcements</li>
                <li>Prevent abuse and ensure platform security</li>
            </ul>

            <h3>Your Rights</h3>
            <p>Under GDPR, you have the following rights:</p>
            <ul>
                <li><strong>Right of Access:</strong> You can request access to your personal data</li>
                <li><strong>Right to Rectification:</strong> You can request correction of your data</li>
                <li><strong>Right to Erasure:</strong> You can request deletion of your data</li>
                <li><strong>Right to Data Portability:</strong> You can request transfer of your data</li>
                <li><strong>Right to Object:</strong> You can object to the processing of your data</li>
            </ul>

            <p>To exercise these rights, contact us via our Discord server.</p>

            <h3>Data Retention</h3>
            <p>Your data is retained as long as your account is active. In case of account deletion, your data is deleted within 30 days.</p>

            <h3>Data Security</h3>
            <p>We implement appropriate technical and organizational security measures to protect your data against unauthorized access, modification, disclosure, or destruction.</p>
        </section>

        <!-- Cookies -->
        <section class="legal-section">
            <h2><i class="fas fa-cookie-bite"></i> Cookies</h2>
            <p>This site uses cookies to improve your browsing experience and maintain your session.</p>
            
            <h3>Types of Cookies Used</h3>
            <ul>
                <li><strong>Essential Cookies:</strong> Required for authentication and basic functionality</li>
                <li><strong>Session Cookies:</strong> Keep you logged in during your visit</li>
                <li><strong>Preference Cookies:</strong> Remember your settings and preferences</li>
                <li><strong>Analytics Cookies:</strong> Help us understand how users interact with the site</li>
            </ul>

            <h3>Cookie Management</h3>
            <p>You can control cookies through your browser settings. However, disabling cookies may affect website functionality and prevent you from logging in.</p>
        </section>

        <!-- Liability -->
        <section class="legal-section">
            <h2><i class="fas fa-exclamation-triangle"></i> Limitation of Liability</h2>
            <p>
                TC Hub makes every effort to provide users with available and verified information and/or tools, but cannot be held responsible for errors, unavailability of information, and/or the presence of viruses on its site.
            </p>
            <p>
                Users of the site are required to comply with the provisions of the law relating to data processing, files, and freedoms, violation of which is subject to criminal sanctions.
            </p>
            <p>
                TC Hub disclaims all responsibility for the use that could be made of the information and content present on the site.
            </p>
        </section>

        <!-- Applicable Law -->
        <section class="legal-section">
            <h2><i class="fas fa-gavel"></i> Applicable Law and Jurisdiction</h2>
            <p>
                These legal notices are governed by French law. In the event of a dispute and in the absence of an amicable agreement, the dispute will be brought before the French courts in accordance with the applicable rules of jurisdiction.
            </p>
        </section>

        <!-- Contact -->
        <section class="legal-section">
            <h2><i class="fas fa-envelope"></i> Contact</h2>
            <p>For any questions regarding this legal notice or to exercise your GDPR rights, you can contact us:</p>
            <ul>
                <li><strong>Via Discord:</strong> <a href="<?= DISCORD_INVITE_URL ?>" target="_blank" style="color: var(--accent-primary);">Join our Discord server</a></li>
                <li><strong>Via Email:</strong> <a href="mailto:tom.martin.8877@gmail.com" style="color: var(--accent-primary);">tom.martin.8877@gmail.com</a></li>
                <li><strong>Response Time:</strong> We commit to responding within 48 hours</li>
            </ul>
        </section>

        <div class="last-updated">
            <p>Last Updated: February 11, 2026</p>
            <p>© 2026 TC Hub. All rights reserved.</p>
        </div>
    </div>

    <?php include 'includes/dmca-badge.php'; ?>
    <?php include 'includes/dmca-footer.php'; ?>
</body>
</html>
