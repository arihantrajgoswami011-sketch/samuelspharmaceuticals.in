reCAPTCHA Integration (optional)

1) Register your site at https://www.google.com/recaptcha/admin and get site key and secret (prefer v3 for frictionless UX).
2) In `backend/config.php` set `'recaptcha_secret'` to the secret key.
3) In `assets/js/enquiry.js` add the site key: `ENQUIRY_CONFIG.recaptchaSiteKey = 'YOUR_SITE_KEY';`.
4) Include the client script in your `samuels.html` (example for v3):
   <script src="https://www.google.com/recaptcha/api.js?render=YOUR_SITE_KEY"></script>
5) Server verifies token using Google's verification endpoint (this project already supports verification in `backend/submit.php`).

Note: reCAPTCHA v3 returns a score; adjust threshold (default in code: 0.5) depending on traffic and false-positives.