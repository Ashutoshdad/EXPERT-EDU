<?php
// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set content type
header('Content-Type: application/json');

// Enable CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuration
$config = [
    'smtp_host' => 'smtp.gmail.com', // Change to your SMTP server
    'smtp_port' => 587,
    'smtp_username' => 'your-email@gmail.com', // Change to your email
    'smtp_password' => 'your-app-password', // Change to your app password
    'from_email' => 'your-email@gmail.com',
    'from_name' => 'Expert Educational Consultancy',
    'to_email' => 'info@expertconsultancy.com', // Change to your receiving email
    'to_name' => 'Expert Educational Consultancy'
];

// Response function
function sendResponse($success, $message, $data = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response);
    exit();
}

// Validation functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone($phone) {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // Check if it's a valid length (10-15 digits)
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Rate limiting (simple file-based)
function checkRateLimit($ip) {
    $rate_limit_file = 'rate_limit.json';
    $max_requests = 5; // Maximum requests per hour
    $time_window = 3600; // 1 hour in seconds
    
    $current_time = time();
    $rate_data = [];
    
    if (file_exists($rate_limit_file)) {
        $rate_data = json_decode(file_get_contents($rate_limit_file), true) ?: [];
    }
    
    // Clean old entries
    foreach ($rate_data as $stored_ip => $requests) {
        $rate_data[$stored_ip] = array_filter($requests, function($timestamp) use ($current_time, $time_window) {
            return ($current_time - $timestamp) < $time_window;
        });
        if (empty($rate_data[$stored_ip])) {
            unset($rate_data[$stored_ip]);
        }
    }
    
    // Check current IP
    if (!isset($rate_data[$ip])) {
        $rate_data[$ip] = [];
    }
    
    if (count($rate_data[$ip]) >= $max_requests) {
        return false;
    }
    
    // Add current request
    $rate_data[$ip][] = $current_time;
    
    // Save rate data
    file_put_contents($rate_limit_file, json_encode($rate_data));
    
    return true;
}

