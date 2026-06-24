<?php
// admin/index.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-shell.php';
require_admin();
try { ensure_site_tables($pdo); } catch (Throwable $e) {}

$user  = current_user();
$role  = current_role();
$name  = $_SESSION['user_name'] ?? 'Admin';
$initial_parts = array_filter(explode(' ', trim($name)));
$initials = '';
foreach ($initial_parts as $part) {
  $initials .= substr($part, 0, 1);
}
$initials = strtoupper($initials);
$initials = substr($initials, 0, 2);

function dashboard_scalar(PDO $pdo, string $sql, $fallback = 0) {
  try {
    $value = $pdo->query($sql)->fetchColumn();
    return $value === false ? $fallback : $value;
  } catch (Throwable $e) {
    return $fallback;
  }
}

function dashboard_rows(PDO $pdo, string $sql): array {
  try {
    $rows = $pdo->query($sql)->fetchAll();
    return is_array($rows) ? $rows : [];
  } catch (Throwable $e) {
    return [];
  }
}

function dashboard_pairs(PDO $pdo, string $sql): array {
  try {
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
    return is_array($rows) ? $rows : [];
  } catch (Throwable $e) {
    return [];
  }
}

function dashboard_new_count(PDO $pdo, string $section, string $table): int {
  try {
    return (int)admin_new_count($pdo, $section, $table);
  } catch (Throwable $e) {
    return 0;
  }
}

// Dashboard metrics
$total_leads   = dashboard_scalar($pdo, "SELECT COUNT(*) FROM contact_leads");
$new_leads     = dashboard_scalar($pdo, "SELECT COUNT(*) FROM contact_leads WHERE status='new'");
$total_users   = dashboard_scalar($pdo, "SELECT COUNT(*) FROM users");
$active_banners= dashboard_scalar($pdo, "SELECT COUNT(*) FROM banners WHERE active=1");
$recent_leads  = dashboard_rows($pdo, "SELECT * FROM contact_leads ORDER BY created_at DESC LIMIT 7");
$all_leads     = dashboard_rows($pdo, "SELECT * FROM contact_leads ORDER BY created_at DESC");
$all_users     = dashboard_rows($pdo, "SELECT * FROM users ORDER BY created_at DESC");
$all_banners   = dashboard_rows($pdo, "SELECT * FROM banners ORDER BY sort_order");
$all_services  = dashboard_rows($pdo, "SELECT * FROM services ORDER BY sort_order");
$all_plans     = dashboard_rows($pdo, "SELECT * FROM pricing_plans ORDER BY sort_order");
$all_testi     = dashboard_rows($pdo, "SELECT * FROM testimonials ORDER BY sort_order");
$all_posts     = dashboard_rows($pdo, "SELECT bp.*,u.name as author_name FROM blog_posts bp LEFT JOIN users u ON u.id=bp.author_id ORDER BY bp.created_at DESC");
$lead_status_counts = dashboard_pairs($pdo, "SELECT status,COUNT(*) c FROM contact_leads GROUP BY status");
$all_addons = dashboard_rows($pdo, "SELECT * FROM add_on_services ORDER BY sort_order,name");
$all_projects = dashboard_rows($pdo, "SELECT * FROM managed_projects ORDER BY created_at DESC");
$project_status_counts = dashboard_pairs($pdo, "SELECT status,COUNT(*) c FROM managed_projects GROUP BY status");
$chatbot_sessions = 0;
$new_chatbot_sessions = 0;
$new_visitors_count = 0;
$new_context_count = 0;
$new_banners_count = dashboard_new_count($pdo, 'banners', 'banners');
$new_projects_count = dashboard_new_count($pdo, 'projects', 'managed_projects');
$new_addons_count = dashboard_new_count($pdo, 'addons', 'add_on_services');
try {
  require_once __DIR__ . '/../includes/chatbot-store.php';
  ensure_chatbot_tables($pdo);
  $chatbot_sessions = dashboard_scalar($pdo, "SELECT COUNT(*) FROM chatbot_sessions");
  $new_chatbot_sessions = dashboard_scalar($pdo, "SELECT COUNT(*) FROM chatbot_sessions WHERE status='new'");
  $new_visitors_count = dashboard_new_count($pdo, 'visitors', 'chatbot_sessions');
  $new_context_count = dashboard_new_count($pdo, 'chatbot', 'chatbot_context');
} catch (Throwable $e) {
  $chatbot_sessions = 0;
  $new_chatbot_sessions = 0;
}
$new_leads_badge = dashboard_new_count($pdo, 'leads', 'contact_leads');

