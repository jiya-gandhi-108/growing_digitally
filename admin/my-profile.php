<?php
// admin/my-profile.php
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

// Fetch full user row
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);
$full_user = $stmt->fetch();

$success = $error = '';
$csrf = csrf_token();

// Sidebar counts
$new_leads    = $pdo->query("SELECT COUNT(*) FROM contact_leads WHERE status='new'")->fetchColumn();
$all_banners  = $pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_label') {
            $label = sanitize($_POST['profile_label'] ?? '');
            $bio = sanitize($_POST['profile_bio'] ?? '');
            $skills = sanitize($_POST['profile_skills'] ?? '');
            $pdo->prepare("UPDATE users SET profile_label=?,profile_bio=?,profile_skills=? WHERE id=?")->execute([$label, $bio, $skills, $uid]);
            $success = 'Team profile updated!';
            $full_user['profile_label'] = $label;
            $full_user['profile_bio'] = $bio;
            $full_user['profile_skills'] = $skills;
        }

        elseif ($action === 'add_work') {
            $title       = sanitize($_POST['title']       ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $work_type   = sanitize($_POST['work_type']   ?? '');
            $client_name = sanitize($_POST['client_name'] ?? '');
            $status      = $_POST['status'] ?? 'pending';
            $allowed_status = ['pending','in_progress','completed','revision','cancelled'];
            if (!in_array($status, $allowed_status)) $status = 'pending';

            if (!$title) { $error = 'Work title is required.'; }
            else {
                $file_path = $file_name = $file_type = '';
                if (!empty($_FILES['work_file']['name'])) {
                    $upload_dir = __DIR__ . '/../assets/uploads/works/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                    $orig = basename($_FILES['work_file']['name']);
                    $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                    $safe_name = 'work_' . $uid . '_' . time() . '.' . $ext;
                    $allowed_ext = ['jpg','jpeg','png','gif','webp','pdf','mp4','mov','zip','psd','ai','sketch','fig'];
                    if (!in_array($ext, $allowed_ext)) { $error = 'File type not allowed.'; }
                    elseif ($_FILES['work_file']['size'] > 50*1024*1024) { $error = 'File too large (max 50MB).'; }
                    else {
                        if (move_uploaded_file($_FILES['work_file']['tmp_name'], $upload_dir.$safe_name)) {
                            $file_path = 'assets/uploads/works/'.$safe_name;
                            $file_name = $orig;
                            $file_type = mime_content_type($upload_dir.$safe_name) ?: '';
                        }
                    }
                }
                if (!$error) {
                    $pdo->prepare("INSERT INTO staff_works(user_id,title,description,file_path,file_name,file_type,work_type,client_name,status) VALUES(?,?,?,?,?,?,?,?,?)")
                        ->execute([$uid,$title,$description,$file_path,$file_name,$file_type,$work_type,$client_name,$status]);
                    $success = 'Work added!';
                }
            }
        }

        elseif ($action === 'update_work_status') {
            $work_id = (int)($_POST['work_id'] ?? 0);
            $status  = $_POST['status'] ?? '';
            $allowed = ['pending','in_progress','completed','revision','cancelled'];
            if ($work_id && in_array($status, $allowed)) {
                $pdo->prepare("UPDATE staff_works SET status=? WHERE id=? AND user_id=?")->execute([$status,$work_id,$uid]);
                header('Content-Type: application/json'); echo json_encode(['success'=>true]); exit;
            }
        }

        elseif ($action === 'add_note') {
            $work_id = (int)($_POST['work_id'] ?? 0);
            $note    = sanitize($_POST['note'] ?? '');
            if ($work_id && $note) {
                $pdo->prepare("INSERT INTO work_notes(work_id,user_id,note) VALUES(?,?,?)")->execute([$work_id,$uid,$note]);
                header('Content-Type: application/json'); echo json_encode(['success'=>true]); exit;
            }
            header('Content-Type: application/json'); echo json_encode(['success'=>false]); exit;
        }

        elseif ($action === 'delete_work') {
            $work_id = (int)($_POST['work_id'] ?? 0);
            if ($work_id) {
                $pdo->prepare("DELETE FROM staff_works WHERE id=? AND user_id=?")->execute([$work_id,$uid]);
                $success = 'Work deleted.';
            }
        }
    }
}

$my_works_stmt = $pdo->prepare("SELECT * FROM staff_works WHERE user_id=? ORDER BY created_at DESC");
$my_works_stmt->execute([$uid]);
$works = $my_works_stmt->fetchAll();

$all_notes = [];
if ($works) {
    $ids = implode(',', array_map(fn($w)=>(int)$w['id'], $works));
    $notes_raw = $pdo->query("SELECT wn.*,u.name as author_name FROM work_notes wn JOIN users u ON u.id=wn.user_id WHERE wn.work_id IN ($ids) ORDER BY wn.created_at ASC")->fetchAll();
    foreach ($notes_raw as $n) $all_notes[$n['work_id']][] = $n;
}

