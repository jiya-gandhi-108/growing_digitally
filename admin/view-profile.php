<?php
// admin/view-profile.php — View another staff member's profile (with sidebar)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-shell.php';
require_admin();
try { ensure_site_tables($pdo); } catch (Throwable $e) {}

$viewer_uid = (int)($_SESSION['user_id'] ?? 0);
$target_id  = (int)($_GET['id'] ?? 0);
if (!$target_id) { header('Location: ' . SITE_URL . '/admin/view-all-profiles.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND role IN ('admin','team')");
$stmt->execute([$target_id]);
$target = $stmt->fetch();
if (!$target) { header('Location: ' . SITE_URL . '/admin/view-all-profiles.php'); exit; }

// If viewing own profile, redirect to my-profile
if ($target_id === $viewer_uid) { header('Location: ' . SITE_URL . '/admin/my-profile.php'); exit; }

$role  = current_role();
$name  = $_SESSION['user_name'] ?? 'Admin';
$initials = strtoupper(implode('', array_filter(array_map(fn($w)=>$w[0]??'', explode(' ',$name)))));
$initials = substr($initials, 0, 2);

$new_leads   = $pdo->query("SELECT COUNT(*) FROM contact_leads WHERE status='new'")->fetchColumn();
$all_banners = $pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();

$t_parts = explode(' ', trim($target['name']));
$t_init = '';
foreach ($t_parts as $p) { if($p) $t_init .= strtoupper($p[0]); }
$t_init = substr($t_init, 0, 2);

$works_stmt = $pdo->prepare("SELECT * FROM staff_works WHERE user_id=? ORDER BY created_at DESC");
$works_stmt->execute([$target_id]);
$works = $works_stmt->fetchAll();

$all_notes = [];
if ($works) {
    $ids = implode(',', array_map(fn($w)=>(int)$w['id'], $works));
    $notes_raw = $pdo->query("SELECT wn.*,u.name as author_name FROM work_notes wn JOIN users u ON u.id=wn.user_id WHERE wn.work_id IN ($ids) ORDER BY wn.created_at ASC")->fetchAll();
    foreach ($notes_raw as $n) $all_notes[$n['work_id']][] = $n;
}

$status_colors = ['pending'=>'#f59e0b','in_progress'=>'#06b6d4','completed'=>'#22c55e','revision'=>'#f43f5e','cancelled'=>'rgba(255,255,255,.3)'];
$status_labels = ['pending'=>'⏳ Pending','in_progress'=>'🔄 In Progress','completed'=>'✅ Completed','revision'=>'📝 Revision','cancelled'=>'❌ Cancelled'];
$csrf = csrf_token();

// Handle note add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'add_note') {
        $work_id = (int)($_POST['work_id'] ?? 0);
        $note    = sanitize($_POST['note'] ?? '');
        if ($work_id && $note) {
            $pdo->prepare("INSERT INTO work_notes(work_id,user_id,note) VALUES(?,?,?)")->execute([$work_id,$viewer_uid,$note]);
        }
        header('Content-Type: application/json'); echo json_encode(['success'=>true]); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($target['name']) ?>'s Profile — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
<style>
.work-card{background:var(--bg3);border:1px solid var(--b);border-radius:16px;padding:1.5rem;margin-bottom:1rem;transition:border-color .2s}
.work-card:hover{border-color:rgba(124,58,237,.35)}
.work-title{font-family:'Cabinet Grotesk',sans-serif;font-size:1.05rem;font-weight:800;margin-bottom:.35rem}
.work-meta{display:flex;flex-wrap:wrap;gap:.75rem;font-size:.78rem;color:var(--w3);margin-bottom:.75rem}
.notes-section{border-top:1px solid var(--b);margin-top:1rem;padding-top:1rem}
.note-item{background:var(--w06);border-radius:8px;padding:.6rem 1rem;margin-bottom:.5rem;font-size:.82rem;color:var(--w6)}
.note-author{font-size:.72rem;color:var(--w3);margin-bottom:2px;font-weight:600}
.add-note-form{display:flex;gap:.5rem;margin-top:.75rem}
.add-note-form input{flex:1;background:var(--w06);border:1px solid var(--b2);border-radius:8px;padding:.5rem .9rem;color:var(--w);font-size:.83rem;outline:none}
.add-note-form input:focus{border-color:rgba(124,58,237,.5)}
</style>
</head>
<body>
<div id="app">
  <?php admin_topbar($pdo, $role, $initials); ?>

  <div class="app-body">
    <?php admin_sidebar($pdo, 'team', $role); ?>

    <!-- MAIN -->
    <div class="main">
      <!-- Profile header -->
      <div class="card" style="display:flex;align-items:flex-start;gap:1.5rem;margin-bottom:1.5rem;flex-wrap:wrap">
        <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#06b6d4);display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-size:1.6rem;font-weight:900;color:#fff;flex-shrink:0">
          <?= htmlspecialchars($t_init) ?>
        </div>
        <div style="flex:1">
          <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.4rem;font-weight:900"><?= htmlspecialchars($target['name']) ?></div>
          <div style="color:var(--w3);font-size:.85rem;margin-bottom:.35rem"><?= htmlspecialchars($target['email']) ?></div>
          <?php if (!empty($target['profile_label'])): ?>
            <div style="display:inline-flex;align-items:center;background:rgba(124,58,237,.15);border:1px solid rgba(124,58,237,.35);color:#c4a7fa;padding:3px 14px;border-radius:100px;font-size:.78rem;font-weight:700"><?= htmlspecialchars($target['profile_label']) ?></div>
          <?php endif; ?>
          <div style="margin-top:.5rem;font-size:.8rem;color:var(--w3)"><?= count($works) ?> work<?= count($works)!=1?'s':'' ?> uploaded &nbsp;·&nbsp; Member since <?= date('M Y',strtotime($target['created_at'])) ?></div>
        </div>
        <a href="<?= SITE_URL ?>/admin/view-all-profiles.php" class="btn btn-o">← Back to Team</a>
      </div>

      <div class="page-header" style="margin-bottom:1rem">
        <div><div class="page-title">Works <span style="color:var(--w3);font-size:1rem;font-weight:500">(<?= count($works) ?>)</span></div></div>
      </div>

      <?php if (!$works): ?>
      <div class="card" style="text-align:center;padding:3rem;color:var(--w3)">
        <div style="font-size:2.5rem;margin-bottom:1rem">📁</div>
        No works uploaded yet.
      </div>
      <?php endif; ?>

      <?php foreach ($works as $w): ?>
      <div class="work-card">
        <div style="display:flex;align-items:flex-start;gap:1rem;flex-wrap:wrap">
          <div style="flex:1">
            <div class="work-title"><?= htmlspecialchars($w['title']) ?></div>
            <div class="work-meta">
              <?php if ($w['work_type']): ?><span>📌 <?= htmlspecialchars($w['work_type']) ?></span><?php endif; ?>
              <?php if ($w['client_name']): ?><span>👤 <?= htmlspecialchars($w['client_name']) ?></span><?php endif; ?>
              <span>🗓 <?= date('d M Y', strtotime($w['created_at'])) ?></span>
            </div>
            <?php if ($w['description']): ?>
              <p style="font-size:.85rem;color:var(--w6);line-height:1.65;margin-bottom:.75rem"><?= nl2br(htmlspecialchars($w['description'])) ?></p>
            <?php endif; ?>
            <?php if ($w['file_path']): ?>
              <a href="<?= SITE_URL ?>/<?= htmlspecialchars($w['file_path']) ?>" target="_blank" style="font-size:.8rem;color:var(--vll);text-decoration:none">📎 <?= htmlspecialchars($w['file_name'] ?: 'View File') ?></a>
            <?php endif; ?>
          </div>
          <div style="display:inline-flex;align-items:center;gap:5px;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:100px;border:1px solid;color:<?= $status_colors[$w['status']] ?>;border-color:<?= $status_colors[$w['status']] ?>55;background:<?= $status_colors[$w['status']] ?>18">
            <?= $status_labels[$w['status']] ?>
          </div>
        </div>
        <div class="notes-section">
          <div style="font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--w3);margin-bottom:.6rem">Notes</div>
          <?php if (!empty($all_notes[$w['id']])): ?>
            <?php foreach ($all_notes[$w['id']] as $note): ?>
            <div class="note-item">
              <div class="note-author"><?= htmlspecialchars($note['author_name']) ?> · <?= date('d M Y H:i',strtotime($note['created_at'])) ?></div>
              <?= nl2br(htmlspecialchars($note['note'])) ?>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="font-size:.8rem;color:var(--w3)">No notes yet.</div>
          <?php endif; ?>
          <div class="add-note-form">
            <input type="text" placeholder="Add a note…" id="note-input-<?= $w['id'] ?>">
            <button class="btn btn-o" onclick="addNote(<?= $w['id'] ?>)" style="padding:.5rem 1rem;font-size:.82rem">Add</button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>
<script>
const CSRF = '<?= htmlspecialchars($csrf) ?>';
function toast(msg,ok=true){const t=document.getElementById('toast');t.textContent=(ok?'✓ ':'✗ ')+msg;t.style.borderColor=ok?'rgba(34,197,94,.3)':'rgba(244,63,94,.3)';t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000);}
function addNote(workId) {
  const inp = document.getElementById('note-input-' + workId);
  const note = inp.value.trim();
  if (!note) return;
  const fd = new FormData();
  fd.append('csrf_token', CSRF);
  fd.append('action', 'add_note');
  fd.append('work_id', workId);
  fd.append('note', note);
  fetch(window.location.href, {method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{ if(d.success){toast('Note added!');setTimeout(()=>location.reload(),600);} });
}
</script>
<?php admin_shell_script(); ?>
</body>
</html>
