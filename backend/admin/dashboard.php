<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$config = require __DIR__ . '/../config.php';

// Filters
$start = $_GET['start'] ?? null;
$end = $_GET['end'] ?? null;
$q = $_GET['q'] ?? null;
$source = $_GET['source'] ?? null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']), $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$where = [];
$params = [];
if ($start) { $where[] = 'created_at >= ?'; $params[] = $start . ' 00:00:00'; }
if ($end) { $where[] = 'created_at <= ?'; $params[] = $end . ' 23:59:59'; }
if ($q) { $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($source) { $where[] = 'source = ?'; $params[] = $source; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries $whereSql");
$stmt->execute($params);
$total = $stmt->fetchColumn();

// Fetch page
$stmt = $pdo->prepare("SELECT * FROM enquiries $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Enquiries - Admin</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="admin-wrap">
    <header>
      <h1>Enquiries</h1>
      <div class="actions">
        <a href="export.php?<?=htmlspecialchars(http_build_query($_GET))?>">Export CSV</a>
        <a href="logout.php">Logout</a>
      </div>
    </header>
    <form class="filters" method="get">
      <input type="date" name="start" value="<?=htmlspecialchars($start)?>">
      <input type="date" name="end" value="<?=htmlspecialchars($end)?>">
      <input placeholder="Search" name="q" value="<?=htmlspecialchars($q)?>">
      <select name="source">
        <option value="">All Sources</option>
        <option value="website" <?= $source==='website' ? 'selected':''; ?>>Website</option>
        <option value="whatsapp" <?= $source==='whatsapp' ? 'selected':''; ?>>WhatsApp</option>
      </select>
      <button type="submit">Filter</button>
    </form>

    <table class="table">
      <thead><tr><th>Date</th><th>Name</th><th>Mobile</th><th>Email</th><th>Message</th><th>Source</th></tr></thead>
      <tbody>
        <?php foreach ($enquiries as $row): ?>
          <tr>
            <td><?=htmlspecialchars($row['created_at'])?></td>
            <td><?=htmlspecialchars($row['name'])?></td>
            <td><?=htmlspecialchars($row['phone'])?></td>
            <td><?=htmlspecialchars($row['email'])?></td>
            <td><?=htmlspecialchars($row['message'])?></td>
            <td><?=htmlspecialchars($row['source'])?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="pagination">
      <?php for ($p=1;$p<=max(1, intval(ceil($total/$perPage)));$p++): ?>
        <a href="?<?=htmlspecialchars(http_build_query(array_merge($_GET, ['page'=>$p])))?>" class="<?= $p==$page ? 'active':''?>"><?=$p?></a>
      <?php endfor; ?>
    </div>
  </div>
</body>
</html>