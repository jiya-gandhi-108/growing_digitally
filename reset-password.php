<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$valid = false;

if ($token) {
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();
    if ($reset) {
        $valid = true;
    } else {
        $error = 'This password reset link is invalid or has expired. Please request a new one.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    verify_csrf($_POST['csrf_token'] ?? '');
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Re-fetch reset record with email
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0");
        $stmt->execute([$token]);
        $reset = $stmt->fetch();

        if ($reset) {
            // Update user password
            $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hash, $reset['email']]);
            // Mark token as used
            $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?")->execute([$token]);
            $success = 'Your password has been reset. You can now log in with your new password.';
            $valid = false;
        } else {
            $error = 'Reset link expired. Please request a new one.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
  <div class="auth-card">
    <div style="text-align:center;margin-bottom:2rem">
      <div style="width:56px;height:56px;border-radius:16px;background:rgba(124,58,237,.15);border:1px solid rgba(124,58,237,.3);display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto .75rem">🔑</div>
      <div class="auth-title">Set New Password</div>
      <div class="auth-sub">Enter and confirm your new password below</div>
    </div>

    <?php if ($error): ?>
    <div class="auth-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="auth-success"><?= htmlspecialchars($success) ?></div>
    <div style="text-align:center;margin-top:1.5rem">
      <a href="<?= SITE_URL ?>/login.php" class="btn-primary">Continue to Login →</a>
    </div>
    <?php elseif (!$token || !$valid && !$error): ?>
    <div class="auth-error">Invalid or missing reset token.</div>
    <?php elseif ($valid): ?>
    <form method="POST">
      <?= csrf_field() ?>
      <label class="auth-label">New Password</label>
      <input type="password" name="password" class="auth-input" placeholder="Minimum 8 characters" required autofocus>

      <label class="auth-label">Confirm Password</label>
      <input type="password" name="password2" class="auth-input" placeholder="Repeat your new password" required>

      <button type="submit" class="auth-btn">Reset Password</button>
    </form>
    <?php endif; ?>

    <?php if (!$success): ?>
    <div class="auth-link">
      <a href="<?= SITE_URL ?>/forgot-password.php">← Request new link</a>
      &nbsp;·&nbsp;
      <a href="<?= SITE_URL ?>/login.php">Login</a>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
