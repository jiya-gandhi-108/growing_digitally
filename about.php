<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/site-data.php';
ensure_site_tables($pdo);
$team_profiles = $pdo->query("SELECT id,name,email,role,profile_label,profile_bio,profile_skills FROM users WHERE status='active' AND role IN ('admin','team') ORDER BY role='admin' DESC, name")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="about-hero r">
  <div>
    <div class="tag">About Us</div>
    <h2 class="h2">We're Not Just an Agency. We're Your <span class="g">Growth Team.</span></h2>
    <p class="sub-text" style="margin-top:1rem">Founded in Delhi, Growing Digitally was built on a simple belief: every business deserves world-class digital marketing, not just big brands with big budgets. We bring enterprise-level strategy to ambitious businesses of every size.</p>
    <div style="display:flex;gap:1.5rem;margin-top:2rem;flex-wrap:wrap">
      <a href="<?= SITE_URL ?>/contact.php" class="btn-primary">Work With Us</a>
      <a href="<?= SITE_URL ?>/process.php" class="btn-ghost">Our Process</a>
    </div>
  </div>
  <div class="about-visual">
    <div class="about-card">
      <div style="font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--w30);margin-bottom:1.5rem">Our Mission</div>
      <p style="font-size:1rem;color:var(--w90);line-height:1.75;font-style:italic">"To help every ambitious Indian brand grow digitally — with strategy that's honest, creative that's bold, and results that are measurable."</p>
      <div style="margin-top:2rem;display:flex;gap:2rem">
        <div><div style="font-family:'Cabinet Grotesk',sans-serif;font-size:2rem;font-weight:900;color:var(--violet-l)">2019</div><div style="font-size:.75rem;color:var(--w30)">Founded</div></div>
        <div><div style="font-family:'Cabinet Grotesk',sans-serif;font-size:2rem;font-weight:900;color:var(--cyan)">25+</div><div style="font-size:.75rem;color:var(--w30)">Team Members</div></div>
        <div><div style="font-family:'Cabinet Grotesk',sans-serif;font-size:2rem;font-weight:900;color:var(--green)">12</div><div style="font-size:.75rem;color:var(--w30)">Industries</div></div>
      </div>
    </div>
  </div>
</section>

<div class="values-grid">
  <?php $vals = [['🎯','Results First','Every decision is driven by data and tied to your business outcomes. We don\'t chase vanity metrics.'],['🔍','Radical Transparency','Weekly reports, no jargon, no hidden fees. You always know exactly where your money is going.'],['⚡','Agile Execution','Fast without being reckless. We move quickly, test constantly, and iterate based on real data.'],['🤝','Partnership Mindset','We treat your business like our own. Your wins are our wins — that\'s not a tagline, it\'s how we operate.']];
  foreach ($vals as $i => [$icon,$name,$desc]): ?>
  <div class="val-card r<?= $i>0?" d$i":"" ?>">
    <span class="val-icon"><?= $icon ?></span>
    <div class="val-name"><?= htmlspecialchars($name) ?></div>
    <p class="val-desc"><?= htmlspecialchars($desc) ?></p>
  </div>
  <?php endforeach; if (!$team): ?>
  <div class="bento-card" style="grid-column:1/-1;padding:1.5rem">
    <div class="team-name">No team profiles are published yet.</div>
    <p class="team-bio">Add active admin or team users from the dashboard to show them here.</p>
  </div>
  <?php endif; ?>
</div>

<div style="padding:4rem 3rem 0;max-width:1300px;margin:0 auto">
  <div class="tag r">Our Team</div>
  <h2 class="h2 r">The People Behind <span class="g">Your Growth.</span></h2>
</div>
<div class="team-grid">
  <?php $team = [['AK','rgba(124,58,237,.2)','var(--violet-l)','Founder & CEO','Aditya Kumar','8+ years in digital marketing. Former Head of Growth at a Y-Combinator startup. Obsessed with performance and results.'],['SR','rgba(6,182,212,.2)','var(--cyan)','Head of Design','Shruti Rao','Ex-Zomato senior designer. Award-winning UI/UX designer with a portfolio spanning 80+ brands across India and Southeast Asia.'],['MV','rgba(34,197,94,.2)','var(--green)','Performance Marketing Lead','Manish Verma','Google & Meta certified expert. Has managed ₹5Cr+ in ad spend with consistent 3–5× ROAS across e-commerce, real estate, and SaaS.'],['NK','rgba(245,158,11,.2)','var(--amber)','Head of Content & SEO','Neha Khanna','Content strategist and SEO expert with 200+ articles ranking #1 on Google. Previously led content at a leading Indian fintech.']];
  $team = [];
  $palette = [['rgba(124,58,237,.2)','var(--violet-l)'],['rgba(6,182,212,.2)','var(--cyan)'],['rgba(34,197,94,.2)','var(--green)'],['rgba(245,158,11,.2)','var(--amber)']];
  foreach ($team_profiles as $idx => $member) {
    $parts = preg_split('/\s+/', trim($member['name']));
    $initials = strtoupper(substr($parts[0] ?? 'T', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'M'), 0, 1));
    [$bg,$col] = $palette[$idx % count($palette)];
    $bio = trim((string)($member['profile_bio'] ?? ''));
    $skills = trim((string)($member['profile_skills'] ?? ''));
    $team[] = [$initials,$bg,$col,$member['profile_label'] ?: ucfirst($member['role']),$member['name'],trim($bio . ($skills ? "\n" . $skills : ''))];
  }
  foreach ($team as $i => [$init,$bg,$col,$role,$name,$bio]): ?>
  <div class="team-card r<?= $i>0?" d".min($i,3):"" ?>">
    <div class="team-av" style="background:<?= $bg ?>;color:<?= $col ?>"><?= $init ?></div>
    <div>
      <div class="team-role"><?= htmlspecialchars($role) ?></div>
      <div class="team-name"><?= htmlspecialchars($name) ?></div>
      <p class="team-bio"><?= htmlspecialchars($bio) ?></p>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<section class="sec r">
  <div class="tag">Certifications & Partners</div>
  <h2 class="h2"><span class="g">Verified</span> Expertise.</h2>
  <div style="display:flex;flex-wrap:wrap;gap:1rem;margin-top:2rem">
    <?php foreach ([['🏆','Google Partner','Certified Agency'],['📘','Meta Business Partner','Official Partner'],['⭐','Clutch Top Agency','2024 Award'],['🛒','Shopify Partner','Official Expert']] as [$icon,$title,$sub]): ?>
    <div class="bento-card" style="flex:1;min-width:200px;text-align:center;padding:1.5rem">
      <div style="font-size:2rem;margin-bottom:8px"><?= $icon ?></div>
      <div style="font-weight:700;font-size:.9rem"><?= htmlspecialchars($title) ?></div>
      <div style="font-size:.75rem;color:var(--w30)"><?= htmlspecialchars($sub) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
