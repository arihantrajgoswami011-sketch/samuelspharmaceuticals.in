<?php
header('Content-Type: application/json');
// Allow from same origin or configure properly in production
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST allowed']);
    http_response_code(405);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);
if (!$data) {
    // Try form-encoded fallback
    $data = $_POST;
}

// Basic server-side validation and sanitization
$required = ['name','company','email','phone','product','quantity'];
foreach ($required as $f) {
    if (empty($data[$f])) {
        echo json_encode(['success' => false, 'message' => "Missing field: $f"]);
        http_response_code(400);
        exit;
    }
}

$name = filter_var($data['name'], FILTER_SANITIZE_STRING);
$company = filter_var($data['company'], FILTER_SANITIZE_STRING);
$email = filter_var($data['email'], FILTER_VALIDATE_EMAIL);
$phone = filter_var($data['phone'], FILTER_SANITIZE_STRING);
$product = filter_var($data['product'], FILTER_SANITIZE_STRING);
$quantity = filter_var($data['quantity'], FILTER_SANITIZE_STRING);
$message = isset($data['message']) ? filter_var($data['message'], FILTER_SANITIZE_STRING) : null;
$source = isset($data['source']) ? filter_var($data['source'], FILTER_SANITIZE_STRING) : 'website';

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Invalid email']);
    http_response_code(400);
    exit;
}

// Honeypot check (field: hp) to trap bots
if (!empty($data['hp'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Bad request']);
    exit;
}

$config = require __DIR__ . '/config.php';

// Rate limiting
require_once __DIR__ . '/rate_limiter.php';
$limiter = new RateLimiter(__DIR__ . '/rate_limit.json');
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rl = $limiter->allow($ip, $config['rate_limit'] ?? 10, $config['rate_window'] ?? 3600);
if (!$rl['allowed']) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests. Try again later.']);
    exit;
}

// Optional reCAPTCHA verification
if (!empty($config['recaptcha_secret'])) {
    $token = $data['recaptcha_token'] ?? null;
    if (!$token) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'reCAPTCHA token missing']);
        exit;
    }
    $resp = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . urlencode($config['recaptcha_secret']) . '&response=' . urlencode($token));
    $j = json_decode($resp, true);
    if (empty($j['success']) || (!empty($j['score']) && $j['score'] < 0.5)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'reCAPTCHA verification failed']);
        exit;
    }
}

// Phone validation
$phoneDigits = preg_replace('/[^0-9]/', '', $phone);
if (!preg_match('/^(?:91)?[6-9][0-9]{9}$/', $phoneDigits)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid phone number']);
    exit;
}
$phone = $phoneDigits;

$saveOk = false;
$dbErr = null;
try {
    $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']), $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $pdo->prepare('INSERT INTO enquiries (name, company, email, phone, product, quantity, message, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$name,$company,$email,$phone,$product,$quantity,$message,$source]);
    $saveOk = true;
} catch (Exception $e) {
    $dbErr = $e->getMessage();
}

// Send notification and auto-reply
$sent = false;
$autoReplySent = false;
$mailErr = null;
try {
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require __DIR__ . '/../vendor/autoload.php';
        }
    }
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) throw new Exception('PHPMailer not available. Install via Composer: composer require phpmailer/phpmailer');

    $mail = new PHPMailer\\PHPMailer\\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['mail_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['mail_username'];
    $mail->Password = $config['mail_password'];
    $mail->SMTPSecure = 'tls';
    $mail->Port = $config['mail_port'];
    $mail->setFrom($config['mail_from'], $config['mail_from_name']);
    $mail->addAddress($config['mail_to']);
    $mail->Subject = 'New Enquiry from Website';
    $body = "New Enquiry:\n\nName: $name\nCompany: $company\nEmail: $email\nPhone: $phone\nProduct: $product\nQuantity: $quantity\nMessage: $message\nSource: $source";
    $mail->Body = $body;
    $mail->send();
    $sent = true;

    // Auto reply
    $reply = new PHPMailer\\PHPMailer\\PHPMailer(true);
    $reply->isSMTP();
    $reply->Host = $config['mail_host'];
    $reply->SMTPAuth = true;
    $reply->Username = $config['mail_username'];
    $reply->Password = $config['mail_password'];
    $reply->SMTPSecure = 'tls';
    $reply->Port = $config['mail_port'];
    $reply->setFrom($config['mail_from'], $config['mail_from_name']);
    $reply->addAddress($email, $name);
    $reply->Subject = 'Thank you for contacting Samuels Pharmaceuticals';
    $replyBody = "Dear $name,\n\nThank you for contacting Samuels Pharmaceuticals Pvt Ltd. Our team will contact you shortly.\n\nBest regards,\nSamuels Pharmaceuticals";
    $reply->Body = $replyBody;
    $reply->send();
    $autoReplySent = true;
} catch (Exception $ex) {
    $mailErr = $ex->getMessage();
}

$response = ['success' => ($saveOk || $sent), 'saved' => $saveOk, 'emailed' => $sent, 'auto_reply' => $autoReplySent];
if ($dbErr) $response['db_error'] = $dbErr;
if ($mailErr) $response['mail_error'] = $mailErr;

echo json_encode($response);
