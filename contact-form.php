<?php
// --- Lucianna Law – contact-form.php (IMPROVED) ---

// 1. Runtime error handling
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
error_reporting(E_ALL);

// 2. Process POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo '<strong>Error:</strong> Invalid request method.';
    error_log('Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
    exit;
}

// 3. Verify Google reCAPTCHA
$recaptchaSecret = '6LeknVorAAAAAA8skuRfPYkigOrPXwQNoDMxUzDw';
$recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

if (empty($recaptchaResponse)) {
    echo '<strong>Error:</strong> Please complete the CAPTCHA.';
    exit;
}

// cURL setup for reCAPTCHA verification
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'secret' => $recaptchaSecret,
    'response' => $recaptchaResponse,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$verifyResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($verifyResponse === false || !empty($curlError)) {
    echo '<strong>Error:</strong> CAPTCHA verification failed due to connection error. Please try again.';
    error_log('CAPTCHA cURL error: ' . $curlError);
    exit;
}

if ($httpCode !== 200) {
    echo '<strong>Error:</strong> CAPTCHA verification failed. Please try again.';
    error_log('CAPTCHA HTTP error: ' . $httpCode);
    exit;
}

$responseData = json_decode($verifyResponse, true);

// If JSON parse fails
if (!$responseData) {
    echo '<strong>Error:</strong> CAPTCHA verification failed. Invalid response format.';
    error_log('CAPTCHA JSON decode failed: ' . json_last_error_msg());
    exit;
}

// Check success from Google
if (!isset($responseData['success']) || $responseData['success'] !== true) {
    $errorCodes = isset($responseData['error-codes']) ? implode(', ', $responseData['error-codes']) : 'unknown';
    
    // 🟨 Show error codes on screen temporarily for debugging
    echo '<strong>Error:</strong> CAPTCHA verification failed. <br>Google says: <code>' . $errorCodes . '</code>';
    
    // Log as well
    error_log('CAPTCHA verification failed. Error codes: ' . $errorCodes);
    exit;
}

// Optional score check for v3
if (isset($responseData['score']) && $responseData['score'] < 0.5) {
    echo '<strong>Error:</strong> CAPTCHA score too low. Please try again.';
    error_log('CAPTCHA score too low: ' . $responseData['score']);
    exit;
}

// 4. Sanitize & validate inputs
$firstName = htmlspecialchars(trim($_POST['first_name'] ?? ''));
$lastName  = htmlspecialchars(trim($_POST['last_name']  ?? ''));
$phone     = htmlspecialchars(trim($_POST['phone']      ?? ''));
$email     = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$comment   = htmlspecialchars(trim($_POST['comment']    ?? ''));

// Required fields
if (empty($firstName) || empty($lastName) || empty($phone) || empty($email)) {
    echo '<strong>Error:</strong> All fields except "Comment" are required.<br>';
    error_log('Validation failed: Missing required fields.');
    exit;
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo '<strong>Error:</strong> Invalid email format.<br>';
    error_log("Validation failed: Invalid email format ($email).");
    exit;
}

// Validate phone
if (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
    echo '<strong>Error:</strong> Invalid phone number format.<br>';
    error_log("Validation failed: Invalid phone format ($phone).");
    exit;
}

// 5. Send Email with Better Headers
$currentDateTime = date("d/m/Y H:i:s");
$subject  = 'New Consultation Request - LuciannaLaw.com';
$body     = "NEW CONSULTATION REQUEST\n"
          . "========================\n\n"
          . "First Name:  $firstName\n"
          . "Last Name:   $lastName\n"
          . "Phone:       $phone\n"
          . "Email:       $email\n"
          . "Submitted:   $currentDateTime\n"
          . "IP Address:  " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n\n"
          . "Comment:\n" . str_repeat('-', 40) . "\n$comment\n" . str_repeat('-', 40) . "\n\n"
          . "This email was sent from the contact form on LuciannaLaw.com";

// Get your domain name dynamically
$domain = $_SERVER['HTTP_HOST'] ?? 'luciannalaw.com';
$fromEmail = "noreply@$domain";

// Improved headers for better deliverability
$headers  = "From: LuciannaLaw Contact Form <$fromEmail>\r\n"
          . "Reply-To: $email\r\n"
          . "Return-Path: $fromEmail\r\n"
          . "X-Mailer: PHP/" . phpversion() . "\r\n"
          . "X-Priority: 3\r\n"
          . "MIME-Version: 1.0\r\n"
          . "Content-Type: text/plain; charset=UTF-8\r\n"
          . "Content-Transfer-Encoding: 8bit\r\n";

// Try sending to each email individually (better for spam filters)
$recipients = [
    'sawassay1@gmail.com',
    'jose@compumaxllc.com',
    'wassay@compumaxllc.com', 
   
];

$successCount = 0;
$errors = [];

foreach ($recipients as $recipient) {
    if (mail($recipient, $subject, $body, $headers)) {
        $successCount++;
        error_log("Email sent successfully to: $recipient");
    } else {
        $errors[] = $recipient;
        error_log("Email failed to send to: $recipient");
    }
}

// 6. Respond based on results
if ($successCount > 0) {
    if (count($errors) > 0) {
        error_log("Partial email delivery failure. Failed recipients: " . implode(', ', $errors));
    }
    
    echo '<!DOCTYPE html><html><head><title>Redirecting...</title></head><body>
            <script>window.location.href="thankyou.html";</script></body></html>';
    exit;
}

echo '<strong>Error:</strong> Failed to send email. Please try again later.';
error_log("Complete mail sending failure. All recipients failed: " . implode(', ', $recipients));