// Settings map
$settings_raw = dashboard_rows($pdo, "SELECT setting_key,setting_value FROM settings");
$settings = [];
foreach ($settings_raw as $s) $settings[$s['setting_key']] = $s['setting_value'];

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Growing Digitally</title>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body>
<div id="app">
  <?php admin_topbar($pdo, $role, $initials); ?>

  <div class="app-body">
    <?php admin_sidebar($pdo, 'dashboard', $role); ?>

    <!-- MAIN AREA -->
    <div class="main" id="main-area">

      <!-- ═══ OVERVIEW ═══ -->
      <div class="panel active" id="panel-overview">
        <div class="page-header">
          <div>
            <div class="page-title">Good <?= date('H')<12?'morning':(date('H')<18?'afternoon':'evening') ?>, <?= htmlspecialchars(explode(' ',$name)[0]) ?> 👋</div>
            <div class="page-sub">Agency at a glance — <?= date('l, d F Y') ?></div>
          </div>
          <button class="btn btn-p" onclick="nav('leads',document.querySelector('[data-section=leads]'))">View All Leads →</button>
        </div>
        <div class="grid4" style="margin-bottom:1rem">
          <div class="metric-card"><div class="metric-label">Total Leads</div><div class="metric-val" style="color:var(--vll)"><?= $total_leads ?></div><div class="metric-change up">All time</div></div>
          <div class="metric-card"><div class="metric-label">New Leads</div><div class="metric-val" style="color:var(--cyan)"><?= $new_leads ?></div><div class="metric-change up">Awaiting contact</div></div>
          <div class="metric-card"><div class="metric-label">Active Banners</div><div class="metric-val" style="color:var(--green)"><?= $active_banners ?></div><div class="metric-change">On website now</div></div>
          <div class="metric-card"><div class="metric-label">Chatbot Chats</div><div class="metric-val"><?= (int)$chatbot_sessions ?></div><div class="metric-change">Visitor conversations</div></div>
        </div>
        <div class="grid2">
          <div class="card">
            <div class="section-title">Recent Leads</div>
            <table class="tbl">
              <thead><tr><th>Name</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($recent_leads as $l): ?>
                <tr>
                  <td><?= htmlspecialchars($l['first_name'].' '.$l['last_name']) ?></td>
                  <td><?= htmlspecialchars($l['service'] ?: '—') ?></td>
                  <td><?= date('d M', strtotime($l['created_at'])) ?></td>
                  <td><span class="tag-badge tag-<?= $l['status']==='new'?'violet':($l['status']==='qualified'?'green':'amber') ?>"><?= htmlspecialchars(ucfirst($l['status'])) ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card">
            <div class="section-title">Quick Actions</div>
            <div style="display:flex;flex-direction:column;gap:.75rem">
              <button class="btn btn-p" onclick="nav('banners',document.querySelector('[data-section=banners]'))" style="justify-content:flex-start"><?= admin_icon('banners') ?> Add New Banner</button>
              <button class="btn btn-o" onclick="nav('leads',document.querySelector('[data-section=leads]'))" style="justify-content:flex-start"><?= admin_icon('leads') ?> Review New Leads</button>
              <a class="btn btn-o" href="<?= SITE_URL ?>/admin/visitors-chats.php" style="justify-content:flex-start;text-decoration:none"><?= admin_icon('visitors') ?> Review Visitors Chats</a>
              <button class="btn btn-o" onclick="nav('content',null)" style="justify-content:flex-start"><?= admin_icon('content') ?> Edit Hero Content</button>
              <button class="btn btn-o" onclick="nav('blog',null)" style="justify-content:flex-start"><?= admin_icon('blog') ?> Write Blog Post</button>
              <?php if ($role==='admin'): ?>
              <button class="btn btn-o" onclick="nav('users',null)" style="justify-content:flex-start"><?= admin_icon('users') ?> Manage Users</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- ═══ LEADS ═══ -->
      <div class="panel" id="panel-analytics">
        <div class="page-header">
          <div><div class="page-title">Analytics</div><div class="page-sub">Lead and project status overview</div></div>
        </div>
        <div class="grid2">
          <div class="card">
            <div class="section-title">Leads by Status</div>
            <div class="column-chart">
              <?php $lead_values = array_values($lead_status_counts ?: [1]); $lead_values[] = 1; $lead_max = max($lead_values); foreach (['new','contacted','qualified','closed','lost'] as $status): $count=(int)($lead_status_counts[$status] ?? 0); ?>
              <div class="column-item">
                <div class="column-value"><?= $count ?></div>
                <div class="column-track"><div class="column-fill" style="height:<?= max(6, ($count/$lead_max)*100) ?>%"></div></div>
                <div class="column-label"><?= ucfirst($status) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="card">
            <div class="section-title">Projects by Status</div>
            <div class="column-chart">
              <?php $project_values = array_values($project_status_counts ?: [1]); $project_values[] = 1; $project_max = max($project_values); foreach (['planning','in_progress','review','completed','on_hold','cancelled'] as $status): $count=(int)($project_status_counts[$status] ?? 0); ?>
              <div class="column-item">
                <div class="column-value"><?= $count ?></div>
                <div class="column-track"><div class="column-fill alt" style="height:<?= max(6, ($count/$project_max)*100) ?>%"></div></div>
                <div class="column-label"><?= ucwords(str_replace('_',' ',$status)) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="panel" id="panel-leads">
        <div class="page-header">
          <div><div class="page-title">Client Leads</div><div class="page-sub"><?= $total_leads ?> total · <?= $new_leads ?> new</div></div>
          <div style="display:flex;gap:.5rem">
            <select class="select" id="lead-filter" style="width:auto;font-size:.8rem" onchange="filterLeads(this.value)">
              <option value="">All Status</option>
              <option value="new">New</option>
              <option value="contacted">Contacted</option>
              <option value="qualified">Qualified</option>
              <option value="closed">Closed</option>
              <option value="lost">Lost</option>
            </select>
          </div>
        </div>
        <div class="card" style="overflow-x:auto">
          <table class="tbl" id="leads-table">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Service</th><th>Budget</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($all_leads as $l): ?>
              <tr data-status="<?= $l['status'] ?>">
                <td style="color:var(--w)"><?= htmlspecialchars($l['first_name'].' '.$l['last_name']) ?></td>
                <td><?= htmlspecialchars($l['email']) ?></td>
                <td><?= htmlspecialchars($l['phone'] ?: '—') ?></td>
                <td><?= htmlspecialchars($l['service'] ?: '—') ?></td>
                <td><?= htmlspecialchars($l['budget'] ?: '—') ?></td>
                <td><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                <td>
                  <select class="select" style="padding:4px 8px;font-size:.75rem;width:auto" onchange="updateLeadStatus(<?= $l['id'] ?>,this.value)">
                    <?php foreach (['new','contacted','qualified','closed','lost'] as $s): ?>
                    <option value="<?= $s ?>"<?= $l['status']===$s?' selected':'' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <button class="btn btn-o" style="padding:4px 10px;font-size:.72rem" onclick="viewLead(<?= htmlspecialchars(json_encode($l)) ?>)">View</button>
                  <button class="btn btn-o" style="padding:4px 10px;font-size:.72rem;margin-left:.4rem" onclick="editLead(<?= htmlspecialchars(json_encode($l)) ?>)">Edit</button>
                  <button class="btn btn-d" style="padding:4px 10px;font-size:.72rem;margin-left:.4rem" onclick="deleteLead(<?= (int)$l['id'] ?>)">Delete</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ═══ BANNERS ═══ -->
      <div class="panel" id="panel-projects">
        <div class="page-header">
          <div><div class="page-title">Projects</div><div class="page-sub">Track active client work and delivery status</div></div>
          <button class="btn btn-p" onclick="openProjectModal()">+ Add Project</button>
        </div>
        <div class="card" style="overflow-x:auto">
          <table class="tbl">
            <thead><tr><th>Project</th><th>Client</th><th>Category</th><th>Price</th><th>Due</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($all_projects as $p): ?>
              <tr>
                <td style="color:var(--w);font-weight:600"><?= htmlspecialchars($p['project_name']) ?></td>
                <td><?= htmlspecialchars($p['client_name']) ?><br><span style="font-size:.72rem;color:var(--w3)"><?= htmlspecialchars($p['client_email'] ?: $p['client_phone'] ?: '') ?></span></td>
                <td><?= htmlspecialchars($p['category'] ?: '-') ?></td>
                <td><?= $p['price'] !== null ? 'Rs. '.number_format((float)$p['price']) : '-' ?></td>
                <td><?= $p['due_date'] ? date('d M Y', strtotime($p['due_date'])) : '-' ?></td>
                <td>
                  <select class="select" style="padding:4px 8px;font-size:.75rem;width:auto" onchange="updateProjectStatus(<?= $p['id'] ?>,this.value)">
                    <?php foreach (['planning','in_progress','review','completed','on_hold','cancelled'] as $s): ?>
                    <option value="<?= $s ?>"<?= $p['status']===$s?' selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editProject(<?= htmlspecialchars(json_encode($p)) ?>)">Edit</button>
                  <button class="btn btn-d" style="font-size:.72rem;padding:4px 10px;margin-left:.5rem" onclick="deleteProject(<?= $p['id'] ?>)">Delete</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel" id="panel-banners">
        <div class="page-header">
          <div><div class="page-title">Banner Manager</div><div class="page-sub">The active banner appears at the top of every public page until a visitor closes it.</div></div>
          <button class="btn btn-p" onclick="openBannerModal()">+ New Banner</button>
        </div>
        <div id="banners-list" style="display:flex;flex-direction:column;gap:1rem">
          <?php foreach ($all_banners as $b): ?>
          <div class="card" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
            <div style="flex:1">
              <div style="font-weight:700;font-size:.95rem"><?= htmlspecialchars($b['title']) ?></div>
              <div style="font-size:.78rem;color:var(--w3);margin-top:2px"><?= htmlspecialchars($b['subtitle'] ?? '') ?></div>
              <div style="margin-top:.75rem;padding:.75rem 1rem;border-radius:10px;background:<?= htmlspecialchars($b['bg_color']) ?>;font-size:.82rem;font-weight:600;color:<?= htmlspecialchars($b['text_color']??'#fff') ?>">
                Preview: <?= htmlspecialchars($b['title']) ?>
                <?php if ($b['button_text']): ?> <span style="background:rgba(255,255,255,.2);padding:2px 10px;border-radius:6px;margin-left:.5rem"><?= htmlspecialchars($b['button_text']) ?></span><?php endif; ?>
              </div>
            </div>
            <div class="admin-card-actions" style="display:flex;align-items:center;gap:.75rem;flex-shrink:0">
              <span class="tag-badge <?= $b['active']?'tag-green':'tag-gray' ?>"><?= $b['active']?'Active':'Inactive' ?></span>
              <button class="btn btn-o" onclick="toggleBanner(<?= $b['id'] ?>,<?= $b['active']?0:1 ?>)"><?= $b['active']?'Deactivate':'Activate' ?></button>
              <button class="btn btn-d" onclick="deleteBanner(<?= $b['id'] ?>)">Delete</button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ═══ CONTENT EDITOR ═══ -->
      <div class="panel" id="panel-content">
        <div class="page-header">
          <div><div class="page-title">Content Editor</div><div class="page-sub">Edit website hero, CTA, and footer text</div></div>
          <button class="btn btn-p" onclick="saveContent()">Save All Changes</button>
        </div>
        <div class="grid2">
          <div class="card">
            <div class="section-title">Hero Section</div>
            <div class="fg"><label class="label">Hero Headline (HTML allowed)</label>
              <textarea class="textarea" id="c-hero-headline" style="min-height:60px"><?= htmlspecialchars($settings['hero_headline'] ?? '') ?></textarea></div>
            <div class="fg"><label class="label">Hero Sub-text</label>
              <textarea class="textarea" id="c-hero-subtext"><?= htmlspecialchars($settings['hero_subtext'] ?? '') ?></textarea></div>
            <div class="fg"><label class="label">Primary CTA Button Text</label>
              <input class="input" id="c-hero-cta-primary" value="<?= htmlspecialchars($settings['hero_cta_primary'] ?? '') ?>"></div>
            <div class="fg"><label class="label">Secondary CTA Button Text</label>
              <input class="input" id="c-hero-cta-secondary" value="<?= htmlspecialchars($settings['hero_cta_secondary'] ?? '') ?>"></div>
          </div>
          <div class="card">
            <div class="section-title">Footer & Brand</div>
            <div class="fg"><label class="label">Site Name</label>
              <input class="input" id="c-site-name" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>"></div>
            <div class="fg"><label class="label">Footer About Text</label>
              <textarea class="textarea" id="c-footer-about"><?= htmlspecialchars($settings['footer_about'] ?? '') ?></textarea></div>
            <div class="fg"><label class="label">Contact Email</label>
              <input class="input" type="email" id="c-contact-email" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>"></div>
            <div class="fg"><label class="label">Contact Phone</label>
              <input class="input" id="c-contact-phone" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>"></div>
            <div class="fg"><label class="label">Office Address</label>
              <input class="input" id="c-contact-address" value="<?= htmlspecialchars($settings['contact_address'] ?? '') ?>"></div>
          </div>
        </div>
      </div>

      <!-- ═══ SERVICES ═══ -->
      <div class="panel" id="panel-services">
        <div class="page-header">
          <div><div class="page-title">Services</div><div class="page-sub">Manage service cards displayed on website</div></div>
          <button class="btn btn-p" onclick="openServiceModal()">+ Add Service</button>
        </div>
        <div class="card" style="overflow-x:auto">
          <table class="tbl">
            <thead><tr><th>Icon</th><th>Title</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($all_services as $s): ?>
              <tr>
                <td style="font-size:1.5rem"><?= htmlspecialchars($s['icon']) ?></td>
                <td style="color:var(--w);font-weight:600"><?= htmlspecialchars($s['title']) ?></td>
                <td><span class="tag-badge <?= $s['status']==='active'?'tag-green':'tag-gray' ?>"><?= ucfirst($s['status']) ?></span></td>
                <td>
                  <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editService(<?= htmlspecialchars(json_encode($s)) ?>)">Edit</button>
                  <button class="btn btn-d" style="font-size:.72px;padding:4px 10px;margin-left:.5rem" onclick="deleteService(<?= $s['id'] ?>)">Delete</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ═══ PRICING ═══ -->
      <div class="panel" id="panel-addons">
        <div class="page-header">
          <div><div class="page-title">Add-On Services</div><div class="page-sub">Manage add-ons shown on pricing and services pages</div></div>
          <button class="btn btn-p" onclick="openAddonModal()">+ Add Add-On</button>
        </div>
        <div class="card" style="overflow-x:auto">
          <table class="tbl">
            <thead><tr><th>Name</th><th>Description</th><th>Price</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($all_addons as $a): ?>
              <tr>
                <td style="color:var(--w);font-weight:600"><?= htmlspecialchars($a['name']) ?></td>
                <td><?= htmlspecialchars($a['description'] ?: '-') ?></td>
                <td><?= htmlspecialchars(trim(($a['price'] ?? '') . ' ' . ($a['billing_unit'] ?? '')) ?: '-') ?></td>
                <td><?= (int)$a['sort_order'] ?></td>
                <td><span class="tag-badge <?= $a['status']==='active'?'tag-green':'tag-gray' ?>"><?= ucfirst($a['status']) ?></span></td>
                <td>
                  <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editAddon(<?= htmlspecialchars(json_encode($a)) ?>)">Edit</button>
                  <button class="btn btn-d" style="font-size:.72rem;padding:4px 10px;margin-left:.5rem" onclick="deleteAddon(<?= $a['id'] ?>)">Delete</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel" id="panel-pricing">
        <div class="page-header">
          <div><div class="page-title">Pricing Plans</div><div class="page-sub">Manage pricing plans shown on website</div></div>
          <button class="btn btn-p" onclick="openPlanModal()">+ Add Plan</button>
        </div>
        <div style="display:flex;flex-direction:column;gap:1rem">
          <?php foreach ($all_plans as $p): ?>
          <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
              <div>
                <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.2rem;font-weight:900"><?= htmlspecialchars($p['title']) ?></div>
                <div style="margin-top:.3rem">
                  <span style="font-size:1.4rem;font-weight:900;color:var(--vll)">₹<?= number_format($p['price_monthly']) ?></span>
                  <span style="font-size:.75rem;color:var(--w3)"> /mo · Annual: ₹<?= number_format($p['price_annual']) ?></span>
                </div>
                <div style="font-size:.83rem;color:var(--w6);margin-top:.4rem"><?= htmlspecialchars($p['description']) ?></div>
              </div>
              <div class="admin-card-actions" style="display:flex;align-items:center;gap:.75rem">
                <?php if ($p['highlighted']): ?><span class="tag-badge tag-violet">Most Popular</span><?php endif; ?>
                <span class="tag-badge <?= $p['status']==='active'?'tag-green':'tag-gray' ?>"><?= ucfirst($p['status']) ?></span>
                <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editPlan(<?= htmlspecialchars(json_encode($p)) ?>)">Edit</button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ═══ TESTIMONIALS ═══ -->
      <div class="panel" id="panel-testimonials">
        <div class="page-header">
          <div><div class="page-title">Testimonials</div><div class="page-sub">Manage client reviews shown on homepage</div></div>
          <button class="btn btn-p" onclick="openTestiModal()">+ Add Testimonial</button>
        </div>
        <div style="display:flex;flex-direction:column;gap:1rem">
          <?php foreach ($all_testi as $t): ?>
          <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem">
              <div style="flex:1">
                <div style="color:#f59e0b;font-size:.9rem;letter-spacing:2px;margin-bottom:.5rem"><?= str_repeat('★',(int)$t['rating']) ?></div>
                <p style="font-size:.88rem;color:var(--w6);font-style:italic;margin-bottom:.75rem">"<?= htmlspecialchars(substr($t['review'],0,200)) ?>..."</p>
                <div style="font-weight:700;font-size:.9rem"><?= htmlspecialchars($t['client_name']) ?></div>
                <div style="font-size:.75rem;color:var(--w3)"><?= htmlspecialchars($t['company']) ?></div>
              </div>
              <div style="display:flex;flex-direction:column;gap:.5rem">
                <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editTesti(<?= htmlspecialchars(json_encode($t)) ?>)">Edit</button>
                <button class="btn btn-d" style="font-size:.72rem;padding:4px 10px" onclick="deleteTesti(<?= $t['id'] ?>)">Delete</button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ═══ BLOG ═══ -->
      <div class="panel" id="panel-blog">
        <div class="page-header">
          <div><div class="page-title">Blog Posts</div><div class="page-sub"><?= count($all_posts) ?> posts total</div></div>
          <button class="btn btn-p" onclick="openBlogModal()">+ New Post</button>
        </div>
        <div class="card" style="overflow-x:auto">
          <table class="tbl">
            <thead><tr><th>Title</th><th>Author</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($all_posts as $p): ?>
              <tr>
                <td style="color:var(--w);font-weight:600"><?= htmlspecialchars($p['title']) ?></td>
                <td><?= htmlspecialchars($p['author_name'] ?? '—') ?></td>
                <td><span class="tag-badge <?= $p['status']==='published'?'tag-green':'tag-amber' ?>"><?= ucfirst($p['status']) ?></span></td>
                <td><?= date('d M Y', strtotime($p['created_at'])) ?></td>
                <td>
                  <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editPost(<?= htmlspecialchars(json_encode($p)) ?>)">Edit</button>
                  <button class="btn btn-d" style="font-size:.72rem;padding:4px 10px;margin-left:.5rem" onclick="deletePost(<?= $p['id'] ?>)">Delete</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ═══ USERS (admin only) ═══ -->
      <?php if ($role === 'admin'): ?>
      <div class="panel" id="panel-users">
        <div class="page-header">
          <div><div class="page-title">User Management</div><div class="page-sub"><?= $total_users ?> users total</div></div>
          <button class="btn btn-p" onclick="openUserModal()">+ Add User</button>
        </div>
        <div class="card" style="overflow-x:auto">
          <table class="tbl">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($all_users as $u): ?>
              <tr>
                <td style="color:var(--w);font-weight:600"><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="tag-badge <?= $u['role']==='admin'?'tag-violet':($u['role']==='team'?'tag-cyan':'tag-amber') ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><span class="tag-badge <?= $u['status']==='active'?'tag-green':'tag-rose' ?>"><?= ucfirst($u['status']) ?></span></td>
                <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                  <button class="btn btn-o" style="font-size:.72rem;padding:4px 10px" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)">Edit</button>
                  <?php if ($u['id'] != $_SESSION['user_id']): ?>
                  <button class="btn btn-d" style="font-size:.72rem;padding:4px 10px;margin-left:.5rem" onclick="deleteUser(<?= $u['id'] ?>)">Delete</button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- ═══ SETTINGS ═══ -->
      <div class="panel" id="panel-settings">
        <div class="page-header">
          <div><div class="page-title">Settings</div><div class="page-sub">Site configuration, SEO, social links</div></div>
          <button class="btn btn-p" onclick="saveSettings()">Save Settings</button>
        </div>
        <div class="grid2">
          <div class="card">
            <div class="section-title">Social Media Links</div>
            <?php foreach (['social_linkedin'=>'LinkedIn URL','social_facebook'=>'Facebook URL','social_instagram'=>'Instagram URL','social_youtube'=>'YouTube URL'] as $key=>$lbl): ?>
            <div class="fg"><label class="label"><?= $lbl ?></label>
              <input class="input" id="s-<?= $key ?>" value="<?= htmlspecialchars($settings[$key]??'') ?>" placeholder="https://..."></div>
            <?php endforeach; ?>
          </div>
          <div class="card">
            <div class="section-title">SEO Settings</div>
            <div class="fg"><label class="label">SEO Title</label>
              <input class="input" id="s-seo_title" value="<?= htmlspecialchars($settings['seo_title']??'') ?>"></div>
            <div class="fg"><label class="label">Meta Description</label>
              <textarea class="textarea" id="s-seo_description"><?= htmlspecialchars($settings['seo_description']??'') ?></textarea></div>
            <div class="fg"><label class="label">Google Analytics ID (e.g. G-XXXXXXXX)</label>
              <input class="input" id="s-ga_tracking_id" value="<?= htmlspecialchars($settings['ga_tracking_id']??'') ?>"></div>
            <div class="fg"><label class="label">Meta Pixel ID</label>
              <input class="input" id="s-meta_pixel_id" value="<?= htmlspecialchars($settings['meta_pixel_id']??'') ?>"></div>
          </div>
        </div>
      </div>

    </div><!-- /main -->
  </div><!-- /app-body -->
