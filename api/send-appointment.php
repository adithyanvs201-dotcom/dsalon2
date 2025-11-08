<?php
/**
 * Appointment Booking Email Handler
 * Sends email notification when an appointment is booked
 * Uses SMTP for reliable email delivery
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get form data
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$service = isset($_POST['service']) ? trim($_POST['service']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

// Validation
if (empty($name) || empty($phone) || empty($email) || empty($service)) {
    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email address.']);
    exit;
}

// Email configuration
$to = 'adithyanvs105@gmail.com';
$subject = 'New Appointment Booking - D Salon';

// WhatsApp configuration
$whatsapp_number = '917907675024'; // Your WhatsApp Business number (with country code, no + or spaces)
$whatsapp_enabled = true; // Set to false to disable WhatsApp notifications

// WhatsApp API Configuration (for auto-send)
// Option 1: Using Twilio WhatsApp API
$whatsapp_api_provider = 'twilio'; // Options: 'twilio', '360dialog', 'custom'
$whatsapp_api_sid = ''; // Twilio Account SID
$whatsapp_api_token = ''; // Twilio Auth Token
$whatsapp_api_from = 'whatsapp:+14155238886'; // Twilio WhatsApp number (format: whatsapp:+countrycode+number)

// Option 2: Using 360dialog API
$whatsapp_360dialog_api_key = ''; // 360dialog API Key
$whatsapp_360dialog_api_url = 'https://waba.360dialog.io/v1/messages';

// Option 3: Using custom WhatsApp API
$whatsapp_custom_api_url = ''; // Your custom WhatsApp API endpoint
$whatsapp_custom_api_key = ''; // Your custom API key

// Email body
$emailBody = "
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #2d7a84; color: #fff; padding: 20px; text-align: center; }
        .content { background: #f8f9fa; padding: 20px; margin-top: 20px; }
        .field { margin-bottom: 15px; }
        .label { font-weight: bold; color: #2d7a84; }
        .value { margin-top: 5px; padding: 10px; background: #fff; border-left: 3px solid #2d7a84; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>New Appointment Booking</h2>
        </div>
        <div class='content'>
            <div class='field'>
                <div class='label'>Customer Name:</div>
                <div class='value'>" . htmlspecialchars($name) . "</div>
            </div>
            <div class='field'>
                <div class='label'>Phone Number:</div>
                <div class='value'>" . htmlspecialchars($phone) . "</div>
            </div>
            <div class='field'>
                <div class='label'>Email Address:</div>
                <div class='value'>" . htmlspecialchars($email) . "</div>
            </div>
            <div class='field'>
                <div class='label'>Service Requested:</div>
                <div class='value'>" . htmlspecialchars($service) . "</div>
            </div>
";

if (!empty($message)) {
    $emailBody .= "
            <div class='field'>
                <div class='label'>Additional Message:</div>
                <div class='value'>" . htmlspecialchars($message) . "</div>
            </div>
    ";
}

$emailBody .= "
        </div>
        <div class='footer'>
            <p>This is an automated email from D Salon website.</p>
            <p>Booking Date: " . date('Y-m-d H:i:s') . "</p>
        </div>
    </div>
</body>
</html>
";

// SMTP Configuration - Gmail
// IMPORTANT: You need to create an App Password in your Gmail account
// Go to: Google Account > Security > 2-Step Verification > App Passwords
$smtp_host = 'smtp.gmail.com';
$smtp_port = 587;
$smtp_username = 'adithyanvs105@gmail.com'; // Your Gmail address
$smtp_password = 'jpamiukqisqepkh'; // Gmail App Password (jpam iquk qisq epkh)
$smtp_from_email = 'adithyanvs105@gmail.com';
$smtp_from_name = 'D Salon';

// Function to send email using SMTP
function sendEmailSMTP($to, $subject, $body, $from_email, $from_name, $smtp_host, $smtp_port, $smtp_username, $smtp_password) {
    // Create socket connection
    $socket = @fsockopen($smtp_host, $smtp_port, $errno, $errstr, 30);
    
    if (!$socket) {
        return ['success' => false, 'error' => "Failed to connect to SMTP server: $errstr ($errno)"];
    }
    
    // Read server greeting
    $response = fgets($socket, 515);
    if (substr($response, 0, 3) != '220') {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP server error: ' . $response];
    }
    
    // Send EHLO
    fputs($socket, "EHLO " . $smtp_host . "\r\n");
    // Read all EHLO response lines
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        if (substr($line, 3, 1) == ' ') break; // Last line of multi-line response
    }
    
    // Start TLS
    fputs($socket, "STARTTLS\r\n");
    // Read all STARTTLS response lines
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        if (substr($line, 3, 1) == ' ') break; // Last line
    }
    
    if (substr($response, 0, 3) != '220') {
        fclose($socket);
        return ['success' => false, 'error' => 'STARTTLS failed: ' . trim($response)];
    }
    
    // Enable crypto
    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        return ['success' => false, 'error' => 'Failed to enable TLS encryption'];
    }
    
    // Send EHLO again after TLS
    fputs($socket, "EHLO " . $smtp_host . "\r\n");
    // Read all EHLO response lines
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        if (substr($line, 3, 1) == ' ') break; // Last line
    }
    
    // Authenticate
    fputs($socket, "AUTH LOGIN\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '334') {
        fclose($socket);
        return ['success' => false, 'error' => 'AUTH LOGIN failed: ' . $response];
    }
    
    fputs($socket, base64_encode($smtp_username) . "\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '334') {
        fclose($socket);
        return ['success' => false, 'error' => 'Username rejected: ' . $response];
    }
    
    fputs($socket, base64_encode($smtp_password) . "\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '235') {
        fclose($socket);
        return ['success' => false, 'error' => 'Authentication failed: ' . $response . ' - Check your App Password'];
    }
    
    // Send email
    fputs($socket, "MAIL FROM: <$from_email>\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '250') {
        fclose($socket);
        return ['success' => false, 'error' => 'MAIL FROM failed: ' . $response];
    }
    
    fputs($socket, "RCPT TO: <$to>\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '250') {
        fclose($socket);
        return ['success' => false, 'error' => 'RCPT TO failed: ' . $response];
    }
    
    fputs($socket, "DATA\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '354') {
        fclose($socket);
        return ['success' => false, 'error' => 'DATA command failed: ' . $response];
    }
    
    // Email headers - Note: $email variable needs to be passed or use $from_email
    $replyTo = isset($GLOBALS['customer_email']) ? $GLOBALS['customer_email'] : $from_email;
    $headers = "From: $from_name <$from_email>\r\n";
    $headers .= "To: <$to>\r\n";
    $headers .= "Reply-To: $replyTo\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    fputs($socket, "Subject: $subject\r\n");
    fputs($socket, $headers);
    fputs($socket, "\r\n");
    fputs($socket, $body . "\r\n");
    fputs($socket, ".\r\n");
    $response = fgets($socket, 515);
    
    fputs($socket, "QUIT\r\n");
    fclose($socket);
    
    if (substr($response, 0, 3) == '250') {
        return ['success' => true];
    } else {
        return ['success' => false, 'error' => 'Failed to send email: ' . $response];
    }
}

// Send email using SMTP only
$emailSent = false;
$emailError = '';

// Set customer email in global for Reply-To header
$GLOBALS['customer_email'] = $email;

$smtpResult = sendEmailSMTP($to, $subject, $emailBody, $smtp_from_email, $smtp_from_name, $smtp_host, $smtp_port, $smtp_username, $smtp_password);

if ($smtpResult['success']) {
    $emailSent = true;
} else {
    $emailError = $smtpResult['error'];
}

// Function to send WhatsApp message automatically
function sendWhatsAppMessage($to_number, $message, $provider = 'twilio', $config = []) {
    $to_whatsapp = "whatsapp:+{$to_number}";
    
    // Option 1: Using Twilio WhatsApp API
    if ($provider === 'twilio' && !empty($config['sid']) && !empty($config['token'])) {
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$config['sid']}/Messages.json";
        
        $data = [
            'From' => $config['from'],
            'To' => $to_whatsapp,
            'Body' => $message
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "{$config['sid']}:{$config['token']}");
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 201) {
            return ['success' => true, 'method' => 'twilio', 'message' => 'WhatsApp message sent successfully'];
        } else {
            $error = json_decode($response, true);
            return ['success' => false, 'error' => 'Twilio error: ' . ($error['message'] ?? 'Unknown error')];
        }
    }
    
    // Option 2: Using 360dialog API
    if ($provider === '360dialog' && !empty($config['api_key'])) {
        $url = $config['api_url'] ?? 'https://waba.360dialog.io/v1/messages';
        
        $data = [
            'to' => $to_number,
            'type' => 'text',
            'text' => ['body' => $message]
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'D360-API-KEY: ' . $config['api_key']
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200 || $httpCode == 201) {
            return ['success' => true, 'method' => '360dialog', 'message' => 'WhatsApp message sent successfully'];
        } else {
            $error = json_decode($response, true);
            return ['success' => false, 'error' => '360dialog error: ' . ($error['error']['message'] ?? 'Unknown error')];
        }
    }
    
    // Option 3: Using custom API
    if ($provider === 'custom' && !empty($config['api_url'])) {
        $data = [
            'to' => $to_number,
            'message' => $message
        ];
        
        $ch = curl_init($config['api_url']);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $headers = ['Content-Type: application/json'];
        if (!empty($config['api_key'])) {
            $headers[] = 'Authorization: Bearer ' . $config['api_key'];
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200 || $httpCode == 201) {
            return ['success' => true, 'method' => 'custom', 'message' => 'WhatsApp message sent successfully'];
        } else {
            return ['success' => false, 'error' => 'Custom API error: HTTP ' . $httpCode];
        }
    }
    
    // Fallback: Return WhatsApp link if no API configured
    $encoded_message = urlencode($message);
    $whatsapp_link = "https://wa.me/{$to_number}?text={$encoded_message}";
    
    return ['success' => true, 'link' => $whatsapp_link, 'method' => 'link', 'note' => 'No API configured. Using click-to-chat link.'];
}

// Prepare WhatsApp message
$whatsapp_message = "🆕 *New Appointment Booking - D Salon*\n\n";
$whatsapp_message .= "👤 *Name:* {$name}\n";
$whatsapp_message .= "📞 *Phone:* {$phone}\n";
$whatsapp_message .= "📧 *Email:* {$email}\n";
$whatsapp_message .= "✂️ *Service:* {$service}\n";
if (!empty($message)) {
    $whatsapp_message .= "💬 *Message:* {$message}\n";
}
$whatsapp_message .= "\n📅 *Date:* " . date('Y-m-d H:i:s');

// Send WhatsApp notification automatically
$whatsappSent = false;
$whatsappLink = '';
$whatsappError = '';

if ($whatsapp_enabled) {
    // Prepare API configuration based on provider
    $api_config = [];
    
    if ($whatsapp_api_provider === 'twilio' && !empty($whatsapp_api_sid) && !empty($whatsapp_api_token)) {
        $api_config = [
            'sid' => $whatsapp_api_sid,
            'token' => $whatsapp_api_token,
            'from' => $whatsapp_api_from
        ];
    } elseif ($whatsapp_api_provider === '360dialog' && !empty($whatsapp_360dialog_api_key)) {
        $api_config = [
            'api_key' => $whatsapp_360dialog_api_key,
            'api_url' => $whatsapp_360dialog_api_url
        ];
    } elseif ($whatsapp_api_provider === 'custom' && !empty($whatsapp_custom_api_url)) {
        $api_config = [
            'api_url' => $whatsapp_custom_api_url,
            'api_key' => $whatsapp_custom_api_key
        ];
    }
    
    $whatsappResult = sendWhatsAppMessage($whatsapp_number, $whatsapp_message, $whatsapp_api_provider, $api_config);
    
    if ($whatsappResult['success']) {
        $whatsappSent = true;
        if (isset($whatsappResult['link'])) {
            $whatsappLink = $whatsappResult['link'];
        }
    } else {
        $whatsappError = $whatsappResult['error'] ?? 'Failed to send WhatsApp message';
        // Still provide link as fallback
        $encoded_message = urlencode($whatsapp_message);
        $whatsappLink = "https://wa.me/{$whatsapp_number}?text={$encoded_message}";
    }
}

// Always save to log file
$logEntry = date('Y-m-d H:i:s') . " - Appointment: {$name} ({$email}) - Phone: {$phone} - Service: {$service}" . (!empty($message) ? " - Message: {$message}" : "") . "\n";
@file_put_contents('appointments.log', $logEntry, FILE_APPEND);

// Prepare response
$response = [
    'success' => true,
    'message' => 'Thank you, ' . $name . '! We have received your appointment request. We will contact you soon.'
];

if ($emailSent) {
    $response['email_sent'] = true;
} else {
    $response['email_sent'] = false;
    $response['email_error'] = $emailError;
}

if ($whatsappSent && !empty($whatsappLink)) {
    $response['whatsapp_link'] = $whatsappLink;
    $response['whatsapp_sent'] = true;
}

echo json_encode($response);
?>
