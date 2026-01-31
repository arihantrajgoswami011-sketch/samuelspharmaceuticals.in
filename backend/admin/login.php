<?php
require_once __DIR__ . '/auth.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $res = attempt_login($username, $password);
    if ($res['success']) {
        header('Location: dashboard.php'); exit;
    } else {
        $message = $res['message'] ?? 'Login failed';
    }
}
?><!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login - Samuels Pharmaceuticals</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="login-box">
    <h2>Admin Login</h2>
    <?php if ($message): ?>
      <div class="error"><?=htmlspecialchars($message)?></div>
    <?php endif; ?>
    <form method="post">
      <label>Username<input name="username" required></label>
      <label>Password<input name="password" type="password" required></label>
      <button type="submit">Login</button>
    </form>
  </div>
</body>
</html>