</div><!-- /app -->

<!-- ═══ MODALS ═══ -->

<!-- Lead Detail Modal -->
<div class="modal-overlay hidden" id="modal-lead">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title">Lead Details</div>
      <button class="modal-close" onclick="closeModal('modal-lead')">✕</button>
    </div>
    <div id="lead-detail-content"></div>
  </div>
</div>

<!-- Banner Modal -->
<div class="modal-overlay hidden" id="modal-banner">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title">New Banner</div>
      <button class="modal-close" onclick="closeModal('modal-banner')">✕</button>
    </div>
    <form id="banner-form" onsubmit="saveBanner(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="fg"><label class="label">Banner Title / Text *</label><input class="input" name="title" required placeholder="🎉 Special offer..."></div>
      <div class="fg"><label class="label">Subtitle (optional)</label><input class="input" name="subtitle" placeholder="More details..."></div>
      <div class="fg"><label class="label">Background (CSS color or gradient)</label><input class="input" name="bg_color" value="linear-gradient(135deg,#7c3aed,#06b6d4)" placeholder="#7c3aed"></div>
      <div class="fg"><label class="label">Text Color</label><input class="input" name="text_color" value="#ffffff" placeholder="#ffffff"></div>
      <div class="fg"><label class="label">Button Text</label><input class="input" name="button_text" placeholder="Learn More →"></div>
      <div class="fg"><label class="label">Button Link</label><input class="input" name="button_link" placeholder="contact.php"></div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Create Banner</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-banner')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay hidden" id="modal-lead-edit">
  <div class="modal-box" style="max-width:680px">
    <div class="modal-header">
      <div class="modal-title">Edit Lead</div>
      <button class="modal-close" onclick="closeModal('modal-lead-edit')">x</button>
    </div>
    <form id="lead-edit-form" onsubmit="saveLead(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="lead-edit-id">
      <div class="grid2">
        <div class="fg"><label class="label">First Name *</label><input class="input" name="first_name" id="lead-edit-first" required></div>
        <div class="fg"><label class="label">Last Name</label><input class="input" name="last_name" id="lead-edit-last"></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Email *</label><input class="input" type="email" name="email" id="lead-edit-email" required></div>
        <div class="fg"><label class="label">Phone</label><input class="input" name="phone" id="lead-edit-phone"></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Company</label><input class="input" name="company" id="lead-edit-company"></div>
        <div class="fg"><label class="label">Service</label><input class="input" name="service" id="lead-edit-service"></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Budget</label><input class="input" name="budget" id="lead-edit-budget"></div>
        <div class="fg"><label class="label">Status</label>
          <select class="select" name="status" id="lead-edit-status">
            <option value="new">New</option><option value="contacted">Contacted</option><option value="qualified">Qualified</option><option value="closed">Closed</option><option value="lost">Lost</option>
          </select>
        </div>
      </div>
      <div class="fg"><label class="label">Message</label><textarea class="textarea" name="message" id="lead-edit-message"></textarea></div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Save Lead</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-lead-edit')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay hidden" id="modal-project">
  <div class="modal-box" style="max-width:680px">
    <div class="modal-header">
      <div class="modal-title" id="project-modal-title">Add Project</div>
      <button class="modal-close" onclick="closeModal('modal-project')">x</button>
    </div>
    <form id="project-form" onsubmit="saveProject(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="project-id">
      <div class="grid2">
        <div class="fg"><label class="label">Project Name *</label><input class="input" name="project_name" id="project-name" required></div>
        <div class="fg"><label class="label">Client Name *</label><input class="input" name="client_name" id="project-client" required></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Client Email</label><input class="input" type="email" name="client_email" id="project-email"></div>
        <div class="fg"><label class="label">Client Phone</label><input class="input" name="client_phone" id="project-phone"></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Category</label><input class="input" name="category" id="project-category"></div>
        <div class="fg"><label class="label">Price</label><input class="input" type="number" step="0.01" name="price" id="project-price"></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Start Date</label><input class="input" type="date" name="start_date" id="project-start"></div>
        <div class="fg"><label class="label">Due Date</label><input class="input" type="date" name="due_date" id="project-due"></div>
      </div>
      <div class="fg"><label class="label">Status</label>
        <select class="select" name="status" id="project-status">
          <option value="planning">Planning</option><option value="in_progress">In Progress</option><option value="review">Review</option><option value="completed">Completed</option><option value="on_hold">On Hold</option><option value="cancelled">Cancelled</option>
        </select>
      </div>
      <div class="fg"><label class="label">Description</label><textarea class="textarea" name="description" id="project-desc"></textarea></div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Save Project</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-project')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Service Modal -->
