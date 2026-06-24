<?php
// ── includes/header.php ──
require_once __DIR__ . '/auth.php';
check_remember_cookie($pdo);

$user        = current_user();
$is_logged   = is_logged_in();
$is_admin    = $is_logged && in_array(current_role(), ['admin', 'team']);
$site_name   = get_setting($pdo, 'site_name', 'Growing Digitally');
$seo_title   = get_setting($pdo, 'seo_title', 'Growing Digitally — Digital Growth Agency');
$seo_desc    = get_setting($pdo, 'seo_description', '');
$ga_id       = get_setting($pdo, 'ga_tracking_id', '');
$site_url    = rtrim(SITE_URL, '/');

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$active = function($p) use ($current_page) {
    return ($current_page === $p) ? 'active' : '';
};

// Build initials
$user_initials = '';
$first_name    = '';
if ($is_logged && $user) {
    $parts = explode(' ', trim($user['name']));
    foreach ($parts as $p) { if ($p) $user_initials .= strtoupper($p[0]); }
    $user_initials = substr($user_initials, 0, 2);
    $first_name = $parts[0] ?? $user['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($seo_title) ?></title>
<meta name="description" content="<?= htmlspecialchars($seo_desc) ?>">
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $site_url ?>/assets/css/main.css?v=<?= filemtime(__DIR__ . '/../assets/css/main.css') ?>">
<?php if ($ga_id): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($ga_id) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= htmlspecialchars($ga_id) ?>');</script>
<?php endif; ?>
</head>
<body>

<!-- ── ANNOUNCEMENT BANNER (above nav) ── -->
<?php
$banner = null;
try {
    $banner_stmt = $pdo->query("SELECT * FROM banners WHERE active=1 ORDER BY sort_order,id DESC LIMIT 1");
    $banner = $banner_stmt ? $banner_stmt->fetch() : null;
} catch (Throwable $e) {
    $banner = null;
}
if ($banner): ?>
<div class="ann-bar" id="ann-bar" data-id="<?= (int)$banner['id'] ?>" style="background:<?= htmlspecialchars($banner['bg_color']) ?>;color:<?= htmlspecialchars($banner['text_color'] ?? '#ffffff') ?>">
  <span><strong><?= htmlspecialchars($banner['title']) ?></strong>
    <?php if ($banner['subtitle']): ?> — <?= htmlspecialchars($banner['subtitle']) ?><?php endif; ?></span>
  <?php if ($banner['button_text'] && $banner['button_link']): ?>
    <a href="<?= htmlspecialchars($banner['button_link']) ?>" class="ann-btn"
       style="background:<?= htmlspecialchars($banner['button_color'] ?? '#fff') ?>;color:#0a0a0f">
      <?= htmlspecialchars($banner['button_text']) ?>
    </a>
  <?php endif; ?>
  <button class="ann-close" onclick="this.closest('.ann-bar').style.display='none'">✕</button>
</div>
<?php endif; ?>

<!-- ── NAV ── -->
<nav id="nav">
  <a class="logo" href="<?= SITE_URL ?>/index.php">
    <span class="logo-dot"></span><?= htmlspecialchars($site_name) ?>
  </a>

  <ul class="nav-links" id="nav-links">
    <li><a href="<?= SITE_URL ?>/index.php"     class="<?= $active('index') ?>">Home</a></li>
    <li><a href="<?= SITE_URL ?>/about.php"     class="<?= $active('about') ?>">About</a></li>
    <li><a href="<?= SITE_URL ?>/services.php"  class="<?= $active('services') ?>">Services</a></li>
    <li><a href="<?= SITE_URL ?>/process.php"   class="<?= $active('process') ?>">Process</a></li>
    <li><a href="<?= SITE_URL ?>/pricing.php"   class="<?= $active('pricing') ?>">Pricing</a></li>
    <li><a href="<?= SITE_URL ?>/contact.php"   class="<?= $active('contact') ?>">Contact</a></li>
    <?php if ($is_admin): ?>
    <li><a href="<?= SITE_URL ?>/admin/index.php" class="nav-link-dashboard <?= $active('index') ?>">Dashboard</a></li>
    <?php endif; ?>
  </ul>

  <div class="nav-r">

    <?php if ($is_logged && $user): ?>
      <!-- Avatar + Name — clicking goes to profile -->
      <a href="<?= SITE_URL ?>/profile.php" class="nav-user-btn" title="My Profile">
        <div class="nav-avatar"><?= htmlspecialchars($user_initials) ?></div>
        <span class="nav-username"><?= htmlspecialchars($first_name) ?></span>
      </a>
      <!-- Logout button -->
      <a href="<?= SITE_URL ?>/logout.php" class="btn-nav btn-logout">Logout</a>

    <?php else: ?>
      <a href="<?= SITE_URL ?>/login.php"   class="btn-nav btn-nav-ghost">Login</a>
      <a href="<?= SITE_URL ?>/contact.php" class="btn-nav">Free Audit →</a>
    <?php endif; ?>

    <button class="nav-hamburger" id="hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<main>
