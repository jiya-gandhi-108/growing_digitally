<?php
require_once __DIR__ . '/includes/auth.php';
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $stmt  = $pdo->prepare("SELECT id FROM users WHERE email=? AND status='active'");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $pdo->prepare("DELETE FROM password_resets WHERE email=?")->execute([$email]);
            $pdo->prepare("INSERT INTO password_resets(email,token,expires_at)VALUES(?,?,?)")->execute([$email,$token,$expires]);
            $link = SITE_URL . '/reset-password.php?token=' . $token;
            $body = "<p>Click the link below to reset your password (expires in 1 hour):</p><p><a href='$link'>$link</a></p>";
            send_email($email, 'Reset your Growing Digitally password', $body, $pdo);
        }
        $success = 'If that email exists in our system, you\'ll receive a reset link shortly.';
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-title">Forgot Password?</div>
    <div class="auth-sub">Enter your email and we'll send a reset link.</div>
    <?php if ($error): ?><div class="auth-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="auth-success"><?= htmlspecialchars($success) ?></div>
    <?php else: ?>
    <form method="POST">
      <?= csrf_field() ?>
      <label class="auth-label">Email Address</label>
      <input class="auth-input" type="email" name="email" placeholder="you@company.com" required>
      <button type="submit" class="auth-btn">Send Reset Link →</button>
    </form>
    <?php endif; ?>
    <div class="auth-link"><a href="<?= SITE_URL ?>/login.php">Back to login</a></div>
  </div>
</div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