<div class="modal-overlay hidden" id="modal-service">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title" id="service-modal-title">Add Service</div>
      <button class="modal-close" onclick="closeModal('modal-service')">✕</button>
    </div>
    <form id="service-form" onsubmit="saveService(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="service-id">
      <div class="fg"><label class="label">Service Title *</label><input class="input" name="title" id="service-title" required></div>
      <div class="fg"><label class="label">Icon label</label><input class="input" name="icon" id="service-icon" placeholder="Growth"></div>
      <div class="fg"><label class="label">Description</label><textarea class="textarea" name="description" id="service-desc"></textarea></div>
      <div class="fg"><label class="label">Features (one per line)</label><textarea class="textarea" name="features" id="service-feats" style="min-height:120px" placeholder="Feature 1&#10;Feature 2&#10;Feature 3"></textarea></div>
      <div class="fg"><label class="label">Status</label>
        <select class="select" name="status" id="service-status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Save Service</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-service')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- User Modal -->
<div class="modal-overlay hidden" id="modal-user">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title" id="user-modal-title">Add User</div>
      <button class="modal-close" onclick="closeModal('modal-user')">✕</button>
    </div>
    <form id="user-form" onsubmit="saveUser(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="user-id">
      <div class="fg"><label class="label">Full Name *</label><input class="input" name="name" id="user-name" required></div>
      <div class="fg"><label class="label">Email *</label><input class="input" type="email" name="email" id="user-email" required></div>
      <div class="fg"><label class="label">Password (leave blank to keep existing)</label><input class="input" type="password" name="password" id="user-pass" placeholder="Min 8 characters"></div>
      <div class="fg"><label class="label">Role</label>
        <select class="select" name="role" id="user-role">
          <option value="client">Client</option><option value="team">Team</option><option value="admin">Admin</option>
        </select></div>
      <div class="fg"><label class="label">Status</label>
        <select class="select" name="status" id="user-status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Save User</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-user')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Blog Modal -->
