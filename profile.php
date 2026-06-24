<?php
// profile.php — public user profile page
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
if (!$user) { header('Location: ' . SITE_URL . '/login.php'); exit; }

$success = $error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch. Please refresh.';
    } else {
        $name     = sanitize($_POST['name']     ?? '');
        $phone    = sanitize($_POST['phone']    ?? '');
        $bio      = sanitize($_POST['bio']      ?? '');
        $company  = sanitize($_POST['company']  ?? '');
        $location = sanitize($_POST['location'] ?? '');
        $website  = sanitize($_POST['website']  ?? '');

        if (strlen($name) < 2) {
            $error = 'Name must be at least 2 characters.';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?,phone=?,bio=?,company=?,location=?,website=?,updated_at=NOW() WHERE id=?");
            // Add updated_at if column exists, otherwise graceful fallback
            try {
                $stmt = $pdo->prepare("UPDATE users SET name=?,phone=?,bio=?,company=?,location=?,website=? WHERE id=?");
                $stmt->execute([$name,$phone,$bio,$company,$location,$website,$user['id']]);
                $_SESSION['user_name'] = $name;
                $success = 'Profile updated successfully!';
                $user = current_user(); // refresh
            } catch (Exception $ex) {
                $error = 'Update failed: ' . $ex->getMessage();
            }
        }
    }
}

// Re-fetch full user with extra fields
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user['id']]);
$user = $stmt->fetch();

// Build initials
$parts = explode(' ', trim($user['name']));
$initials = '';
foreach ($parts as $p) { if ($p) $initials .= strtoupper($p[0]); }
$initials = substr($initials, 0, 2);

include __DIR__ . '/includes/header.php';
?>

<section class="sec" style="max-width:900px">
  <div style="display:flex;align-items:center;gap:2rem;margin-bottom:3rem;flex-wrap:wrap">
    <!-- Avatar circle -->
    <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#06b6d4);display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-size:2rem;font-weight:900;color:#fff;flex-shrink:0;box-shadow:0 0 30px rgba(124,58,237,.4)">
      <?= htmlspecialchars($initials) ?>
    </div>
    <div>
      <h1 style="font-family:'Cabinet Grotesk',sans-serif;font-size:2rem;font-weight:900;margin-bottom:.25rem"><?= htmlspecialchars($user['name']) ?></h1>
      <div style="color:var(--w60);font-size:.9rem"><?= htmlspecialchars($user['email']) ?></div>
      <?php if (!empty($user['profile_label'])): ?>
        <div style="display:inline-block;margin-top:.5rem;background:rgba(124,58,237,.12);border:1px solid rgba(124,58,237,.3);color:var(--violet-ll);padding:4px 14px;border-radius:100px;font-size:.78rem;font-weight:700"><?= htmlspecialchars($user['profile_label']) ?></div>
      <?php endif; ?>
      <div style="margin-top:.5rem">
        <span style="display:inline-flex;align-items:center;gap:4px;font-size:.75rem;color:var(--w30)">
          Member since <?= date('F Y', strtotime($user['created_at'])) ?>
          &nbsp;·&nbsp;
          <span style="color:<?= $user['role']==='admin'?'var(--violet-ll)':($user['role']==='team'?'var(--cyan)':'var(--green)') ?>"><?= ucfirst($user['role']) ?></span>
        </span>
      </div>
    </div>
  </div>
  
    <!-- Account Info (read-only) -->
  <div style="background:var(--w04);border:1px solid var(--border);border-radius:20px;padding:2.5rem;margin-top:1.5rem">
    <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.1rem;font-weight:800;margin-bottom:1.5rem">Account Details</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
      <?php $fields=[['Email',$user['email']],['Role',ucfirst($user['role'])],['Status',ucfirst($user['status'])],['Member Since',date('d M Y',strtotime($user['created_at']))]]; ?>
      <?php foreach ($fields as [$label,$val]): ?>
      <div>
        <div style="font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--w30);margin-bottom:.35rem"><?= $label ?></div>
        <div style="font-size:.9rem;color:var(--w60)"><?= htmlspecialchars($val) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid var(--border)">
      <a href="<?= SITE_URL ?>/forgot-password.php" style="font-size:.85rem;color:var(--violet-ll)">Change Password →</a>
    </div>
  </div>
  
  <br> <br>
    <?php if ($success): ?>
  <div style="background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:var(--green);padding:1rem 1.5rem;border-radius:12px;margin-bottom:2rem;font-size:.9rem">✓ <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div style="background:rgba(244,63,94,.12);border:1px solid rgba(244,63,94,.3);color:var(--rose);padding:1rem 1.5rem;border-radius:12px;margin-bottom:2rem;font-size:.9rem">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div style="background:var(--w04);border:1px solid var(--border);border-radius:20px;padding:2.5rem">
    <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.1rem;font-weight:800;margin-bottom:2rem">Edit Profile</div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="update_profile" value="1">

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
        <div>
          <label class="form-label">Full Name</label>
          <input class="form-input" type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
        </div>
        <div>
          <label class="form-label">Phone / WhatsApp</label>
          <input class="form-input" type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+91 98765 43210">
        </div>
        <div>
          <label class="form-label">Company / Brand</label>
          <input class="form-input" type="text" name="company" value="<?= htmlspecialchars($user['company'] ?? '') ?>" placeholder="Your company">
        </div>
        <div>
          <label class="form-label">Location</label>
          <input class="form-input" type="text" name="location" value="<?= htmlspecialchars($user['location'] ?? '') ?>" placeholder="New Delhi, India">
        </div>
        <div style="grid-column:1/-1">
          <label class="form-label">Website</label>
          <input class="form-input" type="url" name="website" value="<?= htmlspecialchars($user['website'] ?? '') ?>" placeholder="https://yourwebsite.com">
        </div>
        <div style="grid-column:1/-1">
          <label class="form-label">Bio / About</label>
          <textarea class="form-textarea" name="bio" placeholder="Tell us a bit about yourself…" style="min-height:100px"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
        </div>
      </div>

      <div style="margin-top:2rem;display:flex;gap:1rem;flex-wrap:wrap">
        <button type="submit" class="btn-primary">Save Changes →</button>
        <?php if (in_array($user['role'], ['admin','team'])): ?>
        <a href="<?= SITE_URL ?>/admin/index.php" class="btn-ghost">Go to Dashboard</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</section>



<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
