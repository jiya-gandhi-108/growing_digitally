<?php
// ── includes/footer.php ──
$footer_about = get_setting($pdo, 'footer_about', 'A full-service digital marketing agency helping Indian brands grow smarter and faster.');
$s_linkedin   = get_setting($pdo, 'social_linkedin', '#');
$s_facebook   = get_setting($pdo, 'social_facebook', '#');
$s_instagram  = get_setting($pdo, 'social_instagram', '#');
$s_youtube    = get_setting($pdo, 'social_youtube',   '#');
$contact_email= get_setting($pdo, 'contact_email',   'hello@growingdigitally.in');
$contact_phone= get_setting($pdo, 'contact_phone',   '+91 99999 99999');
$site_name    = get_setting($pdo, 'site_name',        'Growing Digitally');
$whatsapp_phone = preg_replace('/\D+/', '', $contact_phone);
if ($whatsapp_phone && strlen($whatsapp_phone) === 10) $whatsapp_phone = '91' . $whatsapp_phone;
if (!$whatsapp_phone) $whatsapp_phone = '919999999999';
function footer_social_icon(string $name): string {
    $icons = [
        'linkedin' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.94 8.86H3.7V20h3.24V8.86ZM5.32 4a1.88 1.88 0 1 0 0 3.76A1.88 1.88 0 0 0 5.32 4ZM20.3 13.6c0-3-1.6-4.98-4.25-4.98-1.57 0-2.55.86-2.96 1.68h-.05V8.86H9.93V20h3.24v-5.5c0-1.45.27-2.86 2.07-2.86 1.78 0 1.8 1.66 1.8 2.95V20h3.25v-6.4Z"/></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.1 8.6V6.9c0-.8.18-1.2 1.3-1.2h1.74V2.8h-2.78c-3.34 0-4.52 1.6-4.52 4.36V8.6H7.76v3.05h2.08V21h4.26v-9.35h2.82l.38-3.05h-3.2Z"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.6 2.8h8.8A4.8 4.8 0 0 1 21.2 7.6v8.8a4.8 4.8 0 0 1-4.8 4.8H7.6a4.8 4.8 0 0 1-4.8-4.8V7.6A4.8 4.8 0 0 1 7.6 2.8Zm0 2A2.8 2.8 0 0 0 4.8 7.6v8.8a2.8 2.8 0 0 0 2.8 2.8h8.8a2.8 2.8 0 0 0 2.8-2.8V7.6a2.8 2.8 0 0 0-2.8-2.8H7.6Zm4.4 3.3a3.9 3.9 0 1 1 0 7.8 3.9 3.9 0 0 1 0-7.8Zm0 2a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8Zm4.14-2.8a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1Z"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.58 7.2a2.74 2.74 0 0 0-1.93-1.94C17.94 4.8 12 4.8 12 4.8s-5.94 0-7.65.46A2.74 2.74 0 0 0 2.42 7.2 28.6 28.6 0 0 0 2 12a28.6 28.6 0 0 0 .42 4.8 2.74 2.74 0 0 0 1.93 1.94c1.71.46 7.65.46 7.65.46s5.94 0 7.65-.46a2.74 2.74 0 0 0 1.93-1.94A28.6 28.6 0 0 0 22 12a28.6 28.6 0 0 0-.42-4.8ZM10 15.25v-6.5L15.2 12 10 15.25Z"/></svg>',
    ];
    return $icons[$name] ?? '';
}
?>
</main>