<div class="modal-overlay hidden" id="modal-blog">
  <div class="modal-box" style="max-width:680px">
    <div class="modal-header">
      <div class="modal-title" id="blog-modal-title">New Blog Post</div>
      <button class="modal-close" onclick="closeModal('modal-blog')">✕</button>
    </div>
    <form id="blog-form" onsubmit="savePost(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="blog-id">
      <div class="fg"><label class="label">Title *</label><input class="input" name="title" id="blog-title" required></div>
      <div class="fg"><label class="label">Excerpt</label><textarea class="textarea" name="excerpt" id="blog-excerpt" style="min-height:60px"></textarea></div>
      <div class="fg"><label class="label">Content</label><textarea class="textarea" name="content" id="blog-content" style="min-height:200px"></textarea></div>
      <div class="fg"><label class="label">Status</label>
        <select class="select" name="status" id="blog-status"><option value="draft">Draft</option><option value="published">Published</option></select></div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Save Post</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-blog')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- ═══ MODAL: PRICING PLAN ═══ -->
<div class="modal-overlay hidden" id="modal-addon">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title" id="addon-modal-title">Add Add-On Service</div>
      <button class="modal-close" onclick="closeModal('modal-addon')">x</button>
    </div>
    <form id="addon-form" onsubmit="saveAddon(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="addon-id">
      <div class="fg"><label class="label">Name *</label><input class="input" name="name" id="addon-name" required></div>
      <div class="fg"><label class="label">Description</label><textarea class="textarea" name="description" id="addon-desc"></textarea></div>
      <div class="grid2">
        <div class="fg"><label class="label">Price</label><input class="input" name="price" id="addon-price" placeholder="Rs. 5,000"></div>
        <div class="fg"><label class="label">Billing Unit</label><input class="input" name="billing_unit" id="addon-unit" placeholder="/each"></div>
      </div>
      <div class="grid2">
        <div class="fg"><label class="label">Sort Order</label><input class="input" type="number" name="sort_order" id="addon-sort" value="0"></div>
        <div class="fg"><label class="label">Status</label><select class="select" name="status" id="addon-status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      </div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-p">Save Add-On</button>
        <button type="button" class="btn btn-o" onclick="closeModal('modal-addon')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay hidden" id="modal-plan">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title" id="plan-modal-title">Add Pricing Plan</div>
      <button class="modal-close" onclick="closeModal('modal-plan')">✕</button>
    </div>
    <form onsubmit="savePlan(event)">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="plan-id">
      <div class="fg"><label class="label">Plan Name</label><input name="title" id="plan-title" class="input" placeholder="e.g. Starter" required></div>
      <div class="fg"><label class="label">Monthly Price (₹)</label><input name="price_monthly" id="plan-price-m" class="input" type="number" placeholder="9999" required></div>
      <div class="fg"><label class="label">Annual Price (₹)</label><input name="price_annual" id="plan-price-a" class="input" type="number" placeholder="7999"></div>
      <div class="fg"><label class="label">Short Description</label><textarea name="description" id="plan-desc" class="textarea" rows="2" placeholder="What this plan includes..."></textarea></div>
      <div class="fg"><label class="label">Features (one per line)</label><textarea name="features" id="plan-feats" class="textarea" rows="6" placeholder="5 Social Posts/week&#10;Google Ads Management&#10;Monthly Report"></textarea></div>
      <div class="fg"><label class="label">Highlighted / Featured?</label>
        <select name="highlighted" id="plan-highlighted" class="select">
          <option value="0">No</option>
          <option value="1">Yes — Show as Popular</option>
        </select>
      </div>
      <div class="fg"><label class="label">Status</label>
        <select name="status" id="plan-status" class="select">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem">
        <button type="button" class="btn btn-o" onclick="closeModal('modal-plan')">Cancel</button>
        <button type="submit" class="btn btn-p">Save Plan</button>
      </div>
    </form>
  </div>
