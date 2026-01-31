<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$config = require __DIR__ . '/../config.php';
$start = $_GET['start'] ?? null; $end = $_GET['end'] ?? null; $q = $_GET['q'] ?? null; $source = $_GET['source'] ?? null;
$pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']), $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$where=[]; $params=[];
if ($start) {$where[]='created_at >= ?'; $params[] = $start . ' 00:00:00';}
if ($end) {$where[]='created_at <= ?'; $params[] = $end . ' 23:59:59';}
if ($q) {$where[]='(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";}
if ($source) {$where[]='source = ?'; $params[] = $source;}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT created_at, name, phone, email, message, source FROM enquiries $whereSql ORDER BY created_at DESC");
$stmt->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="enquiries.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Date','Name','Mobile','Email','Message','Source']);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [$row['created_at'],$row['name'],$row['phone'],$row['email'],$row['message'],$row['source']]);
}
exit;