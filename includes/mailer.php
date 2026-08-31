<?php
/**
 * SMTP Mailer Utility for TC Hub
 * Sends verification OTPs and transactional emails using direct SMTP sockets.
 */

if (!defined('SMTP_HOST')) {
    require_once __DIR__ . '/../config.php';
}

/**
 * Send an email via SMTP socket
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $htmlContent HTML body content
 * @param string $altBody Plain text body content
 * @return array ['success' => bool, 'message' => string]
 */
function sendSMTPMail($to, $subject, $htmlContent, $altBody = '') {
    // If SMTP is disabled in config, log and return simulation success
    if (defined('SMTP_ENABLED') && !SMTP_ENABLED) {
        error_log("[SMTP_SIMULATION] To: $to | Subject: $subject | Content: $altBody");
        return ['success' => true, 'message' => 'Simulated: SMTP_ENABLED is false (logged to server)'];
    }

    $host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
    $username = defined('SMTP_USER') ? SMTP_USER : '';
    $password = defined('SMTP_PASS') ? SMTP_PASS : '';
   $contextOptions = [
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true
    ]
];
$context = stream_context_create($contextOptions);

$socket = @stream_socket_client(
    $connectHost . ':' . $port,
    $errno,
    $errstr,
    $timeout,
    STREAM_CLIENT_CONNECT,
    $context
);
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'TC Hub Support';
    $encryption = defined('SMTP_ENCRYPTION') ? strtolower(SMTP_ENCRYPTION) : 'tls';
    $timeout = 15;

    $connectHost = ($encryption === 'ssl') ? 'ssl://' . $host : $host;

    $socket = @fsockopen($connectHost, $port, $errno, $errstr, $timeout);
    if (!$socket) {
        $msg = "SMTP Connection failed: $errstr ($errno)";
        error_log($msg);
        return ['success' => false, 'message' => $msg];
    }

    // Helper to read SMTP server response
    $getResponse = function($sock) {
        $data = '';
        while ($str = fgets($sock, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === ' ') {
                break;
            }
        }
        return $data;
    };

    // Helper to send SMTP command and verify code
    $sendCommand = function($sock, $cmd, $expectedCode) use ($getResponse) {
        fputs($sock, $cmd . "\r\n");
        $resp = $getResponse($sock);
        $code = (int)substr($resp, 0, 3);
        if ($code !== (int)$expectedCode) {
            return ['ok' => false, 'response' => $resp];
        }
        return ['ok' => true, 'response' => $resp];
    };
