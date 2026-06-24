/* ── assets/js/main.js ── */

// ── HAMBURGER NAV ──
const hamburger = document.getElementById('hamburger');
const navEl = document.getElementById('nav');
if (hamburger) {
  hamburger.addEventListener('click', () => navEl.classList.toggle('open'));
  document.addEventListener('click', (e) => {
    if (!navEl.contains(e.target)) navEl.classList.remove('open');
  });
}

// ── ANNOUNCEMENT BANNER — persist dismiss with localStorage ──
const annBar = document.getElementById('ann-bar');
if (annBar) {
  const bannerId = 'ann_banner_' + (annBar.dataset.id || 'current');
  if (localStorage.getItem(bannerId)) {
    annBar.style.display = 'none';
  }
  const closeBtn = annBar.querySelector('.ann-close');
  if (closeBtn) {
    closeBtn.removeAttribute('onclick');
    closeBtn.addEventListener('click', () => {
      annBar.style.display = 'none';
      localStorage.setItem(bannerId, '1');
    });
  }
}

// ── FREE AUDIT POPUP — show only once ever (localStorage) ──
function closeAuditPopup() {
  const overlay = document.getElementById('auditOverlay');
  if (overlay) {
    overlay.style.display = 'none';
    overlay.classList.remove('show');
    overlay.setAttribute('aria-hidden', 'true');
  }
  localStorage.setItem('auditPopupShown_v2', '1');
}

document.addEventListener('DOMContentLoaded', () => {
  const overlay = document.getElementById('auditOverlay');
  if (overlay) {
    if (!localStorage.getItem('auditPopupShown_v2')) {
      setTimeout(() => {
        overlay.style.display = 'flex';
        overlay.classList.add('show');
        overlay.setAttribute('aria-hidden', 'false');
      }, 1400);
    }
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) closeAuditPopup();
    });
  }
});

// ── SCROLL REVEALS ──
function triggerReveals() {
  const els = document.querySelectorAll('.r:not(.in)');
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('in'); obs.unobserve(e.target); }
    });
  }, { threshold: 0.08 });
  els.forEach(el => obs.observe(el));
}
document.addEventListener('DOMContentLoaded', () => setTimeout(triggerReveals, 100));
window.addEventListener('scroll', triggerReveals, { passive: true });

// ── ANIMATED COUNTERS ──
function animateCounter(el, target, suffix, prefix) {
  const dur = 1800;
  const inc = target / (dur / 16);
  let start = 0;
  const timer = setInterval(() => {
    start += inc;
    if (start >= target) { start = target; clearInterval(timer); }
    const val = Number.isInteger(target) ? Math.round(start) : start.toFixed(1);
    el.textContent = (prefix || '') + Number(val).toLocaleString('en-IN') + (suffix || '');
  }, 16);
}

const stripObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      document.querySelectorAll('.counting').forEach(el => {
        animateCounter(el, parseFloat(el.dataset.to), el.dataset.suffix || '', el.dataset.prefix || '');
      });
      stripObs.disconnect();
    }
  });
}, { threshold: 0.4 });
const strip = document.querySelector('.stats-strip');
if (strip) stripObs.observe(strip);

setTimeout(() => {
  ['cnt-roi','cnt-proj','cnt-sat'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    animateCounter(el, parseFloat(el.dataset.to), el.dataset.suffix || '', el.dataset.prefix || '');
  });
}, 600);

// ── BILLING TOGGLE ──
let isAnnual = false;
const toggleSwitch = document.getElementById('billing-toggle');
if (toggleSwitch) {
  toggleSwitch.addEventListener('click', () => {
    isAnnual = !isAnnual;
    toggleSwitch.classList.toggle('on', isAnnual);
    document.querySelectorAll('.price-val').forEach(el => {
      el.textContent = isAnnual ? el.dataset.annual : el.dataset.monthly;
    });
  });
}

// ── FAQ ──
document.querySelectorAll('.faq-item').forEach(item => {
  item.addEventListener('click', () => {
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
  });
});

// ── CONTACT FORM ──
const contactForm = document.getElementById('contact-form');
if (contactForm) {
  contactForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('formBtn');
    const msg = document.getElementById('form-msg');
    const original = btn.textContent;
    btn.textContent = 'Sending…';
    btn.disabled = true;
    const fd = new FormData(contactForm);
    try {
      const res = await fetch(SITE_URL + '/ajax/contact-form.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        btn.textContent = '✓ Message Sent! We\'ll be in touch within 24 hours.';
        btn.style.background = 'linear-gradient(135deg,#16a34a,#15803d)';
        contactForm.reset();
        msg.textContent = '';
      } else {
        btn.textContent = original; btn.disabled = false;
        msg.textContent = data.message || 'Something went wrong.';
        msg.style.color = '#fca5a5';
      }
    } catch {
      btn.textContent = original; btn.disabled = false;
      msg.textContent = 'Network error. Please try again.';
      msg.style.color = '#fca5a5';
    }
  });
}

// CHATBOT WIDGET
const chatbotWidget = document.getElementById('chatbot-widget');
const chatbotToggle = document.getElementById('chatbot-toggle');
const chatbotClose = document.getElementById('chatbot-close');
const chatbotForm = document.getElementById('chatbot-form');
const chatbotInput = document.getElementById('chatbot-input');
const chatbotMessages = document.getElementById('chatbot-messages');

function addChatbotMessage(text, role, extraClass) {
  if (!chatbotMessages) return null;
  const msg = document.createElement('div');
  msg.className = `chatbot-msg ${role}${extraClass ? ` ${extraClass}` : ''}`;
  msg.textContent = text;
  chatbotMessages.appendChild(msg);
  chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
  return msg;
}

function setChatbotOpen(open) {
  if (!chatbotWidget || !chatbotToggle) return;
  chatbotWidget.classList.toggle('open', open);
  chatbotToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  if (open && chatbotInput) setTimeout(() => chatbotInput.focus(), 80);
}

if (chatbotWidget && chatbotToggle && chatbotForm) {
  chatbotToggle.addEventListener('click', (e) => {
    e.stopPropagation();
    setChatbotOpen(!chatbotWidget.classList.contains('open'));
  });

  if (chatbotClose) {
    chatbotClose.addEventListener('click', (e) => {
      e.stopPropagation();
      setChatbotOpen(false);
    });
  }

  chatbotWidget.addEventListener('click', (e) => {
    e.stopPropagation();
  });

  document.addEventListener('click', () => {
    if (chatbotWidget.classList.contains('open')) setChatbotOpen(false);
  });

  chatbotInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      chatbotForm.requestSubmit();
    }
  });

  chatbotForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = chatbotInput.value.trim();
    if (!text) return;

    addChatbotMessage(text, 'user');
    chatbotInput.value = '';
    chatbotInput.disabled = true;
    const sendBtn = chatbotForm.querySelector('button');
    if (sendBtn) sendBtn.disabled = true;
    const loading = addChatbotMessage('Typing...', 'bot', 'loading');

    try {
      const res = await fetch(SITE_URL + '/ajax/chatbot.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          message: text,
          csrf_token: chatbotWidget.dataset.csrf || ''
        })
      });
      const data = await res.json();
      if (loading) loading.remove();
      addChatbotMessage(data.reply || 'Please share your name, phone, and requirement so our team can help.', 'bot');
    } catch {
      if (loading) loading.remove();
      addChatbotMessage('I could not connect right now. Please use the contact page, or try again in a moment.', 'bot');
    } finally {
      chatbotInput.disabled = false;
      if (sendBtn) sendBtn.disabled = false;
      chatbotInput.focus();
    }
  });
}