// Main processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get client IP
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Check rate limiting
        if (!checkRateLimit($client_ip)) {
            sendResponse(false, 'Too many requests. Please try again later.');
        }
        
        // Get and validate input data
        $firstName = sanitizeInput($_POST['firstName'] ?? '');
        $lastName = sanitizeInput($_POST['lastName'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $program = sanitizeInput($_POST['program'] ?? '');
        $neetScore = sanitizeInput($_POST['neetScore'] ?? '');
        $preferredLocation = sanitizeInput($_POST['preferredLocation'] ?? '');
        $serviceType = sanitizeInput($_POST['serviceType'] ?? '');
        $message = sanitizeInput($_POST['message'] ?? '');
        $newsletter = isset($_POST['newsletter']) ? 'Yes' : 'No';
        $privacy = isset($_POST['privacy']);
        
        // Validation
        $errors = [];
        
        if (empty($firstName)) {
            $errors[] = 'First name is required';
        }
        
        if (empty($lastName)) {
            $errors[] = 'Last name is required';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!validateEmail($email)) {
            $errors[] = 'Please enter a valid email address';
        }
        
        if (empty($phone)) {
            $errors[] = 'Phone number is required';
        } elseif (!validatePhone($phone)) {
            $errors[] = 'Please enter a valid phone number';
        }
        
        if (empty($program)) {
            $errors[] = 'Program of interest is required';
        }
        
        if (empty($serviceType)) {
            $errors[] = 'Service type is required';
        }
        
        if (empty($message)) {
            $errors[] = 'Message is required';
        }
        
        if (!$privacy) {
            $errors[] = 'You must agree to the Privacy Policy and Terms of Service';
        }
        
        if (!empty($errors)) {
            sendResponse(false, 'Please fix the following errors: ' . implode(', ', $errors));
        }
        
        // Prepare email content
        $subject = 'New Inquiry from Expert Educational Consultancy Website';
        
        $email_body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .header { background-color: #0066cc; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .field { margin-bottom: 15px; }
                .field strong { color: #0066cc; }
                .footer { background-color: #f8f9fa; padding: 15px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h2>New Inquiry - Expert Educational Consultancy</h2>
            </div>
            <div class='content'>
                <div class='field'><strong>Name:</strong> {$firstName} {$lastName}</div>
                <div class='field'><strong>Email:</strong> {$email}</div>
                <div class='field'><strong>Phone:</strong> {$phone}</div>
                <div class='field'><strong>Program of Interest:</strong> " . strtoupper($program) . "</div>
                <div class='field'><strong>Service Required:</strong> {$serviceType}</div>
                " . (!empty($neetScore) ? "<div class='field'><strong>NEET Score:</strong> {$neetScore}</div>" : "") . "
                " . (!empty($preferredLocation) ? "<div class='field'><strong>Preferred Location:</strong> {$preferredLocation}</div>" : "") . "
                <div class='field'><strong>Newsletter Subscription:</strong> {$newsletter}</div>
                <div class='field'><strong>Message:</strong><br>{$message}</div>
                <div class='field'><strong>Submitted:</strong> " . date('Y-m-d H:i:s') . "</div>
                <div class='field'><strong>IP Address:</strong> {$client_ip}</div>
            </div>
            <div class='footer'>
                <p>This inquiry was submitted through the Expert Educational Consultancy website contact form.</p>
            </div>
        </body>
        </html>
        ";
        
        // Save to database
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare("INSERT INTO inquiries (name, email, phone, program, neet_score, preferred_location, service_type, message, subscribe_newsletter, privacy_agreed, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $firstName . ' ' . $lastName,
                $email,
                $phone,
                $program,
                $neetScore,
                $preferredLocation,
                $serviceType,
                $message,
                $newsletter === 'Yes' ? 1 : 0,
                $privacy ? 1 : 0,
                $client_ip,
                $_SERVER['HTTP_USER_AGENT']
            ]);
            $inquiry_id = $pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            // Fallback to file storage if database fails
            $inquiry_data = [
                'timestamp' => date('Y-m-d H:i:s'),
                'name' => $firstName . ' ' . $lastName,
                'email' => $email,
                'phone' => $phone,
                'program' => $program,
                'neet_score' => $neetScore,
                'preferred_location' => $preferredLocation,
                'service_type' => $serviceType,
                'message' => $message,
                'subscribe_newsletter' => $newsletter === 'Yes' ? 1 : 0,
                'privacy_agreed' => $privacy ? 1 : 0,
                'ip_address' => $client_ip,
                'user_agent' => $_SERVER['HTTP_USER_AGENT']
            ];
            
            if (!is_dir($data_dir)) {
                mkdir($data_dir, 0755, true);
            }
            $filename = $data_dir . '/inquiry_' . date('Y-m-d_His') . '_' . uniqid() . '.json';
            file_put_contents($filename, json_encode($inquiry_data, JSON_PRETTY_PRINT));
        }
        
        // Send email (using PHP's mail function - in production, use PHPMailer or similar)
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $config['from_name'] . ' <' . $config['from_email'] . '>',
            'Reply-To: ' . $email,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $mail_sent = mail($config['to_email'], $subject, $email_body, implode("\r\n", $headers));
        
        // Send auto-reply to user
        $auto_reply_subject = 'Thank you for contacting Expert Educational Consultancy';
        $auto_reply_body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .header { background-color: #0066cc; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .footer { background-color: #f8f9fa; padding: 15px; text-align: center; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h2>Thank You for Your Inquiry</h2>
            </div>
            <div class='content'>
                <p>Dear {$firstName} {$lastName},</p>
                <p>Thank you for contacting Expert Educational Consultancy. We have received your inquiry regarding {$program} admissions and will get back to you within 24 hours.</p>
                <p><strong>Your Inquiry Details:</strong></p>
                <ul>
                    <li>Program: " . strtoupper($program) . "</li>
                    <li>Service: {$serviceType}</li>
                    <li>Submitted: " . date('Y-m-d H:i:s') . "</li>
                </ul>
                <p>In the meantime, you can:</p>
                <ul>
                    <li>Call us at +91-11-4567-8900 for immediate assistance</li>
                    <li>WhatsApp us at +91-98765-43210</li>
                    <li>Visit our website for more information</li>
                </ul>
                <p>Best regards,<br>Expert Educational Consultancy Team</p>
            </div>
            <div class='footer'>
                <p>Expert Educational Consultancy - AI Powered, Data Driven Medical Admission Guidance Since 1995</p>
            </div>
        </body>
        </html>
        ";
        
        $auto_reply_headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $config['from_name'] . ' <' . $config['from_email'] . '>',
            'X-Mailer: PHP/' . phpversion()
        ];
        
        mail($email, $auto_reply_subject, $auto_reply_body, implode("\r\n", $auto_reply_headers));
        
        // Success response
        sendResponse(true, 'Thank you for your inquiry! We will get back to you within 24 hours.', [
            'inquiry_id' => count($inquiries),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch (Exception $e) {
        error_log('Contact form error: ' . $e->getMessage());
        sendResponse(false, 'An error occurred while processing your request. Please try again or contact us directly.');
    }
} else {
    sendResponse(false, 'Invalid request method');
}
?>