</div>

<!-- ═══ MODAL: TESTIMONIAL ═══ -->
<div class="modal-overlay hidden" id="modal-testi">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title" id="testi-modal-title">Add Testimonial</div>
      <button class="modal-close" onclick="closeModal('modal-testi')">✕</button>
    </div>
    <form onsubmit="saveTesti(event)">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="testi-id">
      <div class="fg"><label class="label">Client Name</label><input name="client_name" id="testi-name" class="input" placeholder="Rajesh Mehta" required></div>
      <div class="fg"><label class="label">Company / Designation</label><input name="company" id="testi-company" class="input" placeholder="CEO, Acme Pvt Ltd"></div>
      <div class="fg"><label class="label">Review</label><textarea name="review" id="testi-review" class="textarea" rows="4" placeholder="Working with Growing Digitally was..." required></textarea></div>
      <div class="fg"><label class="label">Rating (1–5)</label>
        <select name="rating" id="testi-rating" class="select">
          <option value="5">⭐⭐⭐⭐⭐ 5 Stars</option>
          <option value="4">⭐⭐⭐⭐ 4 Stars</option>
          <option value="3">⭐⭐⭐ 3 Stars</option>
        </select>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
        <div class="fg"><label class="label">Avatar Initials</label><input name="avatar_initials" id="testi-initials" class="input" placeholder="RM" maxlength="2"></div>
        <div class="fg"><label class="label">Avatar Colour</label><input name="avatar_color" id="testi-color" class="input" type="color" value="#7c3aed" style="height:44px;padding:4px"></div>
      </div>
      <div class="fg"><label class="label">Status</label>
        <select name="status" id="testi-status" class="select">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem">
        <button type="button" class="btn btn-o" onclick="closeModal('modal-testi')">Cancel</button>
        <button type="submit" class="btn btn-p">Save Testimonial</button>
      </div>
    </form>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>
<script>
const SITE_URL = '<?= SITE_URL ?>';
const CSRF     = '<?= $csrf ?>';

// ── NAVIGATION ──
function nav(id, el) {
  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  const panel = document.getElementById('panel-' + id);
  if (panel) panel.classList.add('active');
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  if (el) el.classList.add('active');
  if (el && el.dataset && el.dataset.section) markSeen(el.dataset.section, el);
  document.body.classList.remove('admin-menu-open');
}

function toggleAdminMenu() {
  document.body.classList.toggle('admin-menu-open');
}

async function markSeen(section, el) {
  const badge = el ? el.querySelector('[data-count-section]') : null;
  if (badge) badge.remove();
  const fd = new FormData();
  fd.append('action', 'mark_seen');
  fd.append('section', section);
  fd.append('csrf_token', CSRF);
  try { await fetch(SITE_URL + '/ajax/admin-ajax.php', { method: 'POST', body: fd }); } catch {}
}

document.addEventListener('DOMContentLoaded', () => {
  function openFromHash() {
  const target = (window.location.hash || '#overview').replace('#', '') || 'overview';
  const panel = document.getElementById('panel-' + target);
  if (!panel) return;
  const item = Array.from(document.querySelectorAll('.nav-item')).find(el => {
    const href = el.getAttribute('href') || '';
    return (href.endsWith('#' + target)) || (!window.location.hash && href.endsWith('/admin/index.php'));
  });
  nav(target, item || null);
  }
  document.querySelectorAll('.sidebar .nav-item[href*="#"]').forEach(item => {
    item.addEventListener('click', event => {
      const url = new URL(item.href, window.location.href);
      if (url.pathname === window.location.pathname) {
        event.preventDefault();
        history.pushState(null, '', url.hash);
        openFromHash();
      }
    });
  });
  window.addEventListener('hashchange', openFromHash);
  openFromHash();
});

// ── TOAST ──
function toast(msg, ok=true) {
  const t = document.getElementById('toast');
  t.textContent = (ok ? '✓ ' : '✗ ') + msg;
  t.style.borderColor = ok ? 'rgba(34,197,94,.3)' : 'rgba(244,63,94,.3)';
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3500);
}

// ── MODALS ──
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

// ── LEAD DETAIL ──
function viewLead(l) {
  document.getElementById('lead-detail-content').innerHTML = `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem">
      <div><div class="label">Name</div><div>${l.first_name} ${l.last_name}</div></div>
      <div><div class="label">Email</div><div>${l.email}</div></div>
      <div><div class="label">Phone</div><div>${l.phone||'—'}</div></div>
      <div><div class="label">Company</div><div>${l.company||'—'}</div></div>
      <div><div class="label">Service</div><div>${l.service||'—'}</div></div>
      <div><div class="label">Budget</div><div>${l.budget||'—'}</div></div>
      <div><div class="label">Date</div><div>${l.created_at}</div></div>
      <div><div class="label">IP</div><div>${l.ip_address||'—'}</div></div>
    </div>
    <div><div class="label">Message</div><p style="font-size:.88rem;color:var(--w6);line-height:1.75;background:var(--bg4);padding:1rem;border-radius:10px;margin-top:.3rem">${l.message||'No message provided.'}</p></div>
  `;
  openModal('modal-lead');
}

