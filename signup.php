<?php
// signup.php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { header('Location: ' . SITE_URL . '/index.php'); exit; }
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $name  = sanitize($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $pass2 = $_POST['password2'] ?? '';
        if (strlen($name)<2) $error='Please enter your full name.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error='Invalid email address.';
        elseif (strlen($pass)<8) $error='Password must be at least 8 characters.';
        elseif ($pass!==$pass2) $error='Passwords do not match.';
        else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email=?"); $chk->execute([$email]);
            if ($chk->fetch()) $error='An account with this email already exists.';
            else {
                $hash=$pdo->prepare("INSERT INTO users(name,email,password,role)VALUES(?,?,?,'client')");
                $hash->execute([$name,$email,password_hash($pass,PASSWORD_BCRYPT,['cost'=>12])]);
                $success='Account created! You can now log in.';
            }
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-title">Create Account</div>
    <div class="auth-sub">Start your digital growth journey</div>
    <?php if ($error): ?><div class="auth-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="auth-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <form method="POST" action="">
      <?= csrf_field() ?>
      <label class="auth-label">Full Name</label>
      <input class="auth-input" type="text" name="name" placeholder="Rahul Sharma" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
      <label class="auth-label">Email Address</label>
      <input class="auth-input" type="email" name="email" placeholder="you@company.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      <label class="auth-label">Password</label>
      <input class="auth-input" type="password" name="password" placeholder="Min 8 characters" required>
      <label class="auth-label">Confirm Password</label>
      <input class="auth-input" type="password" name="password2" placeholder="Repeat password" required>
      <button type="submit" class="auth-btn">Create Account →</button>
    </form>
    <div class="auth-link">Already have an account? <a href="<?= SITE_URL ?>/login.php">Sign in</a></div>
  </div>
</div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
