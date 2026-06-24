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
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save_context') {
            $type = in_array($_POST['type'] ?? '', ['faq','article','pdf','note']) ? $_POST['type'] : 'faq';
            $title = sanitize($_POST['title'] ?? '');
            $keywords = sanitize($_POST['keywords'] ?? '');
            $content = trim((string)($_POST['content'] ?? ''));
            $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
            $file_path = '';

            if (!empty($_FILES['context_file']['name'])) {
                $upload_dir = __DIR__ . '/../assets/uploads/chatbot-context/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $orig = basename($_FILES['context_file']['name']);
                $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf','txt','md'])) {
                    $error = 'Only PDF, TXT, and MD files are allowed.';
                } elseif ($_FILES['context_file']['size'] > 10 * 1024 * 1024) {
                    $error = 'File too large. Maximum size is 10MB.';
                } else {
                    $safe = 'chatbot_context_' . time() . '_' . preg_replace('/[^a-z0-9.\-_]/i', '-', $orig);
                    if (move_uploaded_file($_FILES['context_file']['tmp_name'], $upload_dir . $safe)) {
                        $file_path = 'assets/uploads/chatbot-context/' . $safe;
                        if (!$content && in_array($ext, ['txt','md'])) {
                            $content = trim(file_get_contents($upload_dir . $safe));
                        }
                    }
                }
            }

            if (!$error) {
                if (!$title || !$content) {
                    $error = 'Title and context answer/content are required. For PDFs, paste the important text in the content box too.';
                } else {
                    $pdo->prepare("INSERT INTO chatbot_context(type,title,keywords,content,file_path,status) VALUES(?,?,?,?,?,?)")
                        ->execute([$type, $title, $keywords, $content, $file_path, $status]);
                    $success = 'Chatbot context saved.';
                }
            }
        }

        if ($action === 'delete_context') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                $pdo->prepare("DELETE FROM chatbot_context WHERE id=?")->execute([$id]);
                $success = 'Context item deleted.';
            }
        }

        if ($action === 'update_session') {
            $id = (int)($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['new','reviewed','qualified','closed','spam']) ? $_POST['status'] : 'new';
            if ($id) {
                $pdo->prepare("UPDATE chatbot_sessions SET status=? WHERE id=?")->execute([$status, $id]);
                $success = 'Chat status updated.';
            }
        }
    }
}

admin_mark_seen('chatbot');

$contexts = $pdo->query("SELECT * FROM chatbot_context ORDER BY updated_at DESC")->fetchAll();
$chat_count = $pdo->query("SELECT COUNT(*) FROM chatbot_sessions")->fetchColumn();
$new_leads_count = admin_new_count($pdo, 'leads', 'contact_leads');
$new_visitors_count = admin_new_count($pdo, 'visitors', 'chatbot_sessions');
$new_banners_count = admin_new_count($pdo, 'banners', 'banners');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Chatbot Dashboard - Growing Digitally</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
<style>
.context-card{background:var(--bg3);border:1px solid var(--b);border-radius:14px;padding:1rem;margin-bottom:.75rem}
.context-content{font-size:.82rem;color:var(--w6);line-height:1.6;max-height:90px;overflow:hidden;margin-top:.5rem}
</style>
</head>
<body>
<div id="app">
  <?php admin_topbar($pdo, $role, $initials); ?>

  <div class="app-body">
    <?php admin_sidebar($pdo, 'chatbot', $role); ?>

    <main class="main">
      <div class="page-header">
        <div>
          <div class="page-title">Chatbot</div>
          <div class="page-sub">Manage chatbot FAQs, articles, PDF context, and training notes. Visitor conversations are now in Visitors Chats.</div>
        </div>
      </div>

      <?php if ($success): ?><div class="card" style="border-color:rgba(34,197,94,.3);color:var(--green);margin-bottom:1rem"><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="card" style="border-color:rgba(244,63,94,.3);color:var(--rose);margin-bottom:1rem"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <div class="grid3" style="margin-bottom:1rem">
        <div class="metric-card"><div class="metric-label">Context Items</div><div class="metric-val" style="color:var(--vll)"><?= count($contexts) ?></div></div>
        <div class="metric-card"><div class="metric-label">Visitor Chats</div><div class="metric-val"><?= (int)$chat_count ?></div></div>
        <div class="metric-card"><div class="metric-label">Mode</div><div class="metric-val" style="font-size:1.45rem;color:var(--green)">Free</div></div>
      </div>

      <section class="grid2">
        <div class="card">
          <div class="section-title">Add Chatbot Context</div>
          <p style="font-size:.82rem;color:var(--w6);line-height:1.6;margin-bottom:1rem">Add FAQs, article summaries, service details, policy notes, and PDF knowledge. For PDFs, upload the file and paste the important text into the content box because this free version does not automatically read PDF text.</p>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_context">
            <div class="fg"><label class="label">Type</label><select class="select" name="type"><option value="faq">FAQ</option><option value="article">Article</option><option value="pdf">PDF</option><option value="note">Note</option></select></div>
            <div class="fg"><label class="label">Title / Question</label><input class="input" name="title" placeholder="How much does website development cost?" required></div>
            <div class="fg"><label class="label">Keywords</label><input class="input" name="keywords" placeholder="website cost, web design price, landing page"></div>
            <div class="fg"><label class="label">Answer / Context</label><textarea class="textarea" name="content" rows="7" placeholder="Write the answer the chatbot should use..." required></textarea></div>
            <div class="fg"><label class="label">Upload PDF/TXT/MD Optional</label><input class="input" type="file" name="context_file" accept=".pdf,.txt,.md"></div>
            <div class="fg"><label class="label">Status</label><select class="select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <button class="btn btn-p" type="submit">Save Context</button>
          </form>
        </div>

        <div>
          <div class="section-title">Saved Context</div>
          <?php foreach ($contexts as $ctx): ?>
            <div class="context-card">
              <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start">
                <div>
                  <div style="font-weight:800"><?= htmlspecialchars($ctx['title']) ?></div>
                  <div style="font-size:.72rem;color:var(--w3);margin-top:.2rem"><?= htmlspecialchars(strtoupper($ctx['type'])) ?> - <?= htmlspecialchars($ctx['keywords'] ?: 'No keywords') ?></div>
                </div>
                <span class="tag-badge <?= $ctx['status']==='active'?'tag-green':'tag-gray' ?>"><?= htmlspecialchars($ctx['status']) ?></span>
              </div>
              <div class="context-content"><?= nl2br(htmlspecialchars($ctx['content'])) ?></div>
              <?php if ($ctx['file_path']): ?><div style="font-size:.75rem;color:var(--w3);margin-top:.5rem">File: <?= htmlspecialchars($ctx['file_path']) ?></div><?php endif; ?>
              <form method="post" style="margin-top:.75rem" onsubmit="return confirm('Delete this context item?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_context">
                <input type="hidden" name="id" value="<?= (int)$ctx['id'] ?>">
                <button class="btn btn-d" type="submit">Delete</button>
              </form>
            </div>
          <?php endforeach; ?>
          <?php if (!$contexts): ?><div class="card">No context added yet.</div><?php endif; ?>
        </div>
      </section>
    </main>
  </div>
</div>
<?php admin_shell_script(); ?>
</body>
</html>