// ── LEAD STATUS UPDATE ──
async function updateLeadStatus(id, status) {
  const fd = new FormData();
  fd.append('action','update_lead_status'); fd.append('id',id); fd.append('status',status); fd.append('csrf_token',CSRF);
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
}

function editLead(l) {
  document.getElementById('lead-edit-id').value = l.id;
  document.getElementById('lead-edit-first').value = l.first_name || '';
  document.getElementById('lead-edit-last').value = l.last_name || '';
  document.getElementById('lead-edit-email').value = l.email || '';
  document.getElementById('lead-edit-phone').value = l.phone || '';
  document.getElementById('lead-edit-company').value = l.company || '';
  document.getElementById('lead-edit-service').value = l.service || '';
  document.getElementById('lead-edit-budget').value = l.budget || '';
  document.getElementById('lead-edit-status').value = l.status || 'new';
  document.getElementById('lead-edit-message').value = l.message || '';
  openModal('modal-lead-edit');
}
async function saveLead(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'save_lead');
  const res = await fetch(SITE_URL + '/ajax/admin-ajax.php', { method: 'POST', body: fd });
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) { closeModal('modal-lead-edit'); setTimeout(()=>location.reload(),900); }
}
async function deleteLead(id) {
  if (!confirm('Delete this lead? This cannot be undone.')) return;
  const fd = new FormData();
  fd.append('action', 'delete_lead');
  fd.append('id', id);
  fd.append('csrf_token', CSRF);
  const res = await fetch(SITE_URL + '/ajax/admin-ajax.php', { method: 'POST', body: fd });
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) setTimeout(()=>location.reload(),800);
}

function openProjectModal() {
  document.getElementById('project-modal-title').textContent='Add Project';
  document.getElementById('project-form').reset();
  document.getElementById('project-id').value='';
  openModal('modal-project');
}
function editProject(p) {
  document.getElementById('project-modal-title').textContent='Edit Project';
  document.getElementById('project-id').value=p.id;
  document.getElementById('project-name').value=p.project_name||'';
  document.getElementById('project-client').value=p.client_name||'';
  document.getElementById('project-email').value=p.client_email||'';
  document.getElementById('project-phone').value=p.client_phone||'';
  document.getElementById('project-category').value=p.category||'';
  document.getElementById('project-price').value=p.price||'';
  document.getElementById('project-status').value=p.status||'planning';
  document.getElementById('project-start').value=p.start_date||'';
  document.getElementById('project-due').value=p.due_date||'';
  document.getElementById('project-desc').value=p.description||'';
  openModal('modal-project');
}
async function saveProject(e) {
  e.preventDefault();
  const fd=new FormData(e.target); fd.append('action','save_project');
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) { closeModal('modal-project'); setTimeout(()=>location.reload(),900); }
}
async function updateProjectStatus(id, status) {
  const fd=new FormData(); fd.append('action','update_project_status'); fd.append('id',id); fd.append('status',status); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
}
async function deleteProject(id) {
  if(!confirm('Delete this project?')) return;
  const fd=new FormData(); fd.append('action','delete_project'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) setTimeout(()=>location.reload(),800);
}

// ── FILTER LEADS ──
function filterLeads(status) {
  document.querySelectorAll('#leads-table tbody tr').forEach(tr => {
    tr.style.display = (!status || tr.dataset.status===status) ? '' : 'none';
  });
}

// ── BANNER ──
function openBannerModal() { document.getElementById('banner-form').reset(); openModal('modal-banner'); }
async function saveBanner(e) {
  e.preventDefault();
  const fd = new FormData(e.target); fd.append('action','save_banner');
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) { closeModal('modal-banner'); setTimeout(()=>location.reload(),1000); }
}
async function toggleBanner(id, active) {
  const fd = new FormData(); fd.append('action','toggle_banner'); fd.append('id',id); fd.append('active',active); fd.append('csrf_token',CSRF);
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) setTimeout(()=>location.reload(),800);
}
async function deleteBanner(id) {
  if (!confirm('Delete this banner?')) return;
  const fd = new FormData(); fd.append('action','delete_banner'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) setTimeout(()=>location.reload(),800);
}

// ── CONTENT SAVE ──
async function saveContent() {
  const fields = {
    hero_headline: document.getElementById('c-hero-headline').value,
    hero_subtext:  document.getElementById('c-hero-subtext').value,
    hero_cta_primary: document.getElementById('c-hero-cta-primary').value,
    hero_cta_secondary: document.getElementById('c-hero-cta-secondary').value,
    site_name:     document.getElementById('c-site-name').value,
    footer_about:  document.getElementById('c-footer-about').value,
    contact_email: document.getElementById('c-contact-email').value,
    contact_phone: document.getElementById('c-contact-phone').value,
    contact_address: document.getElementById('c-contact-address').value,
  };
  const fd = new FormData(); fd.append('action','save_settings'); fd.append('csrf_token',CSRF);
  for (const [k,v] of Object.entries(fields)) fd.append('settings['+k+']', v);
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
}

// ── SETTINGS SAVE ──
async function saveSettings() {
  const keys = ['social_linkedin','social_facebook','social_instagram','social_youtube','seo_title','seo_description','ga_tracking_id','meta_pixel_id'];
  const fd = new FormData(); fd.append('action','save_settings'); fd.append('csrf_token',CSRF);
  keys.forEach(k => { const el=document.getElementById('s-'+k); if(el) fd.append('settings['+k+']',el.value); });
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
}

// ── SERVICE ──
function openServiceModal() {
  document.getElementById('service-modal-title').textContent='Add Service';
  document.getElementById('service-form').reset();
  document.getElementById('service-id').value='';
  openModal('modal-service');
}
function editService(s) {
  document.getElementById('service-modal-title').textContent='Edit Service';
  document.getElementById('service-id').value=s.id;
  document.getElementById('service-title').value=s.title;
  document.getElementById('service-icon').value=s.icon;
  document.getElementById('service-desc').value=s.description;
  const feats = JSON.parse(s.features||'[]');
  document.getElementById('service-feats').value=feats.join('\n');
  document.getElementById('service-status').value=s.status;
  openModal('modal-service');
}
async function saveService(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  // convert features textarea to JSON
  const featsRaw = fd.get('features');
  const featsArr = featsRaw.split('\n').map(l=>l.trim()).filter(Boolean);
  fd.set('features', JSON.stringify(featsArr));
  fd.append('action','save_service');
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) { closeModal('modal-service'); setTimeout(()=>location.reload(),1000); }
}
async function deleteService(id) {
  if (!confirm('Delete this service?')) return;
  const fd=new FormData(); fd.append('action','delete_service'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) setTimeout(()=>location.reload(),800);
}

