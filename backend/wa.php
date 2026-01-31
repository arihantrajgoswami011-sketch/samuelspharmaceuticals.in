<?php
// Record a WhatsApp click and redirect to WhatsApp
require __DIR__ . '/config.php';
$config = require __DIR__ . '/config.php';
// record minimal info to enquiries table: source = 'whatsapp'
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$phone = isset($_GET['phone']) ? preg_replace('/[^\d\+]/','', $_GET['phone']) : null;
$message = isset($_GET['message']) ? substr($_GET['message'], 0, 500) : 'WhatsApp click';

try {
    $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']), $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $pdo->prepare('INSERT INTO enquiries (name, company, email, phone, product, quantity, message, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute(['', '', '', $phone ?? '', '', '', "WhatsApp: $message | UA: $ua | IP: $ip", 'whatsapp']);
} catch (Exception $e) {
    // ignore DB errors for redirect
}

// redirect to WhatsApp number
$waNumber = '919525132191';
$defaultMsg = isset($_GET['text']) ? rawurlencode($_GET['text']) : rawurlencode('Hello Samuels Pharmaceuticals, I have an enquiry.');
header('Location: https://wa.me/' . $waNumber . '?text=' . $defaultMsg);
exit;
