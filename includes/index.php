<?php
require_once __DIR__ . '/includes/auth.php';

// Load dynamic settings
$hero_h1      = get_setting($pdo, 'hero_headline', 'Grow Faster. <span class="grad">Smarter.</span> Digitally.');
$hero_sub     = get_setting($pdo, 'hero_subtext', 'We are a full-service digital growth agency helping Indian brands scale.');
$hero_cta1    = get_setting($pdo, 'hero_cta_primary', 'Book Free Strategy Call →');
$hero_cta2    = get_setting($pdo, 'hero_cta_secondary', 'See How We Work');

// Services (limit 6)
$services = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY sort_order LIMIT 6")->fetchAll();

// Testimonials
$testimonials = $pdo->query("SELECT * FROM testimonials WHERE status='active' ORDER BY sort_order LIMIT 3")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ── FREE AUDIT POPUP ── -->
<div id="auditOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(6px)">
  <div style="background:var(--bg2);border:1px solid rgba(124,58,237,.4);border-radius:24px;padding:3rem;max-width:500px;width:90%;position:relative;box-shadow:0 0 60px rgba(124,58,237,.25);animation:popIn .4s cubic-bezier(.22,.68,0,1.2) both">
    <button onclick="closeAuditPopup()" style="position:absolute;top:1rem;right:1.2rem;background:none;border:none;color:var(--w30);font-size:1.4rem;cursor:pointer;line-height:1">&times;</button>
    <div style="font-size:2rem;margin-bottom:.75rem">🎯</div>
    <div style="display:inline-flex;align-items:center;gap:8px;font-size:.7rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:var(--violet-ll);background:rgba(124,58,237,.1);border:1px solid rgba(124,58,237,.2);padding:5px 12px;border-radius:100px;margin-bottom:1rem">Limited Slots Available</div>
    <h2 style="font-family:'Cabinet Grotesk',sans-serif;font-size:1.8rem;font-weight:900;line-height:1.1;margin-bottom:.75rem">Get Your <span style="background:linear-gradient(135deg,#9f6ef5,#06b6d4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text">Free Digital Audit</span></h2>
    <p style="color:var(--w60);font-size:.9rem;line-height:1.7;margin-bottom:1.75rem">Worth <strong style="color:var(--white)">₹15,000</strong> — we'll audit your website, ads & social presence at <strong style="color:var(--white)">zero cost</strong>. No commitment. No credit card. Just real insights.</p>
    <div style="display:flex;flex-direction:column;gap:.75rem">
      <a href="<?= SITE_URL ?>/contact.php" class="btn-primary" style="text-align:center;justify-content:center;font-size:1rem;padding:1rem 2rem">Claim Free Audit Now →</a>
      <button onclick="closeAuditPopup()" style="background:none;border:none;color:var(--w30);font-size:.8rem;cursor:pointer;text-decoration:underline">No thanks, I'll skip for now</button>
    </div>
    <p style="font-size:.72rem;color:var(--w30);margin-top:1rem;text-align:center">⏱ Only <?= rand(3,7) ?> slots left this month</p>
  </div>
</div>
<style>
@keyframes popIn{from{opacity:0;transform:scale(.85) translateY(20px)}to{opacity:1;transform:scale(1) translateY(0)}}
</style>

<div class="hero-bg">
  <div class="hero-wrap">
    <!-- LEFT: Text -->
    <div>
      <div class="hero-badge"><span class="live-dot"></span>Delhi NCR's Fastest-Growing Digital Agency</div>
      <h1 class="hero-h1"><?= $hero_h1 ?></h1>
      <p class="hero-sub"><?= htmlspecialchars($hero_sub) ?></p>
      <div class="hero-btns">
        <a href="<?= SITE_URL ?>/contact.php" class="btn-primary"><?= htmlspecialchars($hero_cta1) ?></a>
        <a href="<?= SITE_URL ?>/process.php" class="btn-ghost"><?= htmlspecialchars($hero_cta2) ?></a>
      </div>
      <div class="hero-trust">
        <div class="trust-avatars">
          <div class="avatar" style="background:rgba(124,58,237,.2);color:var(--violet-l)">RM</div>
          <div class="avatar" style="background:rgba(6,182,212,.2);color:var(--cyan)">DA</div>
          <div class="avatar" style="background:rgba(34,197,94,.2);color:var(--green)">PN</div>
          <div class="avatar" style="background:rgba(245,158,11,.2);color:var(--amber)">SK</div>
        </div>
        <div class="trust-text">
          <strong>150+ brands trust us</strong>
          ★★★★★ 4.9/5 across 80+ reviews
        </div>
      </div>
    </div>

    <!-- RIGHT: Bento Stats -->
    <div class="bento">
      <div class="bento-card tall">
        <div class="bento-label">Avg. ROI Delivered</div>
        <div class="bento-val violet" id="cnt-roi" data-to="4" data-suffix="×">4×</div>
        <div class="bento-sub">Return on ad spend across all clients</div>
        <div class="bento-chart">
          <div class="bar" style="height:45%"></div>
          <div class="bar" style="height:62%"></div>
          <div class="bar" style="height:38%"></div>
          <div class="bar hi" style="height:80%"></div>
          <div class="bar hi" style="height:95%"></div>
          <div class="bar" style="height:55%"></div>
          <div class="bar" style="height:70%"></div>
        </div>
        <div class="glow-ring"></div>
      </div>
      <div class="bento-card">
        <div class="bento-label">Projects Delivered</div>
        <div class="bento-val cyan" id="cnt-proj" data-to="150" data-suffix="+">150+</div>
        <div class="bento-sub">Across 12 industries</div>
      </div>
      <div class="bento-card">
        <div class="bento-label">Client Satisfaction</div>
        <div class="bento-val green" id="cnt-sat" data-to="98" data-suffix="%">98%</div>
        <div class="bento-sub">NPS score tracked monthly</div>
      </div>
      <div class="bento-card wide">
        <div class="bento-icon">🚀</div>
        <div class="bento-title">Full-Stack Growth</div>
        <div class="bento-desc">Web · Social · Ads · SEO · Brand · E-Commerce — all under one roof.</div>
      </div>
    </div>
  </div>
