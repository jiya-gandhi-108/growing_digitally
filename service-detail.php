<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/site-data.php';
ensure_site_tables($pdo);

$service_slug = $service_slug ?? '';
$stmt = $pdo->prepare("SELECT * FROM services WHERE slug=? AND status='active' LIMIT 1");
$stmt->execute([$service_slug]);
$service = $stmt->fetch();

if (!$service) {
    http_response_code(404);
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="sec r sec-center">
      <div class="tag">Service Not Found</div>
      <h2 class="h2">This service page is not available.</h2>
      <p class="sub-text" style="margin:0 auto 2rem">The service may have been removed or set inactive from the dashboard.</p>
      <a href="<?= SITE_URL ?>/services.php" class="btn-primary">Back to Services</a>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$features = json_decode($service['features'] ?? '[]', true) ?: [];
include __DIR__ . '/includes/header.php';
?>
<section class="sec r service-detail-hero">
  <a href="<?= SITE_URL ?>/services.php" class="service-back-link">Back to Services</a>
  <div class="tag">Service</div>
  <div class="service-detail-grid">
    <div>
      <div class="svc-icon"><?= htmlspecialchars($service['icon'] ?? '') ?></div>
      <h1 class="h2"><?= htmlspecialchars($service['title']) ?></h1>
      <p class="sub-text"><?= htmlspecialchars($service['description'] ?? '') ?></p>
      <a href="<?= SITE_URL ?>/contact.php" class="btn-primary">Request Free Audit</a>
    </div>
    <?php if ($features): ?>
    <div class="detail-panel">
      <h3>What's included</h3>
      <ul class="svc-feats">
        <?php foreach ($features as $feature): ?>
        <li><?= htmlspecialchars($feature) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
