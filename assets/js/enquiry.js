// Enquiry client-side handler for Samuels Pharmaceuticals
// Configure the Apps Script URL and PHP endpoint below
const ENQUIRY_CONFIG = {
  appsScriptUrl: '', // e.g. 'https://script.google.com/macros/s/XXX/exec'
  enableAppsScript: false,
  phpEndpoint: '/backend/submit.php',
  enablePhp: true,
  notifyEmail: 'samuelspharmaceuticals@gmail.com',
  // Optional reCAPTCHA v3 site key (client-side)
  recaptchaSiteKey: ''
};

function qs(sel) { return document.querySelector(sel); }
function qsa(sel) { return document.querySelectorAll(sel); }

// Mobile menu
document.addEventListener('DOMContentLoaded', function() {
  const menuToggle = qs('#menu-toggle');
  const nav = qs('#nav');
  if (menuToggle && nav) {
    menuToggle.addEventListener('click', () => nav.classList.toggle('active'));
    nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => nav.classList.remove('active')));
  }

  // Smooth scroll
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const href = this.getAttribute('href');
      if (href && href.startsWith('#')) {
        e.preventDefault();
        const target = document.querySelector(href);
        if (target) target.scrollIntoView({ behavior: 'smooth' });
      }
    });
  });

  // WhatsApp button prefill (routes via backend to record clicks)
  const waBtn = qs('#whatsappButton');
  if (waBtn) {
    waBtn.addEventListener('click', function(e) {
      const name = qs('#name')?.value || '';
      const product = qs('#product')?.value || '';
      const quantity = qs('#quantity')?.value || '';
      const msg = encodeURIComponent(`Hello Samuels Pharmaceuticals, my name is ${name}. I am interested in ${product}. Quantity: ${quantity}.`);
      // Record click on server and redirect to WhatsApp
      this.href = `/backend/wa.php?text=${msg}`;
    });
  }

  // Form handler
  const form = qs('#enquiryForm');
  const statusEl = qs('#formStatus');
  function showStatus(type, msg) {
    if (!statusEl) { alert(msg); return; }
    statusEl.style.display = 'block';
    statusEl.textContent = msg;
    statusEl.className = type === 'ok' ? 'status ok' : 'status error';
  }
  if (!form) return;

  form.addEventListener('submit', async function(e){
    e.preventDefault();
    const submitBtn = this.querySelector('.form-submit');
    const data = {
      name: qs('#name').value.trim(),
      company: qs('#company').value.trim(),
      email: qs('#email').value.trim(),
      phone: qs('#phone').value.trim(),
      product: qs('#product').value,
      quantity: qs('#quantity').value.trim(),
      message: qs('#message').value.trim(),
      hp: qs('#hp')?.value || '',
      source: 'website'
    };

    // Basic validation
    if (!data.name || !data.company || !data.email || !data.phone || !data.product || !data.quantity) {
      showStatus('error', 'Please fill in all required fields.');
      return;
    }

    // Optional reCAPTCHA v3 (require site key in ENQUIRY_CONFIG)
    if (ENQUIRY_CONFIG.recaptchaSiteKey && typeof grecaptcha !== 'undefined') {
      try {
        const token = await grecaptcha.execute(ENQUIRY_CONFIG.recaptchaSiteKey, {action: 'submit'});
        data.recaptcha_token = token;
      } catch (err) {
        // proceed without token
      }
    }

    submitBtn.disabled = true;
    const origText = submitBtn.textContent;
    submitBtn.textContent = 'Submitting...';

    const promises = [];
    // 1) Send to PHP backend
    if (ENQUIRY_CONFIG.enablePhp && ENQUIRY_CONFIG.phpEndpoint) {
      promises.push(fetch(ENQUIRY_CONFIG.phpEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      }).then(r => r.json()).catch(err => ({ok:false, error: err.message || err})));
    }

    // 2) Send to Google Apps Script
    if (ENQUIRY_CONFIG.enableAppsScript && ENQUIRY_CONFIG.appsScriptUrl) {
      promises.push(fetch(ENQUIRY_CONFIG.appsScriptUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      }).then(r => r.json()).catch(err => ({ok:false, error: err.message || err})));
    }

    // Wait for outcomes
    const results = await Promise.allSettled(promises);
    let success = false;
    let firstError = null;
    results.forEach(r => {
      if (r.status === 'fulfilled' && r.value) {
        const val = r.value;
        if (val.success || val.result || val.status === 'success' || val.ok !== false) success = true;
        if (!success && !firstError && (val.message || val.error || val.mail_error || val.db_error)) firstError = val.message || val.error || val.mail_error || val.db_error;
      } else if (r.status === 'rejected') {
        if (!firstError) firstError = r.reason ? r.reason.message || r.reason : 'Submission failed';
      }
    });

    // If none succeeded and no endpoints configured, fallback to mailto
    if (promises.length === 0 || !success) {
      const mailBody = encodeURIComponent(`Name: ${data.name}\nCompany: ${data.company}\nEmail: ${data.email}\nPhone: ${data.phone}\nProduct: ${data.product}\nQuantity: ${data.quantity}\nMessage: ${data.message}`);
      window.location.href = `mailto:${ENQUIRY_CONFIG.notifyEmail}?subject=${encodeURIComponent('Product Enquiry from Website')}&body=${mailBody}`;
      showStatus('error', firstError || 'No server endpoints configured or submission failed; opening your mail client as fallback.');
      submitBtn.disabled = false;
      submitBtn.textContent = origText;
      return;
    }

    // Success
    showStatus('ok', 'Thank you! Your enquiry has been submitted successfully. Our team will contact you soon.');
    form.reset();
    submitBtn.disabled = false;
    submitBtn.textContent = origText;
  });
});