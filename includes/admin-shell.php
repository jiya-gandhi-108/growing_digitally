<?php
require_once __DIR__ . '/admin-ui.php';
require_once __DIR__ . '/site-data.php';

function admin_counts(PDO $pdo): array {
    try { ensure_site_tables($pdo); } catch (Throwable $e) {}
    try {
        require_once __DIR__ . '/chatbot-store.php';
        ensure_chatbot_tables($pdo);
    } catch (Throwable $e) {}
    $count = function(string $section, string $table) use ($pdo): int {
        try { return admin_new_count($pdo, $section, $table); } catch (Throwable $e) { return 0; }
    };
    return [
        'leads' => $count('leads', 'contact_leads'),
        'visitors' => $count('visitors', 'chatbot_sessions'),
        'chatbot' => $count('chatbot', 'chatbot_context'),
        'banners' => $count('banners', 'banners'),
        'projects' => $count('projects', 'managed_projects'),
        'addons' => $count('addons', 'add_on_services'),
    ];
}

function admin_topbar(PDO $pdo, string $role, string $initials) {
    $counts = admin_counts($pdo);
    ?>
    <div class="topbar">
      <div class="tb-logo"><span class="logo-dot"></span>GrowingDigitally <span style="font-size:.65rem;color:var(--w3);margin-left:4px"><?= htmlspecialchars(ucfirst($role)) ?></span></div>
      <div class="tb-right">
        <button class="admin-menu-toggle" type="button" onclick="toggleAdminMenu()" aria-label="Menu"><span></span><span></span><span></span></button>
        <span class="tb-badge">Dashboard Live</span>
        <div class="tb-notify" title="<?= (int)$counts['leads'] ?> new leads"><?= admin_icon('bell') ?><?php if ($counts['leads']>0): ?><div class="tb-notify-dot"></div><?php endif; ?></div>
        <div class="tb-avatar"><?= htmlspecialchars($initials) ?></div>
        <a href="<?= SITE_URL ?>/index.php" class="site-link-btn"><?= admin_icon('site') ?> View Live Site</a>
        <a href="<?= SITE_URL ?>/admin/logout.php" class="logout-btn">Logout</a>
      </div>
    </div>
    <?php
}

function admin_sidebar(PDO $pdo, string $active = 'dashboard', string $role = '') {
    $c = admin_counts($pdo);
    $item = function(string $key, string $href, string $icon, string $label, int $count = 0) use ($active) {
        $class = 'nav-item' . ($active === $key ? ' active' : '');
        $section = ' data-section="' . htmlspecialchars($key) . '"';
        echo '<a href="' . htmlspecialchars($href) . '" class="' . $class . '"' . $section . '>' . admin_icon($icon) . htmlspecialchars($label) . admin_badge($count) . '</a>';
    };
    ?>
    <div class="sidebar">
      <div class="nav-section">Overview</div>
      <?php $item('dashboard', SITE_URL . '/admin/index.php', 'dashboard', 'Dashboard'); ?>
      <?php $item('analytics', SITE_URL . '/admin/index.php#analytics', 'dashboard', 'Analytics'); ?>
      <div class="nav-section">Content</div>
      <?php $item('leads', SITE_URL . '/admin/index.php#leads', 'leads', 'Client Leads', $c['leads']); ?>
      <?php $item('projects', SITE_URL . '/admin/index.php#projects', 'folder', 'Projects', $c['projects']); ?>
      <?php $item('visitors', SITE_URL . '/admin/visitors-chats.php', 'visitors', 'Visitors Chats', $c['visitors']); ?>
      <?php $item('chatbot', SITE_URL . '/admin/chatbot.php', 'chat', 'Chatbot', $c['chatbot']); ?>
      <?php $item('banners', SITE_URL . '/admin/index.php#banners', 'banners', 'Banners', $c['banners']); ?>
      <?php $item('content', SITE_URL . '/admin/index.php#content', 'content', 'Content Editor'); ?>
      <?php $item('services', SITE_URL . '/admin/index.php#services', 'services', 'Services'); ?>
      <?php $item('addons', SITE_URL . '/admin/index.php#addons', 'pricing', 'Add-On Services', $c['addons']); ?>
      <?php $item('pricing', SITE_URL . '/admin/index.php#pricing', 'pricing', 'Pricing Plans'); ?>
      <?php $item('testimonials', SITE_URL . '/admin/index.php#testimonials', 'testimonials', 'Testimonials'); ?>
      <?php $item('blog', SITE_URL . '/admin/index.php#blog', 'blog', 'Blog Posts'); ?>
      <div class="nav-section">Admin</div>
      <?php if ($role === 'admin') $item('users', SITE_URL . '/admin/index.php#users', 'users', 'Users'); ?>
      <?php $item('settings', SITE_URL . '/admin/index.php#settings', 'settings', 'Settings'); ?>
      <div class="nav-section">My Work</div>
      <?php $item('profile', SITE_URL . '/admin/my-profile.php', 'profile', 'My Profile & Works'); ?>
      <?php $item('team', SITE_URL . '/admin/view-all-profiles.php', 'users', 'Team Profiles'); ?>
    </div>
    <?php
}

function admin_shell_script() {
    ?>
    <script>
    function toggleAdminMenu(){document.body.classList.toggle('admin-menu-open')}
    </script>
    <?php
}
