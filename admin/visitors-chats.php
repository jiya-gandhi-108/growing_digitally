<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-shell.php';
require_once __DIR__ . '/../includes/chatbot-store.php';
require_admin();
ensure_chatbot_tables($pdo);

$role = current_role();
$name = $_SESSION['user_name'] ?? 'Admin';
$initials = strtoupper(implode('', array_filter(array_map(fn($w)=>$w[0]??'', explode(' ', $name)))));
$initials = substr($initials, 0, 2);
$selected_id = (int)($_GET['session'] ?? 0);
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'update_session') {
        $id = (int)($_POST['id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['new','reviewed','qualified','closed','spam']) ? $_POST['status'] : 'new';
        if ($id) {
            $pdo->prepare("UPDATE chatbot_sessions SET status=? WHERE id=?")->execute([$status, $id]);
            $success = 'Chat status updated.';
        }
    }
}

admin_mark_seen('visitors');

$sessions = $pdo->query("
    SELECT s.*, COUNT(m.id) AS message_count, MAX(m.created_at) AS last_message_at
    FROM chatbot_sessions s
    LEFT JOIN chatbot_messages m ON m.session_id=s.id
    GROUP BY s.id
    ORDER BY COALESCE(MAX(m.created_at), s.created_at) DESC
")->fetchAll();

$selected = null;
$messages = [];
if ($selected_id) {
    $stmt = $pdo->prepare("SELECT * FROM chatbot_sessions WHERE id=?");
    $stmt->execute([$selected_id]);
    $selected = $stmt->fetch();
    if ($selected) {
        $stmt = $pdo->prepare("SELECT * FROM chatbot_messages WHERE session_id=? ORDER BY created_at ASC");
        $stmt->execute([$selected_id]);
        $messages = $stmt->fetchAll();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Visitors Chats - Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
<style>
.chat-layout{display:grid;grid-template-columns:350px 1fr;gap:1rem;align-items:start}
.chat-list{display:flex;flex-direction:column;gap:.65rem;max-height:680px;overflow:auto}
.chat-list-item{display:block;text-decoration:none;color:inherit;background:var(--bg3);border:1px solid var(--b);border-radius:14px;padding:1rem;transition:border-color .2s,background .2s}
.chat-list-item:hover,.chat-list-item.active{border-color:rgba(124,58,237,.4);background:rgba(124,58,237,.08)}
.chat-title{font-weight:800;font-size:.92rem;color:var(--w);margin-bottom:.25rem}
.chat-meta{font-size:.74rem;color:var(--w3);display:flex;gap:.5rem;flex-wrap:wrap}
.detail-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:.75rem;margin-bottom:1rem}
.detail-box{background:var(--w06);border:1px solid var(--b);border-radius:10px;padding:.75rem}
.detail-box span{display:block;font-size:.67rem;text-transform:uppercase;letter-spacing:.08em;color:var(--w3);font-weight:800;margin-bottom:.25rem}
.message-stream{display:flex;flex-direction:column;gap:.7rem;max-height:520px;overflow:auto;background:var(--bg2);border:1px solid var(--b);border-radius:14px;padding:1rem}
.chat-bubble{max-width:78%;padding:.75rem .9rem;border-radius:13px;font-size:.85rem;line-height:1.55;white-space:pre-wrap}
.chat-bubble.visitor{align-self:flex-start;background:var(--w06);border:1px solid var(--b)}
.chat-bubble.bot{align-self:flex-end;background:rgba(124,58,237,.18);border:1px solid rgba(124,58,237,.28)}
@media(max-width:1000px){.chat-layout{grid-template-columns:1fr}.detail-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div id="app">
  <?php admin_topbar($pdo, $role, $initials); ?>

  <div class="app-body">
    <?php admin_sidebar($pdo, 'visitors', $role); ?>

    <main class="main">
      <div class="page-header">
        <div>
          <div class="page-title">Visitors Chats</div>
          <div class="page-sub">Select a visitor to view the full conversation and captured lead details.</div>
        </div>
      </div>
      <?php if ($success): ?><div class="card" style="border-color:rgba(34,197,94,.3);color:var(--green);margin-bottom:1rem"><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <div class="chat-layout">
        <section>
          <div class="section-title">Visitors</div>
          <div class="chat-list">
            <?php foreach ($sessions as $s): ?>
              <a class="chat-list-item <?= (int)$s['id']===$selected_id?'active':'' ?>" href="<?= SITE_URL ?>/admin/visitors-chats.php?session=<?= (int)$s['id'] ?>">
                <div class="chat-title"><?= htmlspecialchars($s['company_name'] ?: $s['visitor_name'] ?: $s['phone'] ?: $s['email'] ?: 'Unknown visitor') ?></div>
                <div class="chat-meta"><span><?= (int)$s['message_count'] ?> messages</span><span><?= htmlspecialchars(ucfirst($s['status'])) ?></span><span><?= $s['last_message_at'] ? date('d M, h:i A', strtotime($s['last_message_at'])) : date('d M', strtotime($s['created_at'])) ?></span></div>
              </a>
            <?php endforeach; ?>
            <?php if (!$sessions): ?><div class="card">No chatbot messages yet.</div><?php endif; ?>
          </div>
        </section>
        <section>
          <div class="section-title">Visitor Details</div>
          <?php if ($selected): ?>
            <div class="card" style="margin-bottom:1rem">
              <form method="post" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
                <?= csrf_field() ?><input type="hidden" name="action" value="update_session"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>">
                <div><div style="font-weight:800">Session #<?= (int)$selected['id'] ?></div><div style="font-size:.78rem;color:var(--w3)">Started <?= date('d M Y, h:i A', strtotime($selected['created_at'])) ?></div></div>
                <div style="display:flex;gap:.5rem"><select name="status" class="select" style="width:auto"><?php foreach (['new','reviewed','qualified','closed','spam'] as $st): ?><option value="<?= $st ?>" <?= $selected['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select><button class="btn btn-p" type="submit">Update</button></div>
              </form>
              <div class="detail-grid">
                <div class="detail-box"><span>Name</span><?= htmlspecialchars($selected['visitor_name'] ?: '-') ?></div>
                <div class="detail-box"><span>Company</span><?= htmlspecialchars($selected['company_name'] ?: '-') ?></div>
                <div class="detail-box"><span>Email</span><?= htmlspecialchars($selected['email'] ?: '-') ?></div>
                <div class="detail-box"><span>Phone</span><?= htmlspecialchars($selected['phone'] ?: '-') ?></div>
                <div class="detail-box"><span>Service Needed</span><?= htmlspecialchars($selected['services_needed'] ?: '-') ?></div>
                <div class="detail-box"><span>Budget</span><?= htmlspecialchars($selected['budget'] ?: '-') ?></div>
              </div>
              <div class="detail-box"><span>Captured Notes</span><?= nl2br(htmlspecialchars($selected['notes'] ?: '-')) ?></div>
            </div>
            <div class="message-stream"><?php foreach ($messages as $msg): ?><div class="chat-bubble <?= $msg['sender']==='visitor'?'visitor':'bot' ?>"><div style="font-size:.68rem;color:var(--w3);font-weight:800;text-transform:uppercase;margin-bottom:.25rem"><?= htmlspecialchars($msg['sender']) ?> - <?= date('h:i A', strtotime($msg['created_at'])) ?></div><?= htmlspecialchars($msg['message']) ?></div><?php endforeach; ?></div>
          <?php else: ?>
            <div class="card">Choose a visitor from the left to view the chat.</div>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </div>
</div>
<?php admin_shell_script(); ?>
</body>
</html>
