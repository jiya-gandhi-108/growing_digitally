<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { header('Location: ' . SITE_URL . '/index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $stmt  = $pdo->prepare("SELECT * FROM users WHERE email=? AND status='active'");
        $stmt->execute([$email]);
        $user  = $stmt->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            login_user($user);
            if (!empty($_POST['remember'])) set_remember_cookie($pdo, $user['id']);
            header('Location: ' . SITE_URL . (in_array($user['role'],['admin','team']) ? '/admin/index.php' : '/index.php'));
            exit;
        }
        $error = 'Invalid email or password.';
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-title">Welcome Back 👋</div>
    <div class="auth-sub">Sign in to your account</div>
    <?php if ($error): ?><div class="auth-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="">
      <?= csrf_field() ?>
      <label class="auth-label">Email Address</label>
      <input class="auth-input" type="email" name="email" placeholder="you@company.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      <label class="auth-label">Password</label>
      <input class="auth-input" type="password" name="password" placeholder="••••••••" required>
      <div class="auth-remember">
        <input type="checkbox" name="remember" id="remember">
        <label for="remember">Remember me for 30 days</label>
      </div>
      <button type="submit" class="auth-btn">Sign In →</button>
    </form>
    <div class="auth-link">
      <a href="<?= SITE_URL ?>/forgot-password.php">Forgot password?</a> · 
      Don't have an account? <a href="<?= SITE_URL ?>/signup.php">Sign up</a>
    </div>
  </div>
</div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