// STARTTLS if TLS
if ($encryption === 'tls') {
    $res = $sendCommand($socket, "STARTTLS", 220);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'message' => "STARTTLS failed: " . $res['response']];
    }

    // Bỏ qua kiểm tra chứng chỉ SSL trên Stream
    stream_context_set_option($socket, 'ssl', 'verify_peer', false);
    stream_context_set_option($socket, 'ssl', 'verify_peer_name', false);
    stream_context_set_option($socket, 'ssl', 'allow_self_signed', true);

    // Enable TLS on the stream
    $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
    if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
        $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
    }
    if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
        $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
    }

    $cryptoOk = stream_socket_enable_crypto($socket, true, $cryptoMethod);
    if (!$cryptoOk) {
        fclose($socket);
        return ['success' => false, 'message' => "Failed to enable TLS encryption"];
    }

    // Re-send EHLO after encryption
    $res = $sendCommand($socket, "EHLO " . gethostname(), 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'message' => "EHLO after TLS failed: " . $res['response']];
    }
}
    // Read initial greeting
    // $greeting = $getResponse($socket);
    // if ((int)substr($greeting, 0, 3) !== 220) {
    //     fclose($socket);
    //     return ['success' => false, 'message' => "Invalid greeting: $greeting"];
    // }

    // EHLO
    $res = $sendCommand($socket, "EHLO " . gethostname(), 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'message' => "EHLO failed: " . $res['response']];
    }

    // STARTTLS if TLS
    if ($encryption === 'tls') {
        $res = $sendCommand($socket, "STARTTLS", 220);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'message' => "STARTTLS failed: " . $res['response']];
        }

        // Enable TLS on the stream
        $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        }
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }

        $cryptoOk = stream_socket_enable_crypto($socket, true, $cryptoMethod);
        if (!$cryptoOk) {
            fclose($socket);
            return ['success' => false, 'message' => "Failed to enable TLS encryption"];
        }

        // Re-send EHLO after encryption
        $res = $sendCommand($socket, "EHLO " . gethostname(), 250);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'message' => "EHLO after TLS failed: " . $res['response']];
        }
    }

    // AUTH LOGIN if credentials provided
    if (!empty($username) && !empty($password)) {
        $res = $sendCommand($socket, "AUTH LOGIN", 334);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'message' => "AUTH LOGIN failed: " . $res['response']];
        }

        $res = $sendCommand($socket, base64_encode($username), 334);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'message' => "Username failed: " . $res['response']];
        }

        $res = $sendCommand($socket, base64_encode($password), 235);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'message' => "Password rejected: " . $res['response']];
        }
    }

    // MAIL FROM
    $res = $sendCommand($socket, "MAIL FROM: <$from>", 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'message' => "MAIL FROM failed: " . $res['response']];
    }

    // RCPT TO
    $res = $sendCommand($socket, "RCPT TO: <$to>", 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'message' => "RCPT TO failed: " . $res['response']];
    }

    // DATA
    $res = $sendCommand($socket, "DATA", 354);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'message' => "DATA start failed: " . $res['response']];
    }

    // Build Headers & MIME message
    $boundary = "----=_NextPart_" . md5(uniqid(time()));
    $headers = [
        "MIME-Version: 1.0",
        "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>",
        "To: <$to>",
        "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
        "Date: " . date("r"),
        "Content-Type: multipart/alternative; boundary=\"$boundary\"",
        "X-Mailer: TC-Hub-Mailer/1.0"
    ];

    $body = implode("\r\n", $headers) . "\r\n\r\n";

    if (!empty($altBody)) {
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($altBody)) . "\r\n";
    }

    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($htmlContent)) . "\r\n";
    $body .= "--$boundary--\r\n";
    $body .= "\r\n.";

    fputs($socket, $body . "\r\n");
    $dataResp = $getResponse($socket);
    if ((int)substr($dataResp, 0, 3) !== 250) {
        fclose($socket);
        return ['success' => false, 'message' => "Data submission failed: $dataResp"];
    }

    // QUIT
    $sendCommand($socket, "QUIT", 221);
    fclose($socket);

    return ['success' => true, 'message' => 'Email sent successfully'];
}

/**
 * Generate and send Email Verification OTP
 */
function sendVerificationOtpEmail($toEmail, $recipientName, $otpCode) {
    $subject = "🔒 [B2 Store] Mã xác thực đăng ký tài khoản của bạn: $otpCode";
    
    $html = '
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: "Segoe UI", Arial, sans-serif; background-color: #09090b; color: #f8fafc; margin: 0; padding: 20px; }
            .container { max-width: 540px; margin: 0 auto; background: #161b22; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); padding: 30px; }
            .logo { text-align: center; margin-bottom: 25px; }
            .logo h1 { color: #ffffff; margin: 0; font-size: 28px; letter-spacing: 2px; }
            .content { line-height: 1.6; color: #cbd5e1; font-size: 15px; }
            .otp-box { text-align: center; margin: 30px 0; padding: 20px; background: rgba(255,255,255,0.08); border: 2px dashed #ffffff; border-radius: 10px; }
            .otp-code { font-size: 36px; font-weight: bold; letter-spacing: 8px; color: #ffffff; font-family: monospace; }
            .footer { font-size: 12px; color: #64748b; text-align: center; margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 15px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="logo">
                <h1>TC HUB</h1>
            </div>
            <div class="content">
                <p>Xin chào <strong>' . htmlspecialchars($recipientName) . '</strong>,</p>
                <p>Cảm ơn bạn đã đăng ký tài khoản tại <strong>TC Hub</strong>. Để hoàn tất kích hoạt tài khoản của bạn, vui lòng nhập mã xác thực OTP 6 số dưới đây:</p>
                
                <div class="otp-box">
                    <div style="font-size: 12px; color: #94a3b8; text-transform: uppercase; margin-bottom: 5px;">Mã xác thực của bạn</div>
                    <div class="otp-code">' . htmlspecialchars($otpCode) . '</div>
                    <div style="font-size: 12px; color: #94a3b8; margin-top: 5px;">Hiệu lực trong vòng 15 phút</div>
                </div>

                <p style="color: #94a3b8; font-size: 13px;">Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.</p>
            </div>
            <div class="footer">
                &copy; ' . date('Y') . ' TC Hub - Premium Scripts & Leaks. All rights reserved.
            </div>
        </div>
    </body>
    </html>';

    $altText = "B2 Store Verification OTP: $otpCode (Expires in 15 minutes).";

    return sendSMTPMail($toEmail, $subject, $html, $altText);
}