<footer id="main-footer">
  <div class="footer-inner">
    <div class="footer-grid">
      <div>
        <a class="logo footer-brand" href="<?= SITE_URL ?>/index.php">
          <span class="logo-dot"></span><?= htmlspecialchars($site_name) ?>
        </a>
        <p class="footer-about"><?= htmlspecialchars($footer_about) ?></p>
        <div class="footer-socials">
          <a href="<?= htmlspecialchars($s_linkedin) ?>" class="fsoc" target="_blank" rel="noopener" aria-label="LinkedIn"><?= footer_social_icon('linkedin') ?></a>
          <a href="<?= htmlspecialchars($s_facebook) ?>" class="fsoc" target="_blank" rel="noopener" aria-label="Facebook"><?= footer_social_icon('facebook') ?></a>
          <a href="<?= htmlspecialchars($s_instagram) ?>" class="fsoc" target="_blank" rel="noopener" aria-label="Instagram"><?= footer_social_icon('instagram') ?></a>
          <a href="<?= htmlspecialchars($s_youtube) ?>"  class="fsoc" target="_blank" rel="noopener" aria-label="YouTube"><?= footer_social_icon('youtube') ?></a>
        </div>
      </div>
      <div class="footer-col">
        <h5>Services</h5>
        <ul>
          <li><a href="<?= SITE_URL ?>/services.php">Web Design &amp; Dev</a></li>
          <li><a href="<?= SITE_URL ?>/services.php">Social Media</a></li>
          <li><a href="<?= SITE_URL ?>/services.php">Paid Advertising</a></li>
          <li><a href="<?= SITE_URL ?>/services.php">SEO &amp; Content</a></li>
          <li><a href="<?= SITE_URL ?>/services.php">E-Commerce</a></li>
          <li><a href="<?= SITE_URL ?>/services.php">Branding</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Company</h5>
        <ul>
          <li><a href="<?= SITE_URL ?>/about.php">About Us</a></li>
          <li><a href="<?= SITE_URL ?>/process.php">Our Process</a></li>
          <li><a href="<?= SITE_URL ?>/pricing.php">Pricing</a></li>
          <li><a href="<?= SITE_URL ?>/contact.php">Contact</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Contact</h5>
        <ul>
          <li><a href="mailto:<?= htmlspecialchars($contact_email) ?>"><?= htmlspecialchars($contact_email) ?></a></li>
          <li><a href="tel:<?= preg_replace('/\s+/','',$contact_phone) ?>"><?= htmlspecialchars($contact_phone) ?></a></li>
          <li><a href="<?= SITE_URL ?>/contact.php">WhatsApp Us</a></li>
          <li><a href="<?= SITE_URL ?>/contact.php">Book Free Call</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© <?= date('Y') ?> <?= htmlspecialchars($site_name) ?>. All rights reserved. · New Delhi, India</p>
      <p>Privacy Policy · Terms · Sitemap</p>
    </div>
  </div>
</footer>

<div class="chatbot-widget" id="chatbot-widget" data-csrf="<?= htmlspecialchars(csrf_token()) ?>">
  <a class="whatsapp-float" href="https://wa.me/<?= htmlspecialchars($whatsapp_phone) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path d="M12.04 2.25A9.62 9.62 0 0 0 3.7 16.68L2.5 21.75l5.2-1.17a9.63 9.63 0 1 0 4.34-18.33Zm0 1.92a7.7 7.7 0 0 1 6.56 11.75 7.7 7.7 0 0 1-9.93 2.82l-.38-.2-3.18.72.73-3.08-.23-.4a7.7 7.7 0 0 1 6.43-11.61Zm-3.22 3.9c-.16 0-.42.05-.64.3-.22.25-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.66 2.65 4.1 3.6 2.03.8 2.45.64 2.89.6.44-.04 1.42-.58 1.62-1.14.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28-.24-.12-1.42-.7-1.64-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.42-1.34-1.66-.14-.24-.02-.37.1-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.2-.46-.39-.4-.54-.41h-.46Z"/>
    </svg>
  </a>
  <button class="chatbot-toggle" id="chatbot-toggle" type="button" aria-label="Open chat" aria-expanded="false">
    <span class="chatbot-toggle-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8Z"></path>
      </svg>
    </span>
    <span class="chatbot-toggle-close" aria-hidden="true">&times;</span>
    <span class="chatbot-toggle-pulse"></span>
  </button>

  <section class="chatbot-panel" id="chatbot-panel" aria-label="Website chat assistant">
    <div class="chatbot-head">
      <div>
        <p class="chatbot-eyebrow">Growing Digitally</p>
        <h3>How can we help?</h3>
      </div>
      <button class="chatbot-close" id="chatbot-close" type="button" aria-label="Close chat">&times;</button>
    </div>
    <div class="chatbot-messages" id="chatbot-messages" aria-live="polite">
      <div class="chatbot-msg bot">
        Hi! I can help with services, pricing, timelines, or booking a free audit. What are you looking to grow?
      </div>
    </div>
    <form class="chatbot-form" id="chatbot-form">
      <textarea id="chatbot-input" name="message" rows="2" maxlength="800" placeholder="Type your message..." required></textarea>
      <button type="submit" aria-label="Send message">Send</button>
    </form>
    <p class="chatbot-note">For urgent queries, use the contact page or WhatsApp link.</p>
  </section>
</div>

<script>window.SITE_URL = <?= json_encode(rtrim(SITE_URL, '/')) ?>;</script>
<script src="<?= rtrim(SITE_URL, '/') ?>/assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