// ── USER ──
function openAddonModal() {
  document.getElementById('addon-modal-title').textContent='Add Add-On Service';
  document.getElementById('addon-form').reset();
  document.getElementById('addon-id').value='';
  document.getElementById('addon-sort').value='0';
  openModal('modal-addon');
}
function editAddon(a) {
  document.getElementById('addon-modal-title').textContent='Edit Add-On Service';
  document.getElementById('addon-id').value=a.id;
  document.getElementById('addon-name').value=a.name||'';
  document.getElementById('addon-desc').value=a.description||'';
  document.getElementById('addon-price').value=a.price||'';
  document.getElementById('addon-unit').value=a.billing_unit||'';
  document.getElementById('addon-sort').value=a.sort_order||0;
  document.getElementById('addon-status').value=a.status||'active';
  openModal('modal-addon');
}
async function saveAddon(e) {
  e.preventDefault();
  const fd=new FormData(e.target); fd.append('action','save_addon');
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) { closeModal('modal-addon'); setTimeout(()=>location.reload(),900); }
}
async function deleteAddon(id) {
  if(!confirm('Delete this add-on service?')) return;
  const fd=new FormData(); fd.append('action','delete_addon'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) setTimeout(()=>location.reload(),800);
}

function openUserModal() {
  document.getElementById('user-modal-title').textContent='Add User';
  document.getElementById('user-form').reset();
  document.getElementById('user-id').value='';
  openModal('modal-user');
}
function editUser(u) {
  document.getElementById('user-modal-title').textContent='Edit User';
  document.getElementById('user-id').value=u.id;
  document.getElementById('user-name').value=u.name;
  document.getElementById('user-email').value=u.email;
  document.getElementById('user-role').value=u.role;
  document.getElementById('user-status').value=u.status;
  document.getElementById('user-pass').value='';
  openModal('modal-user');
}
async function saveUser(e) {
  e.preventDefault();
  const fd=new FormData(e.target); fd.append('action','save_user');
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) { closeModal('modal-user'); setTimeout(()=>location.reload(),1000); }
}
async function deleteUser(id) {
  if(!confirm('Delete this user? This cannot be undone.')) return;
  const fd=new FormData(); fd.append('action','delete_user'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) setTimeout(()=>location.reload(),800);
}

// ── BLOG ──
function openBlogModal() {
  document.getElementById('blog-modal-title').textContent='New Blog Post';
  document.getElementById('blog-form').reset();
  document.getElementById('blog-id').value='';
  openModal('modal-blog');
}
function editPost(p) {
  document.getElementById('blog-modal-title').textContent='Edit Post';
  document.getElementById('blog-id').value=p.id;
  document.getElementById('blog-title').value=p.title;
  document.getElementById('blog-excerpt').value=p.excerpt||'';
  document.getElementById('blog-content').value=p.content||'';
  document.getElementById('blog-status').value=p.status;
  openModal('modal-blog');
}
async function savePost(e) {
  e.preventDefault();
  const fd=new FormData(e.target); fd.append('action','save_blog');
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) { closeModal('modal-blog'); setTimeout(()=>location.reload(),1000); }
}
async function deletePost(id) {
  if(!confirm('Delete this post?')) return;
  const fd=new FormData(); fd.append('action','delete_blog'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) setTimeout(()=>location.reload(),800);
}

// ── PRICING ──
function openPlanModal() {
  document.getElementById('plan-modal-title').textContent = 'Add Pricing Plan';
  document.getElementById('plan-id').value = '';
  ['plan-title','plan-price-m','plan-price-a','plan-desc','plan-feats'].forEach(id => { const el=document.getElementById(id); if(el) el.value=''; });
  document.getElementById('plan-highlighted').value = '0';
  document.getElementById('plan-status').value = 'active';
  openModal('modal-plan');
}
function editPlan(p) {
  document.getElementById('plan-modal-title').textContent = 'Edit Pricing Plan';
  document.getElementById('plan-id').value = p.id;
  document.getElementById('plan-title').value = p.title || '';
  document.getElementById('plan-price-m').value = p.price_monthly || p.price || '';
  document.getElementById('plan-price-a').value = p.price_annual || '';
  document.getElementById('plan-desc').value = p.description || '';
  try {
    const feats = JSON.parse(p.features || '[]');
    document.getElementById('plan-feats').value = feats.join('\n');
  } catch(e) { document.getElementById('plan-feats').value = p.features || ''; }
  document.getElementById('plan-highlighted').value = p.highlighted ? '1' : '0';
  document.getElementById('plan-status').value = p.status || 'active';
  openModal('modal-plan');
}
async function savePlan(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const featsRaw = fd.get('features');
  const featsArr = featsRaw.split('\n').map(l=>l.trim()).filter(Boolean);
  fd.set('features', JSON.stringify(featsArr));
  fd.append('action', 'save_plan');
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php', {method:'POST', body:fd});
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) { closeModal('modal-plan'); setTimeout(()=>location.reload(),1000); }
}

// ── TESTIMONIALS ──
function openTestiModal() {
  document.getElementById('testi-modal-title').textContent = 'Add Testimonial';
  document.getElementById('testi-id').value = '';
  ['testi-name','testi-company','testi-review','testi-initials'].forEach(id => { const el=document.getElementById(id); if(el) el.value=''; });
  document.getElementById('testi-rating').value = '5';
  document.getElementById('testi-color').value = '#7c3aed';
  document.getElementById('testi-status').value = 'active';
  openModal('modal-testi');
}
function editTesti(t) {
  document.getElementById('testi-modal-title').textContent = 'Edit Testimonial';
  document.getElementById('testi-id').value = t.id;
  document.getElementById('testi-name').value = t.client_name || '';
  document.getElementById('testi-company').value = t.company || '';
  document.getElementById('testi-review').value = t.review || '';
  document.getElementById('testi-rating').value = t.rating || '5';
  document.getElementById('testi-initials').value = t.avatar_initials || '';
  document.getElementById('testi-color').value = t.avatar_color || '#7c3aed';
  document.getElementById('testi-status').value = t.status || 'active';
  openModal('modal-testi');
}
async function saveTesti(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'save_testi');
  const res = await fetch(SITE_URL+'/ajax/admin-ajax.php', {method:'POST', body:fd});
  const d = await res.json();
  toast(d.message, d.success);
  if (d.success) { closeModal('modal-testi'); setTimeout(()=>location.reload(),1000); }
}
async function deleteTesti(id) {
  if(!confirm('Delete this testimonial?')) return;
  const fd=new FormData(); fd.append('action','delete_testi'); fd.append('id',id); fd.append('csrf_token',CSRF);
  const res=await fetch(SITE_URL+'/ajax/admin-ajax.php',{method:'POST',body:fd});
  const d=await res.json(); toast(d.message,d.success);
  if(d.success) setTimeout(()=>location.reload(),800);
}

// Close modals on overlay click
document.querySelectorAll('.modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if(e.target===o) o.classList.add('hidden'); });
});
</script>
</body>
</html>
