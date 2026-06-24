<?php
// admin/view-all-profiles.php — Team profiles listing with sidebar
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-shell.php';
require_admin();
try { ensure_site_tables($pdo); } catch (Throwable $e) {}

$user  = current_user();
$role  = current_role();
$uid   = (int)$user['id'];
$name  = $_SESSION['user_name'] ?? 'Admin';
$initials = strtoupper(implode('', array_filter(array_map(fn($w)=>$w[0]??'', explode(' ',$name)))));
$initials = substr($initials, 0, 2);

$new_leads   = $pdo->query("SELECT COUNT(*) FROM contact_leads WHERE status='new'")->fetchColumn();
$all_banners = $pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();

// Fetch all admin/team members
$team = $pdo->query("SELECT * FROM users WHERE role IN ('admin','team') ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Team Profiles — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body>
<div id="app">
  <?php admin_topbar($pdo, $role, $initials); ?>

  <div class="app-body">
    <?php admin_sidebar($pdo, 'team', $role); ?>

    <!-- MAIN -->
    <div class="main">
      <div class="page-header">
        <div>
          <div class="page-title">Team Work Profiles</div>
          <div class="page-sub">View profiles and work done by all team members</div>
        </div>
      </div>

      <div class="grid3">
        <?php foreach ($team as $tm):
          $ti = strtoupper(implode('', array_filter(array_map(fn($w)=>$w[0]??'', explode(' ',$tm['name'])))));
          $ti = substr($ti, 0, 2);
          $wc = $pdo->prepare("SELECT COUNT(*) FROM staff_works WHERE user_id=?");
          $wc->execute([$tm['id']]);
          $work_count = $wc->fetchColumn();
          $is_me = ($tm['id'] === $uid);
        ?>
        <div class="card" style="display:flex;flex-direction:column;gap:1rem">
          <div style="display:flex;align-items:center;gap:1rem">
            <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#06b6d4);display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-size:1.1rem;font-weight:900;color:#fff;flex-shrink:0">
              <?= htmlspecialchars($ti) ?>
            </div>
            <div style="flex:1;min-width:0">
              <div style="font-weight:700;font-size:.95rem"><?= htmlspecialchars($tm['name']) ?><?php if($is_me): ?> <span style="font-size:.7rem;color:var(--vll);font-weight:600">(You)</span><?php endif; ?></div>
              <div style="font-size:.75rem;color:var(--w3);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($tm['email']) ?></div>
              <?php if (!empty($tm['profile_label'])): ?>
                <div style="display:inline-block;margin-top:.3rem;background:rgba(124,58,237,.12);border:1px solid rgba(124,58,237,.3);color:#c4a7fa;padding:2px 10px;border-radius:100px;font-size:.72rem;font-weight:700"><?= htmlspecialchars($tm['profile_label']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <div style="font-size:.82rem;color:var(--w3)"><?= $work_count ?> work<?= $work_count!=1?'s':'' ?> uploaded</div>
          <?php if ($is_me): ?>
            <a href="<?= SITE_URL ?>/admin/my-profile.php" class="btn btn-p" style="text-align:center;justify-content:center;text-decoration:none">My Profile →</a>
          <?php else: ?>
            <a href="<?= SITE_URL ?>/admin/view-profile.php?id=<?= $tm['id'] ?>" class="btn btn-o" style="text-align:center;justify-content:center;text-decoration:none">View Profile →</a>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php admin_shell_script(); ?>
</body>
</html>
