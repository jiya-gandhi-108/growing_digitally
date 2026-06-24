<?php
require_once __DIR__ . '/includes/auth.php';
$contact_email = get_setting($pdo, 'contact_email', 'hello@growingdigitally.in');
$contact_phone = get_setting($pdo, 'contact_phone', '+91 99999 99999');
$contact_addr  = get_setting($pdo, 'contact_address', 'New Delhi, India');

// WhatsApp number (digits only, with country code, no +)
define('WA_NUMBER', '919213729985'); // ← CHANGE THIS to your WhatsApp number

include __DIR__ . '/includes/header.php';
?>
<section class="sec r" style="padding-bottom:1rem">
  <div class="tag">Get In Touch</div>
  <h2 class="h2">Let's Build Something <span class="g">Great Together.</span></h2>
  <p class="sub-text">Fill out the form and we'll come back with a free audit and strategy proposal within 24 hours.</p>
</section>

<div class="contact-wrap r">
  <div class="contact-info">
    <?php $infos=[['✉️','Email',$contact_email],['📞','Phone / WhatsApp',$contact_phone],['📍','Location',$contact_addr.' · Remote Globally'],['⏱️','Response Time','Within 24 hours, guaranteed'],['🕐','Office Hours','Mon–Sat · 9AM to 7PM IST']];
    foreach ($infos as [$icon,$label,$val]): ?>
    <div class="info-item">
      <div class="info-icon-box"><?= $icon ?></div>
      <div><div class="info-label"><?= htmlspecialchars($label) ?></div><div class="info-val"><?= htmlspecialchars($val) ?></div></div>
    </div>
    <?php endforeach; ?>

    <div style="margin-top:2.5rem;background:var(--w04);border:1px solid var(--border);border-radius:16px;padding:1.5rem">
      <div style="font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--w30);margin-bottom:1.2rem">Why Clients Choose Us</div>
      <?php foreach ([['Free initial audit','var(--green)','Always'],['Lock-in contracts','var(--rose)','Never'],['Hidden fees','var(--rose)','Never'],['Dedicated manager','var(--green)','Every plan']] as [$lbl,$col,$val]): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:.85rem;margin-bottom:.75rem">
        <span style="color:var(--w60)"><?= htmlspecialchars($lbl) ?></span>
        <span style="color:<?= $col ?>;font-weight:700"><?= htmlspecialchars($val) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="contact-form">
    <div class="form-title">Send Us a Message</div>
    <div class="form-sub">Tell us about your business and goals — the more detail, the better we can help.</div>
    <form id="contact-form" novalidate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group"><label class="form-label">First Name</label><input class="form-input" type="text" name="first_name" id="cf_first" placeholder="Rahul" required></div>
        <div class="form-group"><label class="form-label">Last Name</label><input class="form-input" type="text" name="last_name" id="cf_last" placeholder="Sharma"></div>
        <div class="form-group"><label class="form-label">Email Address</label><input class="form-input" type="email" name="email" id="cf_email" placeholder="rahul@company.com" required></div>
        <div class="form-group"><label class="form-label">Phone / WhatsApp</label><input class="form-input" type="tel" name="phone" id="cf_phone" placeholder="+91 98765 43210"></div>
      </div>
      <div style="margin-top:1rem;display:flex;flex-direction:column;gap:1rem">
        <div class="form-group"><label class="form-label">Company / Brand Name</label><input class="form-input" type="text" name="company" id="cf_company" placeholder="Your company name"></div>
        <div class="form-group"><label class="form-label">Service You're Interested In</label>
          <select class="form-select" name="service" id="cf_service">
            <option value="">Select a service...</option>
            <?php foreach (['Website Design & Development','Social Media Marketing','Paid Advertising (Google/Meta)','SEO & Content Marketing','E-Commerce Solutions','Brand Strategy & Identity','Full-Service Growth Package','Not Sure — Need Consultation'] as $opt): ?>
            <option><?= htmlspecialchars($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Monthly Budget Range</label>
          <select class="form-select" name="budget" id="cf_budget">
            <option value="">Select budget...</option>
            <?php foreach (['Under ₹10,000','₹10,000 – ₹25,000','₹25,000 – ₹50,000','₹50,000 – ₹1,00,000','₹1,00,000+'] as $opt): ?>
            <option><?= htmlspecialchars($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Tell Us About Your Goals</label>
          <textarea class="form-textarea" name="message" id="cf_message" placeholder="What are you trying to achieve? Any specific challenges? Where are you currently in your digital journey?"></textarea>
        </div>
      </div>
      <button type="submit" class="form-submit" id="formBtn">Send Message on WhatsApp 💬</button>
      <p class="form-msg" id="form-msg"></p>
      <p style="font-size:.75rem;color:var(--w30);margin-top:.75rem;text-align:center">You'll be redirected to WhatsApp with your details pre-filled. We respond within 24 hours.</p>
    </form>
  </div>
</div>

<!-- FAQ -->
<div class="faq-sec r">
  <div class="tag">FAQ</div>
  <h2 class="h2" style="margin-bottom:2rem">Common <span class="g">Questions.</span></h2>
  <?php $faqs=[['How long before I see results?','Paid ads typically show results within 1–2 weeks. SEO takes 3–6 months to show significant organic growth. Social media engagement improves within the first month. We set realistic expectations upfront and provide weekly reports so you always know where you stand.'],['Do you require a long-term contract?','No lock-in contracts — ever. We work on a monthly rolling basis because we believe results should keep you with us, not contracts.'],['What makes you different from other agencies?','Three things: First, we do everything in-house — no outsourcing to freelancers. Second, we\'re obsessively transparent with weekly reports and dedicated managers. Third, we tie our strategy directly to your revenue goals, not just traffic or impressions.'],['Do you work with small businesses and startups?','Absolutely. Some of our best growth stories are startups that came to us with a minimal budget and grew into established brands. Our Starter plan is specifically designed for businesses that are just beginning their digital journey.'],['What\'s included in the free audit?','Our free audit covers: website performance & UX analysis, SEO health check, competitor comparison, social media profile review, and if applicable, a review of your current ad account setup. We deliver a written report with specific action items — no fluff, no sales pitch hidden inside.']];
  foreach ($faqs as $i => [$q,$a]): ?>
  <div class="faq-item" style="<?= $i===count($faqs)-1?'border-bottom:none':'' ?>">
    <div class="faq-q"><?= htmlspecialchars($q) ?><span class="faq-icon">+</span></div>
    <div class="faq-a"><?= htmlspecialchars($a) ?></div>
  </div>
  <?php endforeach; ?>
</div>
<div style="height:4rem"></div>

<script>
const SITE_URL = '<?= SITE_URL ?>';
const WA_NUMBER = '<?= WA_NUMBER ?>';

document.getElementById('contact-form').addEventListener('submit', async function(e) {
  e.preventDefault();

  const first   = document.getElementById('cf_first').value.trim();
  const last    = document.getElementById('cf_last').value.trim();
  const email   = document.getElementById('cf_email').value.trim();
  const phone   = document.getElementById('cf_phone').value.trim();
  const company = document.getElementById('cf_company').value.trim();
  const service = document.getElementById('cf_service').value;
  const budget  = document.getElementById('cf_budget').value;
  const message = document.getElementById('cf_message').value.trim();
  const btn     = document.getElementById('formBtn');
  const msgEl   = document.getElementById('form-msg');

  if (!first) { msgEl.textContent = 'Please enter your first name.'; msgEl.style.color='#fca5a5'; return; }
  if (!email) { msgEl.textContent = 'Please enter a valid email.'; msgEl.style.color='#fca5a5'; return; }

  // Save to DB via AJAX first
  btn.textContent = 'Saving & Opening WhatsApp…';
  btn.disabled = true;

  try {
    const fd = new FormData(this);
    await fetch(SITE_URL + '/ajax/contact-form.php', { method: 'POST', body: fd });
  } catch(err) { /* non-blocking */ }

  // Build WhatsApp message
  const lines = [
    '👋 *New Enquiry from Website*',
    '',
    `*Name:* ${first} ${last}`,
    email    ? `*Email:* ${email}`   : '',
    phone    ? `*Phone:* ${phone}`   : '',
    company  ? `*Company:* ${company}` : '',
    service  ? `*Service:* ${service}` : '',
    budget   ? `*Budget:* ${budget}`   : '',
    message  ? `\n*Message:*\n${message}` : '',
  ].filter(Boolean).join('\n');

  const waUrl = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(lines)}`;
  window.open(waUrl, '_blank');

  btn.textContent = '✓ Opening WhatsApp…';
  btn.style.background = 'linear-gradient(135deg,#16a34a,#15803d)';
  this.reset();
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