</div>

<!-- ── MARQUEE ── -->
<div class="marquee-sec">
  <div class="mq-track">
    <?php $items = ['Web Design','Social Media','Google Ads','Meta Ads','SEO & Content','E-Commerce','Brand Identity','Video Production','WhatsApp Marketing','Email Automation'];
    $repeated = array_merge($items,$items,$items);
    foreach ($repeated as $item): ?>
      <div class="mq-item"><?= htmlspecialchars($item) ?></div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ── SERVICES PREVIEW ── -->
<section class="sec r">
  <div class="tag">What We Do</div>
  <h2 class="h2">Everything Your Brand Needs to <span class="g">Grow Online.</span></h2>
  <p class="sub-text">Six core service lines, each executed in-house by specialists — no outsourcing, no freelancers.</p>
  <div class="services-grid" style="margin-top:2.5rem">
    <?php foreach ($services as $s): ?>
    <div class="svc-card r">
      <div class="svc-icon"><?= htmlspecialchars($s['icon']) ?></div>
      <div class="svc-title"><?= htmlspecialchars($s['title']) ?></div>
      <div class="svc-desc"><?= htmlspecialchars($s['description']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:2.5rem">
    <a href="<?= SITE_URL ?>/services.php" class="btn-ghost">View All Services →</a>
  </div>
</section>

<!-- ── STATS STRIP ── -->
<div class="stats-strip">
  <div class="stats-inner">
    <div class="r text-center">
      <div class="stat-num counting" data-to="150" data-suffix="+">150+</div>
      <div class="stat-label">Brands Grown</div>
    </div>
    <div class="r d1 text-center">
      <div class="stat-num counting" data-to="4" data-suffix="×">4×</div>
      <div class="stat-label">Average ROI</div>
    </div>
    <div class="r d2 text-center">
      <div class="stat-num counting" data-to="5" data-suffix="" data-prefix="₹">₹5Cr+</div>
      <div class="stat-label">Ad Spend Managed</div>
    </div>
    <div class="r d3 text-center">
      <div class="stat-num counting" data-to="98" data-suffix="%">98%</div>
      <div class="stat-label">Client Satisfaction</div>
    </div>
  </div>
</div>

<!-- ── TESTIMONIALS ── -->
<section class="sec r">
  <div class="tag">Client Wins</div>
  <h2 class="h2">Real Results, <span class="g">Real Clients.</span></h2>
  <div class="testi-grid" style="margin-top:2.5rem">
    <?php foreach ($testimonials as $t): ?>
    <div class="testi-card r">
      <div class="testi-stars"><?= str_repeat('★', (int)$t['rating']) ?></div>
      <p class="testi-text">"<?= htmlspecialchars($t['review']) ?>"</p>
      <div class="testi-author">
        <div class="testi-av" style="background:<?= htmlspecialchars($t['avatar_color']) ?>22;color:<?= htmlspecialchars($t['avatar_color']) ?>">
          <?= htmlspecialchars($t['avatar_initials'] ?? substr($t['client_name'],0,2)) ?>
        </div>
        <div>
          <div class="testi-name"><?= htmlspecialchars($t['client_name']) ?></div>
          <div class="testi-co"><?= htmlspecialchars($t['company']) ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ── CTA SECTION ── -->
<section class="sec r sec-center">
  <div style="background:linear-gradient(135deg,rgba(124,58,237,.12),rgba(6,182,212,.06));border:1px solid rgba(124,58,237,.25);border-radius:32px;padding:5rem 3rem;text-align:center">
    <div class="tag" style="margin:0 auto 1.5rem">Limited Slots Available</div>
    <h2 class="h2">Ready to Start <span class="g">Growing?</span></h2>
    <p class="sub-text" style="margin:0 auto 2.5rem">Book a free 45-min strategy call. We'll audit your current digital presence and show you exactly what's holding you back.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="<?= SITE_URL ?>/contact.php" class="btn-primary" style="font-size:1.05rem;padding:1rem 2.5rem">Book Free Strategy Call →</a>
      <a href="<?= SITE_URL ?>/pricing.php" class="btn-ghost" style="font-size:1.05rem;padding:1rem 2.5rem">View Pricing</a>
    </div>
    <p style="font-size:.8rem;color:var(--w30);margin-top:1.5rem">No commitment · No credit card · 24-hour response guaranteed</p>
  </div>
</section>

<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
