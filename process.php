<?php require_once __DIR__ . '/includes/auth.php'; include __DIR__ . '/includes/header.php'; ?>
<section class="sec r" style="padding-bottom:2rem">
  <div class="tag">How We Work</div>
  <h2 class="h2">Our Process. <span class="g">No Surprises.</span></h2>
  <p class="sub-text">From your first email to six months of compounding growth — here's exactly how we operate.</p>
</section>

<div class="process-timeline">
  <?php $steps = [
    ['01','Discovery & Free Audit','Week 1 · Free','We begin by deeply understanding your business — your goals, target audience, competition, and current digital footprint. We run a comprehensive audit of your website, social profiles, ad accounts, and SEO standing, then present findings within 48 hours with actionable insights.',['Brand Questionnaire','Competitor Analysis','Website Audit Report','SEO Health Check','Ad Account Review']],
    ['02','Strategy & Roadmap','Week 1–2','Based on the audit, we build a custom 90-day growth roadmap tailored to your goals and budget. This includes channel selection, content strategy, campaign structures, KPIs, and monthly milestones. You review and approve everything before we touch a single pixel.',['90-Day Growth Roadmap','Channel Strategy','KPI Framework','Budget Allocation Plan','Content Strategy Doc']],
    ['03','Design & Build','Week 2–4','Our in-house designers, developers, and copywriters spring into action. Website mockups go through up to 3 revision rounds. Ad creatives are developed in batches for A/B testing. Social content is scheduled 2 weeks in advance.',['Website Design Mockups','Ad Creative Batches','Content Calendar','Copy & Messaging','Brand Assets']],
    ['04','Launch & Go Live','Week 4','Launch day is carefully coordinated. Website goes live with full QA testing across all devices. Ad campaigns activate with tracking pixels, conversion goals, and UTM parameters properly configured.',['Website Launch','Campaign Activation','Analytics Setup (GA4)','Pixel Configuration','CRM Integration']],
    ['05','Optimise, Report & Scale','Month 2 onwards · Ongoing','Every week we analyse performance data, pause underperforming elements, and double down on what\'s working. Monthly strategy calls review the full funnel. Quarterly we reassess the roadmap to unlock the next stage of growth.',['Weekly Performance Reports','Monthly Strategy Calls','A/B Test Results','CRO Recommendations','Quarterly Growth Reviews']],
  ];
  foreach ($steps as $i => [$num,$title,$dur,$desc,$delivs]): ?>
  <div class="proc-item r">
    <div class="proc-num-col">
      <div class="proc-circle"><?= $num ?></div>
      <?php if ($i < count($steps)-1): ?><div class="proc-line"></div><?php endif; ?>
    </div>
    <div class="proc-content">
      <div class="proc-header">
        <div class="proc-title"><?= htmlspecialchars($title) ?></div>
        <div class="proc-duration"><?= htmlspecialchars($dur) ?></div>
      </div>
      <p class="proc-desc"><?= htmlspecialchars($desc) ?></p>
      <div class="proc-deliverables">
        <?php foreach ($delivs as $d): ?><span class="deliv"><?= htmlspecialchars($d) ?></span><?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<section class="sec r sec-center" style="padding-top:2rem">
  <p style="color:var(--w60);font-size:.95rem;margin-bottom:1.5rem">Ready to start your growth journey?</p>
  <a href="<?= SITE_URL ?>/contact.php" class="btn-primary">Book Free Strategy Call →</a>
</section>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