$status_colors = ['pending'=>'#f59e0b','in_progress'=>'#06b6d4','completed'=>'#22c55e','revision'=>'#f43f5e','cancelled'=>'rgba(255,255,255,.3)'];
$status_labels = ['pending'=>'⏳ Pending','in_progress'=>'🔄 In Progress','completed'=>'✅ Completed','revision'=>'📝 Revision','cancelled'=>'❌ Cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile & Works — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
<style>
.work-card{background:var(--bg3);border:1px solid var(--b);border-radius:16px;padding:1.5rem;margin-bottom:1rem;transition:border-color .2s}
.work-card:hover{border-color:rgba(124,58,237,.35)}
.work-title{font-family:'Cabinet Grotesk',sans-serif;font-size:1.05rem;font-weight:800;margin-bottom:.35rem}
.work-meta{display:flex;flex-wrap:wrap;gap:.75rem;font-size:.78rem;color:var(--w3);margin-bottom:.75rem}
.work-status-badge{display:inline-flex;align-items:center;gap:5px;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:100px;border:1px solid}
.notes-section{border-top:1px solid var(--b);margin-top:1rem;padding-top:1rem}
.note-item{background:var(--w06);border-radius:8px;padding:.6rem 1rem;margin-bottom:.5rem;font-size:.82rem;color:var(--w6)}
.note-author{font-size:.72rem;color:var(--w3);margin-bottom:2px;font-weight:600}
.add-note-form{display:flex;gap:.5rem;margin-top:.75rem}
.add-note-form input{flex:1;background:var(--w06);border:1px solid var(--b2);border-radius:8px;padding:.5rem .9rem;color:var(--w);font-size:.83rem;outline:none}
.add-note-form input:focus{border-color:rgba(124,58,237,.5)}
.profile-hero{background:var(--bg3);border:1px solid var(--b);border-radius:20px;padding:2rem;display:flex;align-items:flex-start;gap:1.5rem;margin-bottom:1.5rem;flex-wrap:wrap}
.p-avatar{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#06b6d4);display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-size:1.6rem;font-weight:900;color:#fff;flex-shrink:0}
.plabel-badge{display:inline-flex;align-items:center;background:rgba(124,58,237,.15);border:1px solid rgba(124,58,237,.35);color:#c4a7fa;padding:3px 14px;border-radius:100px;font-size:.78rem;font-weight:700;margin-top:.4rem}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
.modal-overlay.open{display:flex}
.modal-box{background:var(--bg3);border:1px solid rgba(124,58,237,.3);border-radius:20px;padding:2rem;max-width:600px;width:90%;max-height:90vh;overflow-y:auto}
</style>
</head>
<body>
<div id="app">
  <?php admin_topbar($pdo, $role, $initials); ?>

  <div class="app-body">
    <?php admin_sidebar($pdo, 'profile', $role); ?>

    <!-- MAIN CONTENT -->
    <div class="main">

      <?php if ($success): ?>
      <div style="background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:var(--green);padding:.85rem 1.2rem;border-radius:10px;font-size:.88rem;margin-bottom:1.25rem">✓ <?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div style="background:rgba(244,63,94,.12);border:1px solid rgba(244,63,94,.3);color:var(--rose);padding:.85rem 1.2rem;border-radius:10px;font-size:.88rem;margin-bottom:1.25rem">⚠ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- Profile Hero -->
      <div class="profile-hero">
        <div class="p-avatar"><?= htmlspecialchars($initials) ?></div>
        <div style="flex:1">
          <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.4rem;font-weight:900"><?= htmlspecialchars($name) ?></div>
          <div style="color:var(--w3);font-size:.85rem;margin-bottom:.35rem"><?= htmlspecialchars($user['email']) ?></div>
          <?php if (!empty($full_user['profile_label'])): ?>
            <div class="plabel-badge"><?= htmlspecialchars($full_user['profile_label']) ?></div>
          <?php endif; ?>

          <!-- Inline label editor -->
          <form method="POST" style="display:flex;gap:.5rem;margin-top:1rem;align-items:center;flex-wrap:wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_label">
            <input type="text" name="profile_label"
              style="background:var(--w06);border:1px solid var(--b2);border-radius:8px;padding:.45rem .9rem;color:var(--w);font-size:.83rem;outline:none;width:240px"
              placeholder="e.g. Video Editor, Designer…"
              value="<?= htmlspecialchars($full_user['profile_label'] ?? '') ?>">
            <textarea name="profile_bio" class="textarea" style="min-height:70px;flex-basis:100%" placeholder="Short bio shown on About page"><?= htmlspecialchars($full_user['profile_bio'] ?? '') ?></textarea>
            <textarea name="profile_skills" class="textarea" style="min-height:60px;flex-basis:100%" placeholder="Key skills or specialties shown on About page"><?= htmlspecialchars($full_user['profile_skills'] ?? '') ?></textarea>
            <button type="submit" class="btn btn-o" style="padding:.45rem 1rem;font-size:.8rem">✏️ Update Role</button>
          </form>
        </div>
        <div>
          <button class="btn btn-p" onclick="document.getElementById('addWorkModal').classList.add('open')">+ Add Work</button>
        </div>
      </div>

      <!-- Works -->
      <div class="page-header" style="margin-bottom:1rem">
        <div><div class="page-title">My Works <span style="color:var(--w3);font-size:1rem;font-weight:500">(<?= count($works) ?>)</span></div></div>
      </div>

      <?php if (!$works): ?>
      <div class="card" style="text-align:center;padding:3rem;color:var(--w3)">
        <div style="font-size:2.5rem;margin-bottom:1rem">📁</div>
        No works added yet. Click <strong style="color:var(--w)">+ Add Work</strong> to get started.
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
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:.75rem">
            <div class="work-status-badge" style="color:<?= $status_colors[$w['status']] ?>;border-color:<?= $status_colors[$w['status']] ?>55;background:<?= $status_colors[$w['status']] ?>18">
              <?= $status_labels[$w['status']] ?>
            </div>
            <select class="select" style="padding:4px 8px;font-size:.75rem;width:auto" onchange="updateStatus(<?= $w['id'] ?>,this.value)">
              <?php foreach ($status_labels as $sv=>$sl): ?>
              <option value="<?= $sv ?>"<?= $w['status']===$sv?' selected':'' ?>><?= $sl ?></option>
              <?php endforeach; ?>
            </select>
            <form method="POST" onsubmit="return confirm('Delete this work?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_work">
              <input type="hidden" name="work_id" value="<?= $w['id'] ?>">
              <button type="submit" class="btn btn-d" style="padding:4px 10px;font-size:.72rem">Delete</button>
            </form>
          </div>
        </div>

        <!-- Notes -->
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

    </div><!-- /main -->
  </div><!-- /app-body -->
</div><!-- /app -->

<!-- ADD WORK MODAL -->
<div class="modal-overlay" id="addWorkModal">
  <div class="modal-box">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem">
      <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.2rem;font-weight:800">Add New Work</div>
      <button onclick="document.getElementById('addWorkModal').classList.remove('open')" style="background:none;border:none;color:var(--w3);font-size:1.4rem;cursor:pointer;line-height:1">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_work">
      <div class="grid2" style="margin-bottom:1rem">
        <div class="fg"><label class="label">Work Title *</label><input type="text" name="title" class="input" placeholder="e.g. Brand Reel for Client X" required></div>
        <div class="fg"><label class="label">Work Type</label><input type="text" name="work_type" class="input" placeholder="e.g. Video Edit, Social Post"></div>
      </div>
      <div class="grid2" style="margin-bottom:1rem">
        <div class="fg"><label class="label">Client Name</label><input type="text" name="client_name" class="input" placeholder="Client or brand name"></div>
        <div class="fg"><label class="label">Status</label>
          <select name="status" class="select">
            <?php foreach ($status_labels as $sv=>$sl): ?>
            <option value="<?= $sv ?>"><?= $sl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="fg" style="margin-bottom:1rem"><label class="label">Description</label><textarea name="description" class="textarea" placeholder="Describe the work done…"></textarea></div>
      <div class="fg" style="margin-bottom:1.5rem"><label class="label">Upload File (optional · max 50MB)</label><input type="file" name="work_file" class="input" accept="image/*,video/*,.pdf,.zip,.psd,.ai,.fig,.sketch"></div>
      <div style="display:flex;gap:.75rem">
        <button type="submit" class="btn btn-p">Save Work →</button>
        <button type="button" class="btn btn-o" onclick="document.getElementById('addWorkModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const SITE_URL = '<?= SITE_URL ?>';
const CSRF = '<?= htmlspecialchars($csrf) ?>';

function toast(msg, ok=true) {
  const t = document.getElementById('toast');
  t.textContent = (ok ? '✓ ' : '✗ ') + msg;
  t.style.borderColor = ok ? 'rgba(34,197,94,.3)' : 'rgba(244,63,94,.3)';
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3000);
}

function updateStatus(workId, status) {
  const fd = new FormData();
  fd.append('csrf_token', CSRF);
  fd.append('action', 'update_work_status');
  fd.append('work_id', workId);
  fd.append('status', status);
  fetch(window.location.href, {method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{ if(d.success) { toast('Status updated!'); setTimeout(()=>location.reload(),800); } });
}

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
    .then(r=>r.json()).then(d=>{ if(d.success) { toast('Note added!'); setTimeout(()=>location.reload(),600); } });
}
</script>
<?php admin_shell_script(); ?>
</body>
</html>
