<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/site-data.php';
ensure_site_tables($pdo);
$plans = $pdo->query("SELECT * FROM pricing_plans WHERE status='active' ORDER BY sort_order")->fetchAll();
$addons = $pdo->query("SELECT * FROM add_on_services WHERE status='active' ORDER BY sort_order,name")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="sec r sec-center" style="padding-bottom:1rem">
  <div class="tag">Transparent Pricing</div>
  <h2 class="h2">Plans Built for <span class="g">Every Stage.</span></h2>
  <p class="sub-text" style="margin:0 auto">No hidden fees. No lock-in contracts. Choose a plan or build a custom package.</p>
  <div class="pricing-toggle">
    <span class="toggle-label">Monthly</span>
    <div class="toggle-switch" id="billing-toggle"></div>
    <span class="toggle-label">Annual <span class="save-badge">Save 20%</span></span>
  </div>
</section>

<div class="pricing-wrap">
  <div class="price-cards r">
    <?php foreach ($plans as $plan):
      $feats = json_decode($plan['features'] ?? '[]', true) ?: [];
      $hi = (bool)$plan['highlighted'];
    ?>
    <div class="p-card<?= $hi?' featured':'' ?>">
      <?php if ($hi): ?><div class="p-glow"></div><div class="p-popular">Most Popular</div><?php endif; ?>
      <div class="p-tier"><?= htmlspecialchars($plan['title']) ?></div>
      <div class="p-price">
        <sup>₹</sup>
        <span class="price-val"
          data-monthly="<?= number_format($plan['price_monthly']) ?>"
          data-annual="<?= number_format($plan['price_annual']) ?>">
          <?= number_format($plan['price_monthly']) ?>
        </span>
      </div>
      <div class="p-mo">/ month · <?= $hi ? 'No contract' : ($plan['title']==='Scale'?'Custom scope':'No contract') ?></div>
      <p class="p-desc"><?= htmlspecialchars($plan['description']) ?></p>
      <ul class="p-feats">
        <?php foreach ($feats as $f): ?>
        <li><span class="check">✓</span><?= htmlspecialchars($f) ?></li>
        <?php endforeach; ?>
      </ul>
      <a href="<?= SITE_URL ?>/contact.php" class="p-btn <?= $hi?'p-btn-filled':'p-btn-outline' ?>">
        <?= $hi ? 'Start Growing' : ($plan['title']==='Scale' ? "Let's Talk" : 'Get Started') ?>
      </a>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Add-ons -->
  <div class="addons r">
    <div class="tag">Add-On Services</div>
    <h2 class="h2" style="font-size:1.8rem">Build Your <span class="g">Custom Stack.</span></h2>
    <p class="sub-text" style="font-size:.9rem">Add any service to your existing plan at transparent fixed rates.</p>
    <div class="addons-grid" style="margin-top:1.5rem">
      <?php foreach ($addons as $addon): ?>
      <div class="addon-card">
        <div><div class="addon-name"><?= htmlspecialchars($addon['name']) ?></div><div class="addon-desc"><?= htmlspecialchars($addon['description'] ?? '') ?></div></div>
        <div class="addon-price"><?= htmlspecialchars($addon['price'] ?? '') ?><span style="font-size:.7rem;font-weight:400;color:var(--w30)"><?= htmlspecialchars($addon['billing_unit'] ?? '') ?></span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
