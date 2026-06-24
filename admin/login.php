<?php
// admin/login.php
require_once __DIR__ . '/../includes/auth.php';
if (is_logged_in() && in_array(current_role(),['admin','team'])) {
    header('Location: ' . SITE_URL . '/admin/index.php'); exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { $error = 'Invalid request. Please try again.'; }
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $stmt  = $pdo->prepare("SELECT * FROM users WHERE email=? AND status='active' AND role IN ('admin','team')");
        $stmt->execute([$email]);
        $user  = $stmt->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            login_user($user);
            header('Location: ' . SITE_URL . '/admin/index.php'); exit;
        }
        $error = 'Invalid credentials or insufficient permissions.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Growing Digitally</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body>
<div id="login-screen">
  <div class="login-card">
    <div class="login-logo"><span class="logo-dot"></span>GrowingDigitally</div>
    <div class="login-title">Welcome Back 👋</div>
    <div class="login-sub">Sign in to your admin dashboard</div>
    <?php if ($error): ?>
    <div style="background:rgba(244,63,94,.1);border:1px solid rgba(244,63,94,.25);color:#fca5a5;border-radius:10px;padding:.75rem 1rem;font-size:.85rem;margin-bottom:1rem">
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>
    <form method="POST" action="">
      <?= csrf_field() ?>
      <label class="lf-label">Email Address</label>
      <input class="lf-input" type="email" name="email" placeholder="admin@growingdigitally.in" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      <label class="lf-label">Password</label>
      <input class="lf-input" type="password" name="password" placeholder="••••••••" required>
      <button type="submit" class="login-btn">Sign In →</button>
    </form>
    <div class="login-hint"><a href="<?= SITE_URL ?>/forgot-password.php" style="color:var(--vll);text-decoration:none">Forgot password?</a></div>
  </div>
</div>
</body>
</html>
