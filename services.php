<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/site-data.php';
ensure_site_tables($pdo);
$services = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY sort_order")->fetchAll();
$addons = $pdo->query("SELECT * FROM add_on_services WHERE status='active' ORDER BY sort_order,name")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div style="background:var(--bg);background-image:radial-gradient(ellipse 50% 40% at 90% 20%,rgba(6,182,212,.12) 0%,transparent 60%)">
  <section class="sec r sec-center">
    <div class="tag">What We Offer</div>
    <h2 class="h2">Six Services. One Growth <span class="g">System.</span></h2>
    <p class="sub-text" style="margin:0 auto">Everything executed in-house by specialists who live and breathe digital growth.</p>
  </section>

  <div class="services-grid" style="max-width:1300px;margin:-1rem auto 0">
    <?php foreach ($services as $s):
      $feats = json_decode($s['features'] ?? '[]', true) ?: [];
    ?>
    <a class="svc-card r svc-link-card" href="<?= SITE_URL ?>/service-<?= htmlspecialchars($s['slug'] ?: make_slug($s['title'])) ?>.php">
      <div class="svc-icon"><?= htmlspecialchars($s['icon']) ?></div>
      <div class="svc-title"><?= htmlspecialchars($s['title']) ?></div>
      <div class="svc-desc"><?= htmlspecialchars($s['description']) ?></div>
      <?php if ($feats): ?>
      <ul class="svc-feats">
        <?php foreach ($feats as $f): ?>
        <li><?= htmlspecialchars($f) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>

  <?php if ($addons): ?>
  <section class="sec r">
    <div class="tag">Add-On Services</div>
    <h2 class="h2">Extra Support You Can <span class="g">Add Anytime.</span></h2>
    <p class="sub-text">These services are also available as add-ons. Pricing is managed on the pricing page and dashboard.</p>
    <div class="addons-grid" style="margin-top:1.5rem">
      <?php foreach ($addons as $addon): ?>
      <div class="addon-card">
        <div>
          <div class="addon-name"><?= htmlspecialchars($addon['name']) ?></div>
          <div class="addon-desc"><?= htmlspecialchars($addon['description'] ?? '') ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Industries -->
  <section class="sec r">
    <div class="tag">Industries We Serve</div>
    <h2 class="h2">We've Grown Brands <span class="g">Across Every Sector.</span></h2>
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:2rem">
      <?php $industries = ['🏠 Real Estate','👗 Fashion & Lifestyle','🍕 Food & Restaurant','💊 Healthcare & Wellness','🎓 Education & Ed-Tech','💻 Technology & SaaS','🏋️ Fitness & Gym','✈️ Travel & Hospitality','⚖️ Legal & Finance','🛒 E-Commerce & D2C','🏗️ Construction & Interior','💄 Beauty & Salon'];
      foreach ($industries as $i): ?>
        <span class="stag" style="font-size:.85rem;padding:8px 18px;border-radius:10px"><?= htmlspecialchars($i) ?></span>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="sec r sec-center">
    <h2 class="h2">Ready for a <span class="g">Free Audit?</span></h2>
    <p class="sub-text" style="margin:0 auto 2rem">We'll review your current digital presence and send you an actionable report — free, within 24 hours.</p>
    <a href="<?= SITE_URL ?>/contact.php" class="btn-primary">Request Free Audit →</a>
  </section>
</div